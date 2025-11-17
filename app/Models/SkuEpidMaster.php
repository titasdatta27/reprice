<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Crypt;

class SkuEpidMaster extends Model
{
    protected $fillable = [
        'mktplace',
        'sku',
        'epid'
    ];

    public function getIdAttribute($value)
    {
        return Crypt::encrypt($value);
    }
}
