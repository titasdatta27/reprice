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
        Schema::create('pricing_masters', function (Blueprint $table) {
            $table->id();
            $table->text('thumbnail')->nullable();
            $table->text('parent')->nullable();
            $table->text('sku')->nullable();
            $table->text('inv')->nullable();
            $table->text('ov_dil')->nullable();
            $table->text('avg_price')->nullable();
            $table->text('avg_profit')->nullable();
            $table->text('avg_roi')->nullable();
            $table->text('avg_cvr')->nullable();
            $table->text('total_views')->nullable();
            $table->text('total_req_views')->nullable();
            $table->text('total_l30_count')->nullable();
            $table->text('total_l60_count')->nullable();
            $table->text('msrp')->nullable();
            $table->text('map')->nullable();
            $table->text('lp')->nullable();
            $table->text('ship')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('pricing_masters');
    }
};
