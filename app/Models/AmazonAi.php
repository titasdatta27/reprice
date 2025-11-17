<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AmazonAi extends Model
{
    protected $fillable = [
        'sku',
        'parent',
        'inv',
        'impressions',
        'clicks',
        'units_sold',
        'profit',
        'our_price',
        'cvr',
        'ctr',
        'min_comp',
        'avg_comp',
        'price_gap',
        'ad_spends',
        'campaign_status',
        'lmps',
        'price_action',
        'price_value',
        'ad_action',
        'ad_value',
        'listing_action',
        'listing_value',
        'confidence',
        'summary',
        'tags',
    ];
}
