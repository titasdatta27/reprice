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
        Schema::create('amazon_ais', function (Blueprint $table) {
            $table->id();
            $table->text('sku')->nullable();
            $table->text('parent')->nullable();
            $table->double('inv')->nullable();
            $table->double('impressions')->nullable();
            $table->double('clicks')->nullable();
            $table->double('units_sold')->nullable();
            $table->double('profit')->nullable();
            $table->double('our_price')->nullable();
            $table->double('cvr')->nullable();
            $table->double('ctr')->nullable();
            $table->double('min_comp')->nullable();
            $table->double('avg_comp')->nullable();
            $table->double('price_gap')->nullable();
            $table->double('ad_spends')->nullable();
            $table->string('campaign_status')->nullable();
            $table->json('lmps')->nullable();

            // ✅ Change these to string
            $table->string('price_action')->nullable();
            $table->double('price_value')->nullable();
            $table->string('ad_action')->nullable();
            $table->double('ad_value')->nullable();
            $table->string('listing_action')->nullable();
            $table->double('listing_value')->nullable();

            $table->text('confidence')->nullable();
            $table->text('summary')->nullable();
            $table->json('tags')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('amazon_ais');
    }
};
