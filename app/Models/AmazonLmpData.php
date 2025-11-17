<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AmazonLmpData extends Model
{
    protected $table = "lmpa_data";
    protected $fillable = [
        'trpft',
        'troi',
        'inv',
        'ov_l30',
        'ov_dil',
        'el_30',
        'e_dil',
        'pft',
        'roi',
        'ov_clicks_l30',
        'cnv_percent',
        'sprofit_percent',
        'sroi_percent',
        'parent',
        'sku',
        'epid',
        'price',
        'our_price',
        'link',
        'item_id',
        'title',
        'seller',
        'condition',
        'image',
        'shipping_type',
        'buying_option',
        'shipping_cost',
        'percent',
        'lp',
        'ship',
        'shipping_from',
        "cvr",
        "conversions"
    ];
}
