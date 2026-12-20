<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('disemination_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('disemination_id')->constrained('diseminations')->cascadeOnDelete();
            $table->foreignId('product_id')->nullable()->constrained('products')->nullOnDelete();

            // Nama & satuan disimpan sebagai arsip surat bila produk berubah/dihapus.
            $table->string('product_name');
            $table->unsignedInteger('qty');
            $table->string('unit', 50)->nullable();

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('disemination_items');
    }
};
