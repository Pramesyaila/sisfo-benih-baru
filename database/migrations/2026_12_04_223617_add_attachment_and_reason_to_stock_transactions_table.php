<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('stock_transactions', function (Blueprint $table) {
            $table->string('reason', 20)->nullable();          // diseminasi / mati (kosong untuk masuk & data lama)
            $table->string('attachment_path')->nullable();     // bukti masuk / surat TTD keluar
        });
    }

    public function down(): void
    {
        Schema::table('stock_transactions', function (Blueprint $table) {
            $table->dropColumn(['reason', 'attachment_path']);
        });
    }
};
