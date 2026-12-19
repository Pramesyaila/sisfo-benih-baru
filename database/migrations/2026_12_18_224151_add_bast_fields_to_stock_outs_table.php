<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('stock_outs', function (Blueprint $table) {
            $table->string('first_name')->nullable();
            $table->string('first_position')->nullable();
            $table->text('first_address')->nullable();
            $table->string('first_nip', 30)->nullable();

            $table->string('second_name')->nullable();
            $table->string('second_position')->nullable();
            $table->text('second_address')->nullable();
            $table->string('second_nip', 30)->nullable();

            $table->string('knows_name')->nullable();
            $table->string('knows_position')->nullable();
            $table->string('knows_nip', 30)->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('stock_outs', function (Blueprint $table) {
            $table->dropColumn([
                'first_name', 'first_position', 'first_address', 'first_nip',
                'second_name', 'second_position', 'second_address', 'second_nip',
                'knows_name', 'knows_position', 'knows_nip',
            ]);
        });
    }
};