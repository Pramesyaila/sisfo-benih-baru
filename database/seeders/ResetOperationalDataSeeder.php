<?php

namespace Database\Seeders;

use App\Models\LandingContent;
use App\Models\Product;
use App\Models\StockTransaction;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Membersihkan data operasional dan menyusun ulang katalog dari seeder resmi.
 *
 * Yang dipertahankan:
 * - akun pengguna
 * - provinsi & kabupaten/kota
 * - gambar landing page, logo, dan foto profil
 *
 * Yang dihapus:
 * - seluruh transaksi pesanan, pembayaran, faktur, billing, pengiriman,
 *   diseminasi, stok masuk/keluar, notifikasi, dan arsip lama
 * - produk & kategori yang tidak sesuai CategorySeeder/ProductSeeder
 */
class ResetOperationalDataSeeder extends Seeder
{
    public function run(): void
    {
        $tables = [
            'notifications',
            'completion_receipts',
            'payment_proofs',
            'invoices',
            'billings',
            'order_items',
            'orders',
            'disemination_items',
            'diseminations',
            'stock_transactions',
            'stock_outs',
            'archived_contracts',
            'archived_invoices',
            'archived_pnbp_bills',
            'products',
            'categories',
        ];

        Schema::disableForeignKeyConstraints();

        try {
            foreach ($tables as $table) {
                DB::table($table)->truncate();
            }
        } finally {
            Schema::enableForeignKeyConstraints();
        }

        // Kategori & produk resmi. Jangan pakai DatabaseSeeder di sini agar
        // akun pengguna yang sudah ada tidak ikut di-reset.
        $this->call([
            CategorySeeder::class,
            ProductSeeder::class,
        ]);

        // Catat stok awal setiap produk agar riwayat stok konsisten dengan
        // jumlah stok yang tampil di katalog.
        $actorId = User::where('role', User::ROLE_PETUGAS_GUDANG)->value('id')
            ?? User::where('is_super_admin', true)->value('id');

        Product::orderBy('id')->each(function (Product $product) use ($actorId) {
            StockTransaction::create([
                'product_id' => $product->id,
                'type' => 'masuk',
                'qty' => $product->stock,
                'stock_before' => 0,
                'stock_after' => $product->stock,
                'note' => 'Stok awal katalog',
                'user_id' => $actorId,
            ]);
        });

        // Bersihkan teks uji pada landing page, tetapi pertahankan logo/gambar.
        $landing = LandingContent::current();
        $landing->update([
            'hero_title' => 'Benih & bibit pilihan untuk langkah tumbuh berikutnya.',
            'hero_subtitle' => 'Temukan produk, cek ketersediaan, lalu ajukan pesanan dengan proses yang jelas.',
            'announcement' => null,
        ]);
    }
}
