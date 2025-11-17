<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class GoogleShoppingProductId extends Model
{
    protected $fillable = [
        'sku',
        'product_id',
        'thumbnail',
        'seller',
        'link'
    ];
}
