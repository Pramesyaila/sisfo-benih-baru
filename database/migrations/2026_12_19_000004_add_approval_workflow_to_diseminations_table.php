<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Diseminasi tidak lagi langsung mengurangi stok saat surat dibuat.
 *
 * Alur: surat dibuat (menunggu_ttd) -> surat bertanda tangan diunggah
 * (menunggu_persetujuan) -> disetujui (selesai, stok berkurang).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('diseminations', function (Blueprint $table) {
            $table->string('status', 20)->default('menunggu_ttd')->after('event_date');
            $table->string('signed_file_path')->nullable()->after('status');
            $table->timestamp('signed_uploaded_at')->nullable()->after('signed_file_path');
            $table->foreignId('approved_by')->nullable()->after('signed_uploaded_at')
                ->constrained('users')->nullOnDelete();
            $table->timestamp('approved_at')->nullable()->after('approved_by');
        });

        // Data lama sudah mengurangi stok saat dibuat, jadi dianggap selesai.
        DB::table('diseminations')->update(['status' => 'selesai']);
    }

    public function down(): void
    {
        Schema::table('diseminations', function (Blueprint $table) {
            $table->dropConstrainedForeignId('approved_by');
            $table->dropColumn(['status', 'signed_file_path', 'signed_uploaded_at', 'approved_at']);
        });
    }
};
