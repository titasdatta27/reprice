<?php

namespace App\Console\Commands;

use App\Models\PricingMaster;
use App\Services\CommonInventoryService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class SyncPricingMaster extends Command
{

    protected $signature = 'sync:pricing-master';

    public function handle()
    {
        $allSkus = app(CommonInventoryService::class)->getAllSkus();

        foreach ($allSkus as $data) {
            $sku = $data->sku;

            // getting all instances ready for fetching data
            $shopifyInstance = DB::connection('mysql2')->table('shopify_skus')->where('sku', $sku)->first();
            $productInstance = DB::connection('mysql2')->table('product_master')->where('sku', $sku)->first();
            $valuesString = $productInstance->Values;
            $valuesJson = json_decode($valuesString, true);

            // gathering all vars together for better readability
            $inv = $shopifyInstance->inv ?? 0;
            $thumbnail = $shopifyInstance->image_src ?? '';
            $ovl30 = $shopifyInstance->quantity ?? 0;
            $parent = $productInstance->parent ?? 0;
            $msrp = $valuesJson["msrp"] ?? 0;
            $map = $valuesJson["map"] ?? 0;
            $lp = $valuesJson["lp"] ?? 0;
            $ship = $valuesJson["ship"] ?? 0;
            $ovDil = $inv > 0 ? ($ovl30 / $inv) : 0;

            PricingMaster::updateOrCreate(['sku' => $sku], [
                'thumbnail' => $thumbnail,
                'parent' => $parent,
                'sku' => $sku,
                'inv' => $inv,
                'ov_dil' => round($ovDil, 2),
                'msrp' => $msrp,
                'map' => $map,
                'lp' => round($lp, 2),
                'ship' => $ship,
            ]);

            echo "🛫 Upserted " . $sku . "\n";
        }
    }
}
