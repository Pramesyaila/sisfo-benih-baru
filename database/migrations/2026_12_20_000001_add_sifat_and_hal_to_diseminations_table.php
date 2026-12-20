<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Kelengkapan surat Persetujuan Permohonan Benih Padi (lampiran diseminasi).
 * Hal memiliki nilai bawaan "Persetujuan Permohonan Benih Padi" tetapi tetap
 * dapat diubah saat membuat surat.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('diseminations', function (Blueprint $table) {
            $table->string('sifat')->nullable()->after('letter_number');
            $table->string('hal')->nullable()->after('sifat');
        });
    }

    public function down(): void
    {
        Schema::table('diseminations', function (Blueprint $table) {
            $table->dropColumn(['sifat', 'hal']);
        });
    }
};
