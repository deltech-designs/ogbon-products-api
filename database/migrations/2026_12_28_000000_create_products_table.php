<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('products', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->text('description')->nullable();
            $table->integer('price');
            $table->string('sku')->unique();
            $table->string('status')->default('active');
            $table->timestamps();
        });

        DB::statement(
            'ALTER TABLE products ADD CONSTRAINT products_price_positive CHECK (price > 0)'
        );
        DB::statement(
            "ALTER TABLE products ADD CONSTRAINT products_status_allowed CHECK (status IN ('active', 'inactive'))"
        );
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('products');
    }
};
