<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('provinces', function (Blueprint $table) {
            $table->id();
            $table->string('name')->unique();
            $table->timestamps();
        });

        Schema::create('regencies', function (Blueprint $table) {
            $table->id();
            $table->foreignId('province_id')->constrained('provinces')->cascadeOnDelete();
            $table->string('name');
            $table->timestamps();
            $table->unique(['province_id', 'name']);
        });

        Schema::create('stock_outs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('product_id')->constrained('products')->cascadeOnDelete();
            $table->string('reason', 20);                       // diseminasi / mati
            $table->unsignedInteger('qty');
            $table->string('status', 20)->default('menunggu_ttd'); // menunggu_ttd / selesai / dibatalkan
            $table->string('letter_number')->nullable();
            $table->date('letter_date');
            $table->foreignId('regency_id')->nullable()->constrained('regencies')->nullOnDelete();
            $table->string('recipient')->nullable();
            $table->text('purpose');
            $table->string('signer_name');
            $table->string('signer_position');
            $table->string('signed_file_path')->nullable();
            $table->foreignId('requested_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('completed_at')->nullable();
            $table->timestamps();
        });

        Schema::table('stock_transactions', function (Blueprint $table) {
            $table->foreignId('stock_out_id')->nullable()->constrained('stock_outs')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('stock_transactions', function (Blueprint $table) {
            $table->dropConstrainedForeignId('stock_out_id');
        });

        Schema::dropIfExists('stock_outs');
        Schema::dropIfExists('regencies');
        Schema::dropIfExists('provinces');
    }
};