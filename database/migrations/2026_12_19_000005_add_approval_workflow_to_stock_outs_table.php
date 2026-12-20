<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Pengajuan stok keluar: unggah surat TTD tidak lagi langsung mengurangi stok.
 * Stok baru berkurang setelah pengajuan disetujui.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('stock_outs', function (Blueprint $table) {
            $table->timestamp('signed_uploaded_at')->nullable()->after('signed_file_path');
            $table->foreignId('approved_by')->nullable()->after('signed_uploaded_at')
                ->constrained('users')->nullOnDelete();
            $table->timestamp('approved_at')->nullable()->after('approved_by');
        });
    }

    public function down(): void
    {
        Schema::table('stock_outs', function (Blueprint $table) {
            $table->dropConstrainedForeignId('approved_by');
            $table->dropColumn(['signed_uploaded_at', 'approved_at']);
        });
    }
};
