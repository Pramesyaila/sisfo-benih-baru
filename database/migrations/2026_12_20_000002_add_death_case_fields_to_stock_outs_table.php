<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Kelengkapan Berita Acara kematian khusus produk kategori Ayam KUB.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('stock_outs', function (Blueprint $table) {
            $table->string('death_location')->nullable()->after('purpose');
            $table->text('death_cause')->nullable()->after('death_location');
            $table->text('death_symptoms')->nullable()->after('death_cause');
            $table->text('death_action')->nullable()->after('death_symptoms');
        });
    }

    public function down(): void
    {
        Schema::table('stock_outs', function (Blueprint $table) {
            $table->dropColumn(['death_location', 'death_cause', 'death_symptoms', 'death_action']);
        });
    }
};
