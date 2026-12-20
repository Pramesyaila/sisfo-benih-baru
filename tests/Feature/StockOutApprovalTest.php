<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Product;
use App\Models\Province;
use App\Models\Regency;
use App\Models\StockOut;
use App\Models\StockTransaction;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class StockOutApprovalTest extends TestCase
{
    use RefreshDatabase;

    protected User $gudang;

    protected User $layanan;

    protected Product $product;

    protected Province $province;

    protected Regency $regency;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('local');

        $padi = Category::create(['name' => 'Padi', 'slug' => 'padi']);
        $sawah = Category::create([
            'name' => 'Padi Sawah',
            'slug' => 'padi-sawah',
            'parent_id' => $padi->id,
        ]);

        $this->product = Product::create([
            'category_id' => $sawah->id,
            'name' => 'Padi Inpari 32',
            'slug' => 'padi-inpari-32',
            'packaging_unit' => 'kg',
            'packaging_size' => '5 kg',
            'price' => 50000,
            'stock' => 10,
            'min_stock' => 2,
            'status' => 'aktif',
        ]);

        $this->gudang = User::factory()->create([
            'name' => 'Petugas Gudang Benih',
            'role' => User::ROLE_PETUGAS_GUDANG,
        ]);

        $this->layanan = User::factory()->create([
            'role' => User::ROLE_PETUGAS_LAYANAN,
            'is_super_admin' => true,
        ]);

        $this->province = Province::create(['name' => 'Jawa Barat']);
        $this->regency = Regency::create([
            'province_id' => $this->province->id,
            'name' => 'Kabupaten Bogor',
        ]);
    }

    private function payload(array $overrides = []): array
    {
        return array_merge([
            'reason' => 'diseminasi',
            'qty' => 3,
            'letter_number' => null,
            'letter_date' => '2026-12-21',
            'regency_id' => $this->regency->id,
            'purpose' => 'Kegiatan demonstrasi pertanian.',
            'first_name' => 'Haryo Radianto',
            'first_position' => 'Kepala UPBS',
            'first_address' => 'Jl. Tentara Pelajar No. 10, Bogor',
            'first_nip' => '197403232000031001',
            'second_name' => 'Moh. Baharuddin',
            'second_position' => 'Ketua Kelompok Tani',
            'second_address' => 'Desa Sukamaju, Kabupaten Bogor',
            'second_nip' => null,
            'knows_name' => 'Muh. Amiruddin Thamrin',
            'knows_position' => 'Plt. Kepala Bidang Penangkar',
            'knows_nip' => '196704171995031001',
        ], $overrides);
    }

    private function createStockOut(array $overrides = []): StockOut
    {
        $this->actingAs($this->gudang)
            ->post(route('admin.stock.out', $this->product), $this->payload($overrides))
            ->assertRedirect(route('admin.stock.outs.index'))
            ->assertSessionHasNoErrors();

        return StockOut::latest('id')->firstOrFail();
    }

    private function uploadSigned(StockOut $stockOut, string $filename = 'surat-ttd.pdf')
    {
        return $this->actingAs($this->gudang)
            ->post(route('admin.stock.outs.upload', $stockOut), [
                'signed_file' => UploadedFile::fake()->create($filename, 120, 'application/pdf'),
            ]);
    }

    public function test_creating_stock_out_does_not_reduce_stock(): void
    {
        $stockOut = $this->createStockOut();

        $this->assertSame(StockOut::STATUS_WAITING, $stockOut->status);
        $this->assertStringStartsWith('SK/', $stockOut->letter_number);
        $this->assertSame(10, $this->product->fresh()->stock);
        $this->assertDatabaseCount('stock_transactions', 0);

        $this->actingAs($this->gudang)
            ->get(route('admin.stock.outs.index'))
            ->assertOk()
            ->assertSee('Pengajuan Stok Keluar')
            ->assertSee($stockOut->letter_number)
            ->assertSee('Menunggu Surat TTD')
            ->assertDontSee('Pengajuan Keluar &amp; Surat Diseminasi', false);
    }

    public function test_uploading_signed_letter_waits_for_approval_and_does_not_reduce_stock(): void
    {
        $stockOut = $this->createStockOut();

        $this->uploadSigned($stockOut)
            ->assertSessionHasNoErrors()
            ->assertSessionHas('success');

        $stockOut->refresh();
        $this->assertSame(StockOut::STATUS_AWAITING_APPROVAL, $stockOut->status);
        $this->assertNotNull($stockOut->signed_file_path);
        $this->assertNotNull($stockOut->signed_uploaded_at);
        Storage::disk('local')->assertExists($stockOut->signed_file_path);

        $this->assertSame(10, $this->product->fresh()->stock);
        $this->assertDatabaseCount('stock_transactions', 0);

        $this->actingAs($this->gudang)
            ->get(route('admin.stock.outs.signed', $stockOut))
            ->assertOk();
    }

    public function test_approval_reduces_stock_and_records_transaction(): void
    {
        $stockOut = $this->createStockOut();

        $this->uploadSigned($stockOut)->assertSessionHasNoErrors();

        $this->actingAs($this->gudang)
            ->post(route('admin.stock.outs.approve', $stockOut))
            ->assertSessionHasNoErrors()
            ->assertSessionHas('success');

        $stockOut->refresh();
        $this->assertSame(StockOut::STATUS_DONE, $stockOut->status);
        $this->assertSame($this->gudang->id, $stockOut->approved_by);
        $this->assertNotNull($stockOut->approved_at);
        $this->assertNotNull($stockOut->completed_at);
        $this->assertSame(7, $this->product->fresh()->stock);

        $transaction = StockTransaction::firstOrFail();
        $this->assertSame('keluar', $transaction->type);
        $this->assertSame(3, $transaction->qty);
        $this->assertSame(10, $transaction->stock_before);
        $this->assertSame(7, $transaction->stock_after);
        $this->assertSame('diseminasi', $transaction->reason);
        $this->assertSame($stockOut->id, $transaction->stock_out_id);
        $this->assertSame($stockOut->signed_file_path, $transaction->attachment_path);
        $this->assertSame($this->gudang->id, $transaction->user_id);
        $this->assertStringContainsString($stockOut->letter_number, $transaction->note);
    }

    public function test_stock_out_cannot_be_approved_before_letter_is_uploaded(): void
    {
        $stockOut = $this->createStockOut();

        $this->actingAs($this->gudang)
            ->post(route('admin.stock.outs.approve', $stockOut))
            ->assertSessionHas('error');

        $this->assertSame(StockOut::STATUS_WAITING, $stockOut->fresh()->status);
        $this->assertSame(10, $this->product->fresh()->stock);
        $this->assertDatabaseCount('stock_transactions', 0);
    }

    public function test_approval_is_blocked_when_stock_is_not_enough(): void
    {
        $stockOut = $this->createStockOut(['qty' => 5]);

        $this->uploadSigned($stockOut)->assertSessionHasNoErrors();
        $this->product->update(['stock' => 2]);

        $this->actingAs($this->gudang)
            ->post(route('admin.stock.outs.approve', $stockOut))
            ->assertSessionHas('error');

        $this->assertSame(StockOut::STATUS_AWAITING_APPROVAL, $stockOut->fresh()->status);
        $this->assertSame(2, $this->product->fresh()->stock);
        $this->assertDatabaseCount('stock_transactions', 0);
    }

    public function test_stock_out_can_be_cancelled_before_approval_without_changing_stock(): void
    {
        $stockOut = $this->createStockOut();

        $this->uploadSigned($stockOut)->assertSessionHasNoErrors();

        $this->actingAs($this->gudang)
            ->post(route('admin.stock.outs.cancel', $stockOut))
            ->assertSessionHas('success');

        $this->assertSame(StockOut::STATUS_CANCELLED, $stockOut->fresh()->status);
        $this->assertSame(10, $this->product->fresh()->stock);
        $this->assertDatabaseCount('stock_transactions', 0);

        $this->actingAs($this->gudang)
            ->post(route('admin.stock.outs.approve', $stockOut))
            ->assertSessionHas('error');

        $this->assertSame(StockOut::STATUS_CANCELLED, $stockOut->fresh()->status);
    }

    public function test_upload_and_approval_routes_are_only_for_gudang(): void
    {
        $stockOut = $this->createStockOut();

        $this->actingAs($this->layanan)
            ->post(route('admin.stock.outs.upload', $stockOut), [
                'signed_file' => UploadedFile::fake()->create('surat-ttd.pdf', 120, 'application/pdf'),
            ])
            ->assertForbidden();

        $this->actingAs($this->layanan)
            ->post(route('admin.stock.outs.approve', $stockOut))
            ->assertForbidden();

        $this->assertSame(StockOut::STATUS_WAITING, $stockOut->fresh()->status);
        $this->assertSame(10, $this->product->fresh()->stock);
    }
}
