<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('diseminations', function (Blueprint $table) {
    $table->text('kepada')->nullable();
    $table->string('contact_person')->nullable();
    $table->string('signed_persetujuan_path')->nullable();
    $table->string('signed_formulir_path')->nullable();
});
Schema::table('disemination_items', function (Blueprint $table) {
    $table->string('kelompok_tani')->nullable();
});
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        //
    }
};
