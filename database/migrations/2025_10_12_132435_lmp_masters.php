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
        Schema::table('lmp_masters', function (Blueprint $table) {
            $table->text('amz_link');
            $table->text('ebay_link');
            $table->text('walm_link');
            $table->text('google_link');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('lmp_masters', function (Blueprint $table) {
            //
        });
    }
};
