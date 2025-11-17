<?php

use App\Models\SkuEpidMaster;

function checkSkuExistInTemu($sku)
{
    $data = SkuEpidMaster::where('mktplace', 'temu')->where('sku', $sku)->value("epid");

    return is_null($data) ? false : true;
}
