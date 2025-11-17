<?php

namespace App\Jobs;

use App\Models\AliExpressLmpData;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use App\Services\CommonInventoryService;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;

class FetchAndCreateAliExpressLmpRow implements ShouldQueue
{
    use Queueable;

    public $sku;

    public $epid;

    public function __construct($sku, $epid = null)
    {
        $this->sku = $sku;
        $this->epid = $epid;
    }

    /**
     * Execute the job.
     */
    public function handle()
    {
        $sku = $this->sku;
        $epid = $this->epid;

        $epidPrice = 0;

        $apiKey = "1ce23be0f3d775e0d631854b4856791aefa6e003415b28e33eb99b5a9c6a83c9";

        $url = "https://serpapi.com/search.json?engine=google_immersive_product&more_stores=true&page_token={$epid}&api_key={$apiKey}";

        $payload = Http::get($url);

        $response = $payload->json();

        $allData = [];

        if (array_key_exists('product_results', $response)) {
            $allData = $response['product_results'];
        }

        if (!is_null($epid)) {
            if (array_key_exists('stores', $response['product_results'])) {
                $epidPrice = str_replace("$", "", $response['product_results']['stores'][0]["extracted_total"]) ?? 0;
                $seller = $response['product_results']['stores'][0]["name"];
                $image = $response['product_results']['thumbnails'][0];
            }
        } else {
            $epidPrice = 0;
        }

        $epidPrice = round($epidPrice, 2);

        AliExpressLmpData::where('sku', $sku)->where('epid', $epid)->delete();

        $metricsData = DB::connection('mysql2')->table('aliexpress_sheet_data')->where('sku', $sku)->first();

        $shopifyData = app(CommonInventoryService::class)->getShopifyData($sku);

        $productsData = app(CommonInventoryService::class)->getProductsData($sku);

        $ship = $productsData['ship'];
        $lp = $productsData['lp'];
        $parent = $productsData['parent'];
        $ov_l30 = $shopifyData["qty"] ?? 0;
        $inv = $shopifyData["inv"] ?? 0;

        $ourPrice = $metricsData->price ?? 0;

        $pft = ($ourPrice > 0) ? number_format(((($ourPrice * 0.71) - $lp - $ship) / $ourPrice) * 100, 0) : 0;

        $ourItemID = $metricsData->item_id ?? null;

        $conversions = DB::connection('mysql2')->table('aliexpress_sheet_data')
            ->where('sku', $sku)
            ->value('views');

        $cvr = ($conversions > 0) ? round(($ov_l30 / $conversions) * 100) : 0;

        $create = AliExpressLmpData::create([
            'inv' => $inv ?? 0,
            'ov_l30' => $ov_l30 ?? 0,
            'ov_dil' => $inv > 0 ? ($ov_l30 / $inv) : 0,
            'el_30' => $metricsData->aliexpress_l30 ?? 0,
            'e_dil' => 0,
            'pft' => $pft,
            'parent' => $parent ?? '',
            'sku' => $sku ?? '',
            'epid' => $epid ?? 'No EPID',
            'price' => $epidPrice ?? 'NIL',
            'our_price' => $ourPrice,
            'item_id' => $metricsData->item_id ?? '',
            'percent' => 0,
            'lp' => $lp ?? 0,
            'ship' => $ship ?? 0,
            'seller' => $seller ?? 0,
            'link' => $response['product_results']['stores'][0]["link"] ?? 0,
            'image' => $image ?? 0,
            // "cvr" => $cvr,
            "conversions" => $conversions,
            "views" => $conversions,
        ]);

        return $response;
    }
}
