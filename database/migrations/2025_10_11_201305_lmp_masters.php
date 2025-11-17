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
            $table->double('ov_dil');
            $table->double('inv');
            $table->double('ov_l30');
            $table->double('views');
            $table->double('link');
            $table->double('pfrt');
            $table->double('cvr');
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
