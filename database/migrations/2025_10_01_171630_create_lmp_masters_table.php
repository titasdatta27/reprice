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
        Schema::create('lmp_masters', function (Blueprint $table) {
            $table->id();
            $table->text('parent')->nullable();
            $table->text('sku')->nullable();
            $table->double('our_price')->nullable();
            $table->double('ebay_lmp')->nullable();
            $table->double('amazon_lmp')->nullable();
            $table->double('google_lmp')->nullable();
            $table->double('doba_lmp')->nullable();
            $table->double('wayfair_lmp')->nullable();
            $table->double('walmart_lmp')->nullable();
            $table->double('temu_lmp')->nullable();
            $table->text('lowest_mktplace')->nullable();
            $table->double('lowest_price')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('lmp_masters');
    }
};
