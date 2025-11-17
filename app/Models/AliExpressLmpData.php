<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AliExpressLmpData extends Model
{
    protected $fillable = [
        "sku",
        "epid",
        "price",
        "link",
        "item_id",
        "title",
        "seller",
        "condition",
        "image",
        "shipping_type",
        "buying_option",
        "shipping_cost",
        "shipping_from",
        "parent",
        "our_price",
        "inv",
        "ov_l30",
        "ov_dil",
        "el_30",
        "e_dil",
        "pft",
        "roi",
        "ov_clicks_l30",
        "cnv_percent",
        "sprofit_percent",
        "sroi_percent",
        "percent",
        "lp",
        "ship",
        "cvr",
        "conversions",
        "views",
        "tprofit",
        "troi",
    ];
}
