<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PricingMaster extends Model
{
    protected $fillable = [
        'thumbnail',
        'parent',
        'sku',
        'inv',
        'ov_dil',
        'avg_price',
        'avg_profit',
        'avg_roi',
        'avg_cvr',
        'total_views',
        'total_req_views',
        'total_l30_count',
        'total_l60_count',
        'msrp',
        'map',
        'lp',
        'ship',
    ];
}
