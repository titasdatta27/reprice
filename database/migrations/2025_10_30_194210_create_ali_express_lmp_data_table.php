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
        Schema::create('ali_express_lmp_data', function (Blueprint $table) {
            $table->id();
            $table->text("sku")->nullable();
            $table->text("epid")->nullable();
            $table->double("price")->nullable();
            $table->text("link")->nullable();
            $table->text("item_id")->nullable();
            $table->text("title")->nullable();
            $table->text("seller")->nullable();
            $table->text("condition")->nullable();
            $table->text("image")->nullable();
            $table->text("shipping_type")->nullable();
            $table->text("buying_option")->nullable();
            $table->text("shipping_cost")->nullable();
            $table->text("shipping_from")->nullable();
            $table->text("parent")->nullable();
            $table->double("our_price")->nullable();
            $table->text("inv")->nullable();
            $table->text("ov_l30")->nullable();
            $table->text("ov_dil")->nullable();
            $table->text("el_30")->nullable();
            $table->text("e_dil")->nullable();
            $table->text("pft")->nullable();
            $table->text("roi")->nullable();
            $table->text("ov_clicks_l30")->nullable();
            $table->text("cnv_percent")->nullable();
            $table->text("sprofit_percent")->nullable();
            $table->text("sroi_percent")->nullable();
            $table->text("percent")->nullable();
            $table->text("lp")->nullable();
            $table->text("ship")->nullable();
            $table->text("cvr")->nullable();
            $table->text("conversions")->nullable();
            $table->text("views")->nullable();
            $table->text("tprofit")->nullable();
            $table->text("troi")->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('ali_express_lmp_data');
    }
};
