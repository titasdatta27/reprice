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
        Schema::create('ebay_campaign_ads_listings', function (Blueprint $table) {
            $table->id();
            $table->string('campaign_id')->index();
            $table->string('campaign_name')->nullable();
            $table->string('funding_model')->nullable();
            $table->json('channels')->nullable();
            $table->string('campaign_status')->nullable();
            $table->string('marketplace_id')->nullable();

            $table->string('ad_id')->nullable()->index();
            $table->string('listing_id')->nullable()->index();
            $table->string('inventory_reference_id')->nullable(); // SKU
            $table->string('ad_status')->nullable();
            $table->json('ad_budget')->nullable();

            $table->string('item_title')->nullable();
            $table->decimal('item_price', 15, 4)->nullable();
            $table->string('item_currency')->nullable();
            $table->integer('item_quantity')->nullable();

            // store raw json for debugging / full payloads
            $table->json('raw_campaign')->nullable();
            $table->json('raw_ad')->nullable();
            $table->json('raw_item')->nullable();

            $table->timestamps();

            $table->unique(['campaign_id', 'ad_id'], 'campaign_ad_unique');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        //
    }
};
