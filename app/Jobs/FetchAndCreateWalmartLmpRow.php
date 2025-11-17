<?php

namespace App\Jobs;

use App\Models\WalmartLmpData;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use App\Services\CommonInventoryService;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;

class FetchAndCreateWalmartLmpRow implements ShouldQueue
{
    use Queueable;

    public $sku;

    public $epid;

    public function __construct($sku, $epid = null)
    {
        $this->sku = $sku;
        $this->epid = $epid;
    }

    public function handle(): void
    {
        $sku = $this->sku;
        $epid = $this->epid;

        if (!is_null($epid)) {


            $apiKey = "1ce23be0f3d775e0d631854b4856791aefa6e003415b28e33eb99b5a9c6a83c9";


            $url = "https://serpapi.com/search.json?engine=walmart_product&product_id={$epid}&api_key={$apiKey}";

            $payload = Http::get($url);

            $response = $payload->json();

            $allData = [];


            if (array_key_exists('product_result', $response)) {
                $allData = $response['product_result'];
            }
            $epidPrice = str_replace("$", "", $response['product_result']['price_map']['price']) ?? 0;
        } else {
            $epidPrice = 0;
        }


        WalmartLmpData::where('sku', $sku)->where('epid', $epid)->delete();

        $metricsData = DB::connection('mysql2')->table('walmart_metrics')->where('sku', $sku)->first();

        $shopifyData = app(CommonInventoryService::class)->getShopifyData($sku);

        $productsData = app(CommonInventoryService::class)->getProductsData($sku);

        $ship = $productsData['ship'];
        $lp = $productsData['lp'];
        $parent = $productsData['parent'];
        $ov_l30 = $shopifyData["qty"] ?? 0;
        $inv = $shopifyData["inv"] ?? 0;
        $el30 = is_null($metricsData) ? 0 : $metricsData->l30;

        $ourPrice = $metricsData->price ?? 0;

        $pft = ($ourPrice > 0) ? number_format(((($ourPrice * 0.80) - $lp - $ship) / $ourPrice) * 100, 0) : 0;

        $mktPercent = DB::connection('mysql2')->table('marketplace_percentages')->where('marketplace', 'Walmart')->value('percentage');

        $conversions = DB::connection('mysql2')
            ->table('walmart_campaign_reports')
            ->where('campaignName', $sku)
            ->where('report_range', 'L30')
            ->value('clicks');

        $cvr = ($conversions > 0) ? number_format(($ov_l30 / $conversions) * 100, 1) : 0;
        $url = DB::connection('mysql2')->table('walmart_product_sheet')->where('sku',$sku)->value('buy_link');
        preg_match('/(\d+)(?:\/)?$/', $url, $m);
        $ourItemID =  $m[1] ?? null;
        $create = WalmartLmpData::create([
            'inv' => $inv ?? 0,
            'ov_l30' => $ov_l30 ?? 0,
            'ov_dil' => $inv > 0 ? ($ov_l30 / $inv) : 0,
            'el_30' => $el30 ?? 0,
            'e_dil' => 0,
            'pft' => $pft,
            'parent' => $parent ?? '',
            'sku' => $sku ?? '',
            'epid' => $epid ?? 'No EPID',
            'price' => $epidPrice ?? 'NIL',
            'our_price' => $ourPrice,
            'link' => $response['product_result']['product_page_url'] ?? '',
            'item_id' => $ourItemID,
            'percent' => 0,
            'lp' => $lp ?? 0,
            'ship' => $ship ?? 0,
            "cvr" => $cvr,
            "conversions" => $conversions,
        ]);
    }
}
