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
        Schema::create('google_shopping_product_ids', function (Blueprint $table) {
            $table->id();
            $table->text('sku')->nullable();
            $table->text('product_id')->nullable();
            $table->text('thumbnail')->nullable();
            $table->text('seller')->nullable();
            $table->text('link')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('google_shopping_product_ids');
    }
};
