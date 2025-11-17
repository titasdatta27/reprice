<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class LmpMaster extends Model
{
    protected $fillable = [
        'parent',
        'sku',
        'our_price',
        'ebay_lmp',
        'amazon_lmp',
        'google_lmp',
        'doba_lmp',
        'wayfair_lmp',
        'walmart_lmp',
        'temu_lmp',
        'lowest_mktplace',
        'lowest_price',
        'ov_dil',
        'inv',
        'ov_l30',
        'views',
        'link',
        'pfrt',
        'cvr',
        'ebay_link',
        'amz_link',
        'walm_link',
        'google_link',
    ];
}
