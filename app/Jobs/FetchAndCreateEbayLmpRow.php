<?php

namespace App\Jobs;

use App\Models\LmpData;
use App\Services\CommonInventoryService;
use App\Services\EbayApiService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\DB;

class FetchAndCreateEbayLmpRow implements ShouldQueue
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

            $ebayPriceForThisEPID = app(EbayApiService::class)->doRepricing($epid);

            $epidPrice = is_null($this->epid) ? 'No EPID' : ($ebayPriceForThisEPID[0]["price"] ?? 0) + ($ebayPriceForThisEPID[0]["shipping_cost"] ?? 0);
        } else {

            $epidPrice = 0;
        }

        LmpData::where('sku', $sku)->where('epid', $epid)->delete();

        $metricsData = DB::connection('mysql2')->table('ebay_metrics')->where('sku', $sku)->first();

        $shopifyData = app(CommonInventoryService::class)->getShopifyData($sku);

        $productsData = app(CommonInventoryService::class)->getProductsData($sku);

        $ship = $productsData['ship'];
        $lp = $productsData['lp'];
        $parent = $productsData['parent'];
        $el30 = $metricsData->ebay_l30 ?? 0;
        $ov_l30 = $shopifyData["qty"] ?? 0;
        $inv = $shopifyData["inv"] ?? 0;

        $ourPrice = $metricsData->ebay_price ?? 0;

        $pft = ($ourPrice > 0) ? number_format(((($ourPrice * 0.71) - $lp - $ship) / $ourPrice) * 100, 0) : 0;

        $mktPercent = DB::connection('mysql2')->table('marketplace_percentages')->where('marketplace', 'Ebay')->value('percentage');

        $ourItemID = $metricsData->item_id ?? null;

        $conversions = $metricsData->views ?? 0;

        $cvr = ($conversions > 0) ? number_format(($el30 / $conversions) * 100, 1) : 0;

        $ovClicksL30 = DB::connection('mysql2')
            ->table('ebay_priority_reports')
            ->where('campaign_name', $sku)
            ->where('report_range', 'L30')
            ->value('cpc_clicks');

        $spend = DB::connection('mysql2')
            ->table('ebay_priority_reports')
            ->where('campaign_name', $sku)
            ->where('report_range', 'L30')
            ->value('cpc_ad_fees_payout_currency');

        $ourPrice = (float) $ourPrice;
        $lp       = (float) $lp;
        $ship     = (float) $ship;
        $spend    = (float) $spend;
        $el30     = (float) $el30;

        if ($ourPrice > 0 && $el30 > 0) {
            $tprft = round(((($ourPrice * 0.74) - $lp - $ship - ($spend / $el30)) / $ourPrice), 2) * 100;
        } else {
            $tprft = 0; // or handle invalid case
        }

        $troi = round($lp > 0 ? ((($ourPrice * 0.74) - $lp - $ship) / $lp) * 100 : 0, 2);

        LmpData::create([
            'tprofit' => $tprofit ?? 0,
            'troi' => $troi ?? 0,
            'views' => $conversions ?? 0,
            'inv' => $inv ?? 0,
            'ov_l30' => $ov_l30 ?? 0,
            'ov_clicks_l30' => $ovClicksL30,
            'ov_dil' => $inv > 0 ? ($ov_l30 / $inv) : 0,
            'el_30' => $el30 ?? 0,
            'e_dil' => 0,
            'pft' => $pft,
            'parent' => $parent ?? '',
            'sku' => $sku ?? '',
            'epid' => $epid ?? 'No EPID',
            'price' => $epidPrice ?? 'NIL',
            'our_price' => $ourPrice,
            'link' => $ebayPriceForThisEPID[0]['link'] ?? '',
            'item_id' => $metricsData->item_id ?? '',
            'percent' => 0,
            'lp' => $lp ?? 0,
            'ship' => $ship ?? 0,
            "cvr" => $cvr,
            "conversions" => $conversions,
        ]);
    }
}
