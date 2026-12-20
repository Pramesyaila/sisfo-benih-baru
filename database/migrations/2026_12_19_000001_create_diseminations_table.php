<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Data surat Diseminasi (pengeluaran produk tanpa pembayaran).
 *
 * Satu surat dapat memuat beberapa produk (lihat tabel disemination_items).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('diseminations', function (Blueprint $table) {
            $table->id();
            $table->string('letter_number')->nullable();
            $table->date('event_date');

            // Pihak Pertama (penyerah)
            $table->string('first_name');
            $table->string('first_position');
            $table->text('first_address');
            $table->string('first_nip', 30)->nullable();

            // Pihak Kedua (penerima)
            $table->string('second_name');
            $table->string('second_position');
            $table->text('second_address');
            $table->string('second_nip', 30)->nullable();

            // Mengetahui / menyetujui Berita Acara
            $table->string('knows_name');
            $table->string('knows_position');
            $table->string('knows_nip', 30)->nullable();

            // Kelengkapan Formulir Penggunaan Benih/Bibit (lampiran)
            $table->string('request_number')->nullable();
            $table->string('requester_name')->nullable();
            $table->string('division')->nullable();
            $table->string('pj_name')->nullable();
            $table->string('pj_nip', 30)->nullable();
            $table->string('manager_name')->nullable();
            $table->string('manager_nip', 30)->nullable();
            $table->string('warehouse_officer_name')->nullable();
            $table->string('warehouse_officer_nip', 30)->nullable();

            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('diseminations');
    }
};
