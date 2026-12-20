<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Disemination;
use App\Models\Product;
use App\Models\Province;
use App\Models\Regency;
use App\Models\StockTransaction;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class DiseminationTest extends TestCase
{
    use RefreshDatabase;

    protected User $gudang;

    protected User $layanan;

    protected Product $productA;

    protected Product $productB;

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
        $hortikultura = Category::create(['name' => 'Hortikultura', 'slug' => 'hortikultura']);
        $sayuran = Category::create([
            'name' => 'Sayuran',
            'slug' => 'sayuran',
            'parent_id' => $hortikultura->id,
        ]);

        $this->productA = Product::create([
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

        $this->productB = Product::create([
            'category_id' => $sayuran->id,
            'name' => 'Benih Cabai Rawit',
            'slug' => 'benih-cabai-rawit',
            'packaging_unit' => 'sachet',
            'packaging_size' => '10 gram',
            'price' => 15000,
            'stock' => 20,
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

        $this->province = Province::create(['name' => 'Jawa Tengah']);
        $this->regency = Regency::create([
            'province_id' => $this->province->id,
            'name' => 'Kabupaten Sleman',
        ]);
    }

    private function letterPayload(array $overrides = []): array
    {
        return array_merge([
            'letter_number' => null,
            'event_date' => '2026-12-21',
            'province_id' => $this->province->id,
            'regency_id' => $this->regency->id,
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
            'request_number' => 'REQ-001',
            'requester_name' => null,
            'division' => 'Kelompok Tani Sukamaju',
            'pj_name' => null,
            'pj_nip' => null,
            'manager_name' => 'Muhammad Muharram',
            'manager_nip' => '199011282011011009',
            'warehouse_officer_name' => null,
            'warehouse_officer_nip' => null,
        ], $overrides);
    }

    private function createDisemination(array $items = [], array $overrides = []): Disemination
    {
        if ($items === []) {
            $items = [
                $this->productA->id => 4,
                $this->productB->id => 5,
            ];
        }

        $this->actingAs($this->gudang)
            ->post(route('admin.diseminations.proceed'), [
                'products' => array_keys($items),
                'qty' => $items,
            ])
            ->assertRedirect(route('admin.diseminations.letter'));

        $this->actingAs($this->gudang)
            ->post(route('admin.diseminations.store'), $this->letterPayload($overrides))
            ->assertSessionHasNoErrors();

        return Disemination::with('items')->latest('id')->firstOrFail();
    }

    private function uploadSigned(Disemination $disemination, string $filename = 'surat-ttd.pdf')
    {
        return $this->actingAs($this->gudang)
            ->post(route('admin.diseminations.upload', $disemination), [
                'signed_file' => UploadedFile::fake()->create($filename, 120, 'application/pdf'),
            ]);
    }

    public function test_diseminasi_menu_is_available_only_for_petugas_gudang(): void
    {
        $this->actingAs($this->gudang)
            ->get(route('admin.diseminations.index'))
            ->assertOk()
            ->assertSee('Diseminasi')
            ->assertSee('Lanjut Isi Data Surat', false)
            ->assertSee('Padi Inpari 32')
            ->assertSee('Benih Cabai Rawit');

        $dashboard = $this->actingAs($this->gudang)->get(route('admin.dashboard'))->getContent();
        $this->assertStringContainsString(route('admin.diseminations.index'), $dashboard);

        $this->actingAs($this->layanan)
            ->get(route('admin.diseminations.index'))
            ->assertForbidden();

        $layananDashboard = $this->actingAs($this->layanan)->get(route('admin.dashboard'))->getContent();
        $this->assertStringNotContainsString(route('admin.diseminations.index'), $layananDashboard);
    }

    public function test_proceed_requires_products_and_valid_quantities(): void
    {
        $this->actingAs($this->gudang)
            ->post(route('admin.diseminations.proceed'), [])
            ->assertSessionHasErrors('products');

        $this->actingAs($this->gudang)
            ->post(route('admin.diseminations.proceed'), [
                'products' => [$this->productA->id],
                'qty' => [$this->productA->id => 11],
            ])
            ->assertSessionHasErrors('qty.' . $this->productA->id);

        $this->actingAs($this->gudang)
            ->post(route('admin.diseminations.proceed'), [
                'products' => [$this->productA->id, $this->productB->id],
                'qty' => [$this->productA->id => 2, $this->productB->id => 0],
            ])
            ->assertSessionHasErrors('qty.' . $this->productB->id);

        $this->actingAs($this->gudang)
            ->post(route('admin.diseminations.proceed'), [
                'products' => [$this->productA->id],
                'qty' => [$this->productA->id => 2],
            ])
            ->assertRedirect(route('admin.diseminations.letter'));

        $this->actingAs($this->gudang)
            ->get(route('admin.diseminations.letter'))
            ->assertOk()
            ->assertSee('Data Surat Diseminasi')
            ->assertSee('Distribusi Diseminasi')
            ->assertSee('Jawa Tengah')
            ->assertSee('Kabupaten Sleman')
            ->assertSee('Padi Inpari 32');

        $this->assertSame(10, $this->productA->fresh()->stock);
    }

    public function test_letter_form_has_sifat_and_hal_fields_with_default_hal(): void
    {
        $this->actingAs($this->gudang)
            ->post(route('admin.diseminations.proceed'), [
                'products' => [$this->productA->id],
                'qty' => [$this->productA->id => 2],
            ])
            ->assertRedirect(route('admin.diseminations.letter'));

        $this->actingAs($this->gudang)
            ->get(route('admin.diseminations.letter'))
            ->assertOk()
            ->assertSee('name="sifat"', false)
            ->assertSee('name="hal"', false)
            ->assertSee('value="' . Disemination::DEFAULT_HAL . '"', false);
    }

    public function test_letter_step_redirects_back_when_no_product_draft_exists(): void
    {
        $this->actingAs($this->gudang)
            ->get(route('admin.diseminations.letter'))
            ->assertRedirect(route('admin.diseminations.index'))
            ->assertSessionHas('error');

        $this->actingAs($this->gudang)
            ->post(route('admin.diseminations.store'), $this->letterPayload())
            ->assertRedirect(route('admin.diseminations.index'))
            ->assertSessionHas('error');

        $this->assertDatabaseCount('diseminations', 0);
    }

    public function test_full_disemination_flow_creates_letter_without_reducing_stock(): void
    {
        $disemination = $this->createDisemination([], ['letter_number' => null]);

        $expectedNumber = sprintf(
            'B-%04d/TP.030/H/12/2026',
            $disemination->id
        );

        $this->assertSame($expectedNumber, $disemination->letter_number);
        $this->assertSame('2026-12-21', $disemination->event_date->toDateString());
        $this->assertSame(Disemination::DEFAULT_HAL, $disemination->hal);
        $this->assertSame($this->gudang->id, $disemination->created_by);
        $this->assertSame('Petugas Gudang Benih', $disemination->warehouse_officer_name);
        $this->assertSame(Disemination::STATUS_WAITING_SIGNED, $disemination->status);
        $this->assertSame($this->province->id, $disemination->province_id);
        $this->assertSame($this->regency->id, $disemination->regency_id);

        $this->assertCount(2, $disemination->items);

        $itemA = $disemination->items->firstWhere('product_id', $this->productA->id);
        $itemB = $disemination->items->firstWhere('product_id', $this->productB->id);

        $this->assertNotNull($itemA);
        $this->assertSame('Padi Inpari 32', $itemA->product_name);
        $this->assertSame(4, (int) $itemA->qty);
        $this->assertSame('kg', $itemA->unit);

        $this->assertNotNull($itemB);
        $this->assertSame('Benih Cabai Rawit', $itemB->product_name);
        $this->assertSame(5, (int) $itemB->qty);
        $this->assertSame('sachet', $itemB->unit);

        // Surat dibuat belum mengurangi stok dan belum mencatat mutasi.
        $this->assertSame(10, $this->productA->fresh()->stock);
        $this->assertSame(20, $this->productB->fresh()->stock);
        $this->assertDatabaseCount('stock_transactions', 0);

        $this->actingAs($this->gudang)
            ->get(route('admin.diseminations.show', $disemination))
            ->assertOk()
            ->assertSee($expectedNumber)
            ->assertSee('Padi Inpari 32')
            ->assertSee('Benih Cabai Rawit')
            ->assertSee('Menunggu Surat TTD')
            ->assertSee('Stok belum dikurangi')
            ->assertSee('Kabupaten Sleman')
            ->assertSee('Jawa Tengah')
            ->assertSee('Cetak Lampiran')
            ->assertSee(route('admin.diseminations.print.lampiran', $disemination), false);

        $this->actingAs($this->gudang)
            ->get(route('admin.diseminations.history'))
            ->assertOk()
            ->assertSee($expectedNumber)
            ->assertSee('Moh. Baharuddin')
            ->assertSee('Kabupaten Sleman')
            ->assertSee('Menunggu Surat TTD')
            ->assertSee('Detail')
            ->assertSee('Berita Acara')
            ->assertDontSee(route('admin.diseminations.print.formulir', $disemination), false);
    }

    public function test_distribution_region_is_required_and_must_match_province(): void
    {
        $otherProvince = Province::create(['name' => 'Jawa Timur']);
        $foreignRegency = Regency::create([
            'province_id' => $otherProvince->id,
            'name' => 'Kota Surabaya',
        ]);

        $draft = [
            'disemination_draft' => [
                'items' => [
                    ['product_id' => $this->productA->id, 'qty' => 2],
                ],
            ],
        ];

        $this->actingAs($this->gudang)
            ->withSession($draft)
            ->post(route('admin.diseminations.store'), $this->letterPayload([
                'province_id' => null,
                'regency_id' => null,
            ]))
            ->assertSessionHasErrors(['province_id', 'regency_id']);

        $this->actingAs($this->gudang)
            ->withSession($draft)
            ->post(route('admin.diseminations.store'), $this->letterPayload([
                'province_id' => $this->province->id,
                'regency_id' => $foreignRegency->id,
            ]))
            ->assertSessionHasErrors('regency_id');

        $this->assertDatabaseCount('diseminations', 0);
    }

    public function test_dashboard_reg_distribution_includes_approved_disemination(): void
    {
        $disemination = $this->createDisemination();

        // Belum disetujui: belum masuk distribusi dashboard.
        $this->actingAs($this->gudang)
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->assertDontSee('Kabupaten Sleman');

        $this->uploadSigned($disemination)->assertSessionHasNoErrors();

        $this->actingAs($this->gudang)
            ->post(route('admin.diseminations.approve', $disemination))
            ->assertSessionHas('success');

        $this->actingAs($this->gudang)
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee('Kabupaten Sleman');
    }

    public function test_signed_letter_upload_and_approval_reduce_stock_and_record_transactions(): void
    {
        $disemination = $this->createDisemination([], ['letter_number' => null]);
        $expectedNumber = $disemination->letter_number;

        $this->uploadSigned($disemination)
            ->assertSessionHasNoErrors()
            ->assertSessionHas('success');

        $disemination->refresh();
        $this->assertSame(Disemination::STATUS_AWAITING_APPROVAL, $disemination->status);
        $this->assertNotNull($disemination->signed_file_path);
        $this->assertNotNull($disemination->signed_uploaded_at);
        Storage::disk('local')->assertExists($disemination->signed_file_path);

        // Unggah surat TTD saja belum mengurangi stok.
        $this->assertSame(10, $this->productA->fresh()->stock);
        $this->assertSame(20, $this->productB->fresh()->stock);
        $this->assertDatabaseCount('stock_transactions', 0);

        $this->actingAs($this->gudang)
            ->get(route('admin.diseminations.signed', $disemination))
            ->assertOk();

        $this->actingAs($this->gudang)
            ->post(route('admin.diseminations.approve', $disemination))
            ->assertSessionHasNoErrors()
            ->assertSessionHas('success');

        $disemination->refresh();
        $this->assertSame(Disemination::STATUS_DONE, $disemination->status);
        $this->assertSame($this->gudang->id, $disemination->approved_by);
        $this->assertNotNull($disemination->approved_at);

        $this->assertSame(6, $this->productA->fresh()->stock);
        $this->assertSame(15, $this->productB->fresh()->stock);

        $transactionA = StockTransaction::where('product_id', $this->productA->id)->firstOrFail();
        $this->assertSame('keluar', $transactionA->type);
        $this->assertSame('diseminasi', $transactionA->reason);
        $this->assertSame($disemination->id, $transactionA->disemination_id);
        $this->assertSame(4, $transactionA->qty);
        $this->assertSame(10, $transactionA->stock_before);
        $this->assertSame(6, $transactionA->stock_after);
        $this->assertSame($this->gudang->id, $transactionA->user_id);
        $this->assertSame($disemination->signed_file_path, $transactionA->attachment_path);
        $this->assertStringContainsString($expectedNumber, $transactionA->note);

        $transactionB = StockTransaction::where('product_id', $this->productB->id)->firstOrFail();
        $this->assertSame(5, $transactionB->qty);
        $this->assertSame(20, $transactionB->stock_before);
        $this->assertSame(15, $transactionB->stock_after);
        $this->assertSame($disemination->id, $transactionB->disemination_id);
        $this->assertSame($disemination->signed_file_path, $transactionB->attachment_path);

        $this->actingAs($this->gudang)
            ->get(route('admin.diseminations.show', $disemination))
            ->assertOk()
            ->assertSee('Selesai')
            ->assertSee('stok produk sudah dikurangi');
    }

    public function test_upload_signed_requires_file_and_only_gudang_can_process(): void
    {
        $disemination = $this->createDisemination();

        $this->actingAs($this->gudang)
            ->post(route('admin.diseminations.upload', $disemination), [])
            ->assertSessionHasErrors('signed_file');

        $this->assertSame(Disemination::STATUS_WAITING_SIGNED, $disemination->fresh()->status);

        $this->actingAs($this->layanan)
            ->post(route('admin.diseminations.upload', $disemination), [
                'signed_file' => UploadedFile::fake()->create('surat-ttd.pdf', 120, 'application/pdf'),
            ])
            ->assertForbidden();

        $this->actingAs($this->layanan)
            ->post(route('admin.diseminations.approve', $disemination))
            ->assertForbidden();

        $this->actingAs($this->gudang)
            ->post(route('admin.diseminations.approve', $disemination))
            ->assertSessionHas('error');

        $this->assertSame(10, $this->productA->fresh()->stock);
        $this->assertSame(20, $this->productB->fresh()->stock);
        $this->assertDatabaseCount('stock_transactions', 0);
    }

    public function test_approval_rolls_back_when_stock_became_insufficient_after_letter_was_created(): void
    {
        $disemination = $this->createDisemination();

        $this->uploadSigned($disemination)->assertSessionHasNoErrors();

        // Stok berubah setelah surat dibuat dan sebelum disetujui.
        $this->productA->update(['stock' => 3]);

        $this->actingAs($this->gudang)
            ->post(route('admin.diseminations.approve', $disemination))
            ->assertSessionHas('error');

        $this->assertSame(Disemination::STATUS_AWAITING_APPROVAL, $disemination->fresh()->status);
        $this->assertSame(3, $this->productA->fresh()->stock);
        $this->assertSame(20, $this->productB->fresh()->stock);
        $this->assertDatabaseCount('stock_transactions', 0);
    }

    public function test_disemination_can_be_cancelled_before_approval_without_changing_stock(): void
    {
        $disemination = $this->createDisemination();

        $this->uploadSigned($disemination)->assertSessionHasNoErrors();

        $this->actingAs($this->gudang)
            ->post(route('admin.diseminations.cancel', $disemination))
            ->assertSessionHas('success');

        $this->assertSame(Disemination::STATUS_CANCELLED, $disemination->fresh()->status);
        $this->assertSame(10, $this->productA->fresh()->stock);
        $this->assertSame(20, $this->productB->fresh()->stock);
        $this->assertDatabaseCount('stock_transactions', 0);

        // Surat yang sudah dibatalkan tidak bisa disetujui.
        $this->actingAs($this->gudang)
            ->post(route('admin.diseminations.approve', $disemination))
            ->assertSessionHas('error');

        $this->assertSame(Disemination::STATUS_CANCELLED, $disemination->fresh()->status);
    }

    public function test_manual_letter_number_is_kept(): void
    {
        $disemination = $this->createDisemination([], [
            'letter_number' => 'B-2608.1TP.030/H/12/2026/2026',
        ]);

        $this->assertSame('B-2608.1TP.030/H/12/2026/2026', $disemination->letter_number);
    }

    public function test_store_rolls_back_when_stock_became_insufficient(): void
    {
        $this->productA->update(['stock' => 5]);

        $this->actingAs($this->gudang)
            ->withSession([
                'disemination_draft' => [
                    'items' => [
                        ['product_id' => $this->productA->id, 'qty' => 8],
                        ['product_id' => $this->productB->id, 'qty' => 3],
                    ],
                ],
            ])
            ->post(route('admin.diseminations.store'), $this->letterPayload())
            ->assertSessionHas('error');

        $this->assertDatabaseCount('diseminations', 0);
        $this->assertDatabaseCount('disemination_items', 0);
        $this->assertDatabaseCount('stock_transactions', 0);
        $this->assertSame(5, $this->productA->fresh()->stock);
        $this->assertSame(20, $this->productB->fresh()->stock);
    }

    public function test_store_validates_required_letter_fields(): void
    {
        $this->actingAs($this->gudang)
            ->withSession([
                'disemination_draft' => [
                    'items' => [
                        ['product_id' => $this->productA->id, 'qty' => 2],
                    ],
                ],
            ])
            ->post(route('admin.diseminations.store'), $this->letterPayload([
                'first_name' => '',
                'knows_position' => '',
            ]))
            ->assertSessionHasErrors(['first_name', 'knows_position']);

        $this->assertDatabaseCount('diseminations', 0);
        $this->assertSame(10, $this->productA->fresh()->stock);
    }

    public function test_print_documents_follow_the_attached_letter_layout(): void
    {
        $disemination = $this->createDisemination([], [
            'sifat' => 'Biasa',
            'hal' => 'Persetujuan Bantuan Benih Padi',
        ]);

        $this->actingAs($this->gudang)
            ->get(route('admin.diseminations.print.bast', $disemination))
            ->assertOk()
            ->assertSee('BERITA ACARA SERAH TERIMA BARANG')
            ->assertSee('Nomor: ' . $disemination->letter_number)
            ->assertSee('Senin tanggal dua puluh satu bulan Desember tahun dua ribu dua puluh enam')
            ->assertSee('Haryo Radianto')
            ->assertSee('Jl. Tentara Pelajar No. 10, Bogor')
            ->assertSee('Moh. Baharuddin')
            ->assertSee('Padi Inpari 32 sebanyak 4 kg, dan Benih Cabai Rawit sebanyak 5 sachet')
            ->assertSee('Muh. Amiruddin Thamrin')
            ->assertSee('NIP. 197403232000031001')
            ->assertSee('Calibri', false)
            ->assertSee('font-size: 12pt', false)
            ->assertSee('size: A4', false)
            ->assertSee('#2E75B6', false)
            ->assertSee('kop-logo.png', false)
            ->assertDontSee('Kabupaten Sleman')
            ->assertDontSee('Jawa Tengah');

        $this->actingAs($this->gudang)
            ->get(route('admin.diseminations.print.formulir', $disemination))
            ->assertOk()
            ->assertSee('FORMULIR PENGGUNAAN BENIH/BIBIT')
            ->assertSee('Tanggal Pengambilan')
            ->assertSee('21 Desember 2026')
            ->assertSee('Padi Inpari 32')
            ->assertSee('Benih Cabai Rawit')
            ->assertSee('REQ-001')
            ->assertSee('Kelompok Tani Sukamaju')
            ->assertSee('Disetujui oleh:')
            ->assertSee('Diketahui oleh:')
            ->assertSee('Petugas Gudang Benih')
            ->assertSee('Haryo Radianto')
            ->assertSee('Muhammad Muharram')
            ->assertSee('Petugas Gudang Benih')
            ->assertSee('signature-table', false)
            ->assertSee('table-layout: fixed', false)
            ->assertDontSee('Kabupaten Sleman')
            ->assertDontSee('Jawa Tengah');

        $this->actingAs($this->gudang)
            ->get(route('admin.diseminations.print.lampiran', $disemination))
            ->assertOk()
            ->assertSee('Nomor')
            ->assertSee('Sifat')
            ->assertSee('Biasa')
            ->assertSee('Hal')
            ->assertSee('Persetujuan Bantuan Benih Padi')
            ->assertSee('Yth.')
            ->assertSee('Ketua Kelompok Tani')
            ->assertSee('Komoditas')
            ->assertSee('Varietas dan Kelas Benih/Galur')
            ->assertSee('Benih Padi')
            ->assertSee('Padi Inpari 32')
            ->assertSee('Benih Sayuran')
            ->assertSee('Benih Cabai Rawit')
            ->assertSee('#2E75B6', false)
            ->assertSee('kop-logo.png', false)
            ->assertDontSee('Kabupaten Sleman')
            ->assertDontSee('Jawa Tengah');
    }

    public function test_surat_diseminasi_is_a_separate_feature_under_diseminasi(): void
    {
        $disemination = $this->createDisemination();

        $this->actingAs($this->gudang)
            ->get(route('admin.diseminations.letters'))
            ->assertOk()
            ->assertSee('Surat Diseminasi')
            ->assertSee($disemination->letter_number)
            ->assertSee(route('admin.diseminations.upload', $disemination), false)
            ->assertSee('Batalkan');

        // Pengajuan Keluar hanya memuat pengajuan stok keluar per produk.
        $this->actingAs($this->gudang)
            ->get(route('admin.stock.outs.index'))
            ->assertOk()
            ->assertSee('Pengajuan Stok Keluar')
            ->assertDontSee('Pengajuan Keluar &amp; Surat Diseminasi', false)
            ->assertDontSee($disemination->letter_number);

        // Menu baru hanya bisa diakses Petugas Gudang.
        $this->actingAs($this->layanan)
            ->get(route('admin.diseminations.letters'))
            ->assertForbidden();
    }

    public function test_stock_in_out_page_separates_products_into_category_boxes(): void
    {
        $this->actingAs($this->gudang)
            ->get(route('admin.stock.index'))
            ->assertOk()
            ->assertSee('Padi')
            ->assertSee('Hortikultura')
            ->assertSee('Padi Inpari 32')
            ->assertSee('Benih Cabai Rawit')
            ->assertSee('data-modal-open="stock-in-modal-' . $this->productA->id . '"', false)
            ->assertSee(route('admin.stock.out.create', $this->productA), false)
            ->assertDontSee('stock-modal-' . $this->productA->id);
    }

    public function test_stock_history_displays_disemination_destination_after_approval(): void
    {
        $disemination = $this->createDisemination();

        $this->uploadSigned($disemination)->assertSessionHasNoErrors();

        $this->actingAs($this->gudang)
            ->post(route('admin.diseminations.approve', $disemination))
            ->assertSessionHas('success');

        $this->actingAs($this->gudang)
            ->get(route('admin.stock.history'))
            ->assertOk()
            ->assertSee('Diseminasi')
            ->assertSee('Moh. Baharuddin')
            ->assertSee($disemination->letter_number);
    }
}
