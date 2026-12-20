<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Product;
use App\Models\StockOut;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AyamKubDeathStockOutTest extends TestCase
{
    use RefreshDatabase;

    protected User $gudang;

    protected User $layanan;

    protected Product $product;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('local');

        $ayam = Category::create(['name' => 'Ayam KUB', 'slug' => 'ayam-kub']);
        $bibit = Category::create([
            'name' => 'Bibit Ayam',
            'slug' => 'bibit-ayam',
            'parent_id' => $ayam->id,
        ]);
        $gradeA = Category::create([
            'name' => 'Grade A',
            'slug' => 'grade-a',
            'parent_id' => $bibit->id,
        ]);

        $this->product = Product::create([
            'category_id' => $gradeA->id,
            'name' => 'Ayam KUB Grade A',
            'slug' => 'ayam-kub-grade-a',
            'packaging_unit' => 'ekor',
            'packaging_size' => '1 ekor',
            'price' => 100000,
            'stock' => 200,
            'min_stock' => 5,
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
    }

    private function payload(array $overrides = []): array
    {
        return array_merge([
            'letter_number' => 'B-663/PL.310/H.12/01/2026',
            'letter_date' => '2026-01-30',
            'first_name' => 'Mahpudin, SP',
            'first_nip' => '196904112007011001',
            'first_position' => 'Penyuluh Pertanian Ahli Muda',
            'death_location' => 'Kebun IP2MP Cipaku',
            'qty' => 151,
            'death_cause' => 'kedinginan karena cuaca',
            'death_symptoms' => 'tidak ada gejala yang mengkhawatirkan',
            'death_action' => 'ayam yang mati telah dibakar dan dibuang sesuai dengan prosedur kesehatan hewan',
        ], $overrides);
    }

    private function createDeathStockOut(array $overrides = []): StockOut
    {
        $this->actingAs($this->gudang)
            ->post(route('admin.stock.out', $this->product), $this->payload($overrides))
            ->assertSessionHasNoErrors()
            ->assertSessionHas('success');

        return StockOut::latest('id')->firstOrFail();
    }

    public function test_ayam_kub_stock_out_uses_the_special_death_form(): void
    {
        $this->actingAs($this->gudang)
            ->get(route('admin.stock.out.create', $this->product))
            ->assertOk()
            ->assertSee('Berita Acara Kematian')
            ->assertSee('name="letter_number"', false)
            ->assertSee('name="letter_date"', false)
            ->assertSee('name="first_name"', false)
            ->assertSee('name="first_nip"', false)
            ->assertSee('name="first_position"', false)
            ->assertSee('name="death_location"', false)
            ->assertSee('name="qty"', false)
            ->assertSee('Keterangan Lebih Lanjut')
            ->assertSee('name="death_cause"', false)
            ->assertSee('name="death_symptoms"', false)
            ->assertSee('name="death_action"', false)
            ->assertSee('Tanda Tangan')
            ->assertDontSee('max-w-3xl')
            ->assertDontSee('name="second_name"', false);
    }

    public function test_death_stock_out_is_saved_without_reducing_stock_and_opens_photo_page(): void
    {
        $response = $this->actingAs($this->gudang)
            ->post(route('admin.stock.out', $this->product), $this->payload());

        $response->assertSessionHasNoErrors()->assertSessionHas('success');

        $stockOut = StockOut::firstOrFail();

        $response->assertRedirect(route('admin.stock.outs.photos', $stockOut));

        $this->assertSame('mati', $stockOut->reason);
        $this->assertSame(StockOut::STATUS_WAITING, $stockOut->status);
        $this->assertSame('B-663/PL.310/H.12/01/2026', $stockOut->letter_number);
        $this->assertSame('2026-01-30', $stockOut->letter_date->toDateString());
        $this->assertSame('Mahpudin, SP', $stockOut->first_name);
        $this->assertSame('196904112007011001', $stockOut->first_nip);
        $this->assertSame('Penyuluh Pertanian Ahli Muda', $stockOut->first_position);
        $this->assertSame('Kebun IP2MP Cipaku', $stockOut->death_location);
        $this->assertSame('kedinginan karena cuaca', $stockOut->death_cause);
        $this->assertSame('tidak ada gejala yang mengkhawatirkan', $stockOut->death_symptoms);
        $this->assertSame('ayam yang mati telah dibakar dan dibuang sesuai dengan prosedur kesehatan hewan', $stockOut->death_action);
        $this->assertSame(151, (int) $stockOut->qty);
        $this->assertSame($this->gudang->id, $stockOut->requested_by);

        // Stok belum berkurang sebelum surat TTD diunggah dan disetujui.
        $this->assertSame(200, $this->product->fresh()->stock);
        $this->assertDatabaseCount('stock_transactions', 0);

        $this->actingAs($this->gudang)
            ->get(route('admin.stock.outs.photos', $stockOut))
            ->assertOk()
            ->assertSee('Lapiran : Dokumentasi Berita Acara')
            ->assertSee('name="photos[]"', false)
            ->assertSee('multiple', false)
            ->assertSee('Belum ada foto dokumentasi.');
    }

    public function test_death_stock_out_letter_number_is_generated_when_blank_and_stock_is_validated(): void
    {
        $stockOut = $this->createDeathStockOut([
            'letter_number' => null,
            'qty' => 5,
        ]);

        $this->assertMatchesRegularExpression('~^B-\d{3}/PL\.310/H\.01/2026$~', $stockOut->letter_number);

        $this->actingAs($this->gudang)
            ->post(route('admin.stock.out', $this->product), $this->payload(['qty' => 999]))
            ->assertSessionHas('error');

        $this->assertDatabaseCount('stock_outs', 1);
        $this->assertSame(200, $this->product->fresh()->stock);
        $this->assertDatabaseCount('stock_transactions', 0);
    }

    public function test_multiple_documentation_photos_can_be_uploaded_viewed_and_deleted(): void
    {
        $stockOut = $this->createDeathStockOut();

        $this->actingAs($this->gudang)
            ->post(route('admin.stock.outs.photos.upload', $stockOut), [
                'photos' => [
                    UploadedFile::fake()->create('foto-1.jpg', 120, 'image/jpeg'),
                    UploadedFile::fake()->create('foto-2.png', 120, 'image/png'),
                ],
            ])
            ->assertSessionHasNoErrors()
            ->assertSessionHas('success');

        $photos = $stockOut->photos()->get();

        $this->assertCount(2, $photos);
        $this->assertSame(['foto-1.jpg', 'foto-2.png'], $photos->pluck('original_name')->all());

        foreach ($photos as $photo) {
            Storage::disk('local')->assertExists($photo->file_path);

            $this->actingAs($this->gudang)
                ->get(route('admin.stock.outs.photo', $photo))
                ->assertOk();
        }

        $first = $photos->first();

        $this->actingAs($this->gudang)
            ->delete(route('admin.stock.outs.photos.destroy', $first))
            ->assertSessionHas('success');

        $this->assertDatabaseMissing('stock_out_photos', ['id' => $first->id]);
        Storage::disk('local')->assertMissing($first->file_path);
        $this->assertDatabaseCount('stock_out_photos', 1);
    }

    public function test_photo_upload_requires_images_and_only_gudang_can_process(): void
    {
        $stockOut = $this->createDeathStockOut();

        $this->actingAs($this->gudang)
            ->post(route('admin.stock.outs.photos.upload', $stockOut), [])
            ->assertSessionHasErrors('photos');

        $this->actingAs($this->layanan)
            ->post(route('admin.stock.outs.photos.upload', $stockOut), [
                'photos' => [UploadedFile::fake()->create('foto-1.jpg', 120, 'image/jpeg')],
            ])
            ->assertForbidden();

        $this->assertDatabaseCount('stock_out_photos', 0);
    }

    public function test_death_berita_acara_print_includes_photo_attachment_page(): void
    {
        $stockOut = $this->createDeathStockOut([
            'qty' => 151,
        ]);

        $this->actingAs($this->gudang)
            ->post(route('admin.stock.outs.photos.upload', $stockOut), [
                'photos' => [
                    UploadedFile::fake()->create('foto-1.jpg', 120, 'image/jpeg'),
                    UploadedFile::fake()->create('foto-2.jpg', 120, 'image/jpeg'),
                ],
            ])
            ->assertSessionHasNoErrors();

        $stockOut->load('photos');
        $firstPhoto = $stockOut->photos->first();

        $this->actingAs($this->gudang)
            ->get(route('admin.stock.outs.print', $stockOut))
            ->assertOk()
            ->assertSee('BERITA ACARA')
            ->assertSee('Nomor: B-663/PL.310/H.12/01/2026')
            ->assertSee("Jum'at tanggal tiga puluh bulan Januari tahun dua ribu dua puluh enam")
            ->assertSee('Kebun IP2MP Cipaku')
            ->assertSee('Mahpudin, SP')
            ->assertSee('196904112007011001')
            ->assertSee('Penyuluh Pertanian Ahli Muda')
            ->assertSee('151 ekor')
            ->assertSee('kedinginan karena cuaca')
            ->assertSee('tidak ada gejala yang mengkhawatirkan')
            ->assertSee('ayam yang mati telah dibakar dan dibuang')
            ->assertSee('Lapiran : Dokumentasi Berita Acara')
            ->assertSee(route('admin.stock.outs.photo', $firstPhoto), false)
            ->assertSee('Calibri', false)
            ->assertSee('font-size: 12pt', false)
            ->assertSee('size: A4', false)
            ->assertSee('#2E75B6', false)
            ->assertSee('page-break-before: always', false);
    }

    public function test_death_print_and_photo_routes_are_only_for_gudang(): void
    {
        $stockOut = $this->createDeathStockOut();

        $this->actingAs($this->layanan)
            ->get(route('admin.stock.outs.print', $stockOut))
            ->assertForbidden();

        $this->actingAs($this->layanan)
            ->get(route('admin.stock.outs.photos', $stockOut))
            ->assertForbidden();
    }
}
