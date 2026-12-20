<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Foto dokumentasi Berita Acara (Lampiran : Dokumentasi Berita Acara).
 * Satu pengajuan dapat memiliki banyak foto.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('stock_out_photos', function (Blueprint $table) {
            $table->id();
            $table->foreignId('stock_out_id')->constrained('stock_outs')->cascadeOnDelete();
            $table->string('file_path');
            $table->string('original_name')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('stock_out_photos');
    }
};
