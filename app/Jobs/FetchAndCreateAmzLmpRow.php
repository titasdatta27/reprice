<?php

namespace App\Jobs;

use App\Models\AmazonLmpData;
use App\Services\AmazonApiService;
use Illuminate\Support\Facades\DB;
use App\Services\CommonInventoryService;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;

class FetchAndCreateAmzLmpRow implements ShouldQueue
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
    public function handle(): void
    {
        $sku = $this->sku;
        $epid = $this->epid;

        if (!is_null($epid)) {

            $ebayPriceForThisEPID = app(AmazonApiService::class)->getAmazonProductAndOffers($epid);

            $epidPrice = $ebayPriceForThisEPID["price"] + $ebayPriceForThisEPID["shipping"];
        } else {

            $epidPrice = 0;
        }

        $epid = is_null($epid) ? 'No EPID' : $epid;


        $metricsData = DB::connection('mysql2')->table('amazon_datsheets')->where('sku', $sku)->first();

        $shopifyData = app(CommonInventoryService::class)->getShopifyData($sku);

        $productsData = app(CommonInventoryService::class)->getProductsData($sku);

        $ship = $productsData['ship'];
        $lp = $productsData['lp'];
        $parent = $productsData['parent'];
        $ov_l30 = $shopifyData["qty"] ?? 0;
        $el30 = $metricsData->units_ordered_l30 ?? 0;
        $inv = $shopifyData["inv"] ?? 0;



        $ourPrice = $metricsData->price ?? 0;

        $pft = ($ourPrice > 0) ? number_format(((($ourPrice * 0.68) - $lp - $ship) / $ourPrice) * 100, 0) : 0;



        $mktPercent = DB::connection('mysql2')->table('marketplace_percentages')->where('marketplace', 'Ebay')->value('percentage');

        $ourItemID = $metricsData->item_id ?? null;

        $conversions = DB::connection('mysql2')
            ->table('amazon_datsheets')
            ->where('sku', $sku)
            ->value('sessions_l30');

        $cvr = ($conversions > 0) ? number_format(($el30 / $conversions) * 100, 1) : 0;

        $ovClicksL30 = DB::connection('mysql2')
            ->table('amazon_sp_campaign_reports')
            ->where('campaignName', $sku)
            ->where('report_date_range', 'L30')
            ->value('clicks');

        $spend = DB::connection('mysql2')
            ->table('amazon_sp_campaign_reports')
            ->where('campaignName', $sku)
            ->where('report_date_range', 'L30')
            ->value('spend');

        $ourPrice = (float)$ourPrice;
        $ship     = (float)$ship;
        $lp       = (float)$lp;
        $spend    = (float)$spend;
        $el30     = (float)$el30;

        // Prevent division by zero
        if ($ourPrice == 0 || $el30 == 0) {
            $tprft = 0;
        } else {
            $tprft = round(((($ourPrice * 0.81) - $lp - $ship - ($spend / $el30)) / $ourPrice), 2) * 100;
        }

        $troi = round($lp > 0 ? ((($ourPrice * 0.81) - $lp - $ship) / $lp) * 100 : 0, 2);

        $catalogData = app(AmazonApiService::class)->getProductDetails($epid);

        $image = $catalogData["images"][0]["link"] ?? "";
        $seller = $catalogData["brand"][0]["value"] ?? 'NA';

        AmazonLmpData::updateOrCreate(['sku' => $sku, 'epid' => $epid], [
            'image' => $image ?? 0,
            'seller' => $seller ?? 0,
            'inv' => $inv ?? 0,
            'ov_clicks_l30' => $ovClicksL30,
            'ov_l30' => $ov_l30 ?? 0,
            'ov_dil' => $inv > 0 ? ($ov_l30 / $inv) : 0,
            'el_30' => $el30 ?? 0,
            'e_dil' => 0,
            'pft' => $pft,
            'parent' => $parent ?? '',
            'sku' => $sku ?? '',
            'epid' => $epid,
            'price' => $epidPrice ?? 'NIL',
            'our_price' => $ourPrice,
            'link' => $epid == 'No EPID' ? '#' : 'https://amazon.com/dp/' . $epid,
            'item_id' => $metricsData->asin ?? '',
            'percent' => 0,
            'lp' => $lp ?? 0,
            'ship' => $ship ?? 0,
            "cvr" => $cvr,
            'trpft' => $tprft,
            'troi' => $troi,
            "conversions" => $conversions,
        ]);
    }
}
