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
        Schema::table('ebay_ais', function (Blueprint $table) {
            $table->text('listing_rec')->nullable();
            $table->text('competitor_rec')->nullable();
            $table->text('other_rec')->nullable();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('ebay_ais', function (Blueprint $table) {
            //
        });
    }
};
