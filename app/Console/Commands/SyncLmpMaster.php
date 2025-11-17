<?php

namespace App\Console\Commands;

use App\Models\AmazonLmpData;
use App\Models\LmpData;
use App\Models\LmpgData;
use App\Models\LmpMaster;
use App\Models\WalmartLmpData;
use App\Services\CommonInventoryService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class SyncLmpMaster extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'repricer:sync';

    public function handle()
    {
        $delay = 0;

        $iterate = app(CommonInventoryService::class)->getAllSkus();


        LmpMaster::truncate();


        foreach ($iterate as $d) {
            $sku    = $d->sku;
            $parent = $d->parent;

            // fetch prices (your existing logic)
            $common = app(CommonInventoryService::class)->getShopifyData($sku);
            $shopifyData = app(CommonInventoryService::class)->getShopifyData($sku);
            $productsData = app(CommonInventoryService::class)->getProductsData($sku);

            $ourPrice    = $common['price'] ?? 0;
            $ebayLmpData     = LmpData::whereNot('price', 0)->whereNotNull('price')->where('sku', $sku)->orderBy('price', 'ASC')->first();
            $amazonLmpData   = AmazonLmpData::whereNot('price', 0)->whereNotNull('price')->where('sku', $sku)->orderBy('price', 'ASC')->first();
            $googleLmpData   = LmpgData::whereNot('price', 0)->whereNotNull('price')->where('sku', $sku)->orderBy('price', 'ASC')->first();
            $walmartLmpData   = WalmartLmpData::whereNot('price', 0)->whereNotNull('price')->where('sku', $sku)->orderBy('price', 'ASC')->first();


            $ebayLmp     = $ebayLmpData->price ?? null;
            $amazonLmp   = $amazonLmpData->price ?? null;
            $googleLmp   = $googleLmpData->price ?? null;
            $walmartLmp   = $walmartLmpData->price ?? null;

            $dobaLmp     = null;
            $wayfairLmp  = null;
            $temuLmp     = null;


            // Order here defines tie-break priority
            $prices = [
                'ebay'      => $ebayLmp,
                'amazon'    => $amazonLmp,
                'google'    => $googleLmp,
                'doba'      => $dobaLmp,
                'wayfair'   => $wayfairLmp,
                'walmart'   => $walmartLmp,
                'temu'      => $temuLmp,
            ];

            // Keep only numeric > 0 values (treat 0 as "no price")
            $valid = [];
            foreach ($prices as $key => $val) {
                if (is_numeric($val) && (float)$val > 0) {
                    $valid[$key] = (float)$val;
                }
            }

            if (empty($valid)) {
                $lowestMarketplaceName = ''; // no valid prices
                $lowestPrice = 0;
            } else {
                $minPrice = min($valid);

                // find marketplace key that first matches the min (respects priority/order)
                $lowestMarketplaceKey = '';
                foreach ($prices as $key => $val) {
                    if (isset($valid[$key]) && (float)$valid[$key] === (float)$minPrice) {
                        $lowestMarketplaceKey = $key;
                        break;
                    }
                }

                // human-friendly names to store in DB
                $marketplaceNames = [
                    'our_price' => 'Our Price',
                    'ebay'      => 'eBay',
                    'amazon'    => 'Amazon',
                    'google'    => 'Google',
                    'doba'      => 'Doba',
                    'wayfair'   => 'Wayfair',
                    'walmart'   => 'Walmart',
                    'temu'      => 'Temu',
                ];

                $lowestMarketplaceName = $marketplaceNames[$lowestMarketplaceKey] ?? $lowestMarketplaceKey;
                $lowestPrice = number_format($minPrice, 2, '.', ''); // "123.45"
            }

            $ship = $productsData['ship'];
            $lp = $productsData['lp'];
            $el30 = $metricsData->ebay_l30 ?? 0;
            $ov_l30 = $shopifyData["qty"] ?? 0;
            $inv = $shopifyData["inv"] ?? 0;
            $pft = ($ourPrice > 0) ? round(((($ourPrice * 0.71) - $lp - $ship) / $ourPrice) * 100, 0) : 0;

            $conversions = $metricsData->views ?? 0;
            // $cvr = ($conversions > 0) ? round(($el30 / $conversions) * 100) : 0;

            LmpMaster::updateOrCreate(
                ['sku' => $sku],
                [
                    'ov_l30'          => $ov_l30,
                    'inv'             => $inv,
                    'pfrt'            => $pft,
                    'views'           => 0,
                    'link'            => 0,
                    'cvr'             => 0,
                    'ov_dil'          => $inv > 0 ? (float)number_format(($ov_l30 / $inv) * 100, 2) : 0,
                    'parent'          => $parent,
                    'our_price'       => $ourPrice ?? 0,
                    'ebay_lmp'        => $ebayLmp ?? 0,
                    'amazon_lmp'      => $amazonLmp ?? 0,
                    'google_lmp'      => $googleLmp ?? 0,
                    'amz_link'        => "https://www.amazon.com/dp/" . ($amazonLmpData->item_id ?? null),
                    'ebay_link'       => "https://www.ebay.com/itm/" . ($ebayLmpData->item_id ?? null),
                    'walm_link'       => "https://walmart.com/ip/" . ($walmartLmpData->item_id ?? null),
                    'google_link'     => "",
                    'doba_lmp'        => $dobaLmp ?? 0,
                    'wayfair_lmp'     => $wayfairLmp ?? 0,
                    'walmart_lmp'     => $walmartLmp ?? 0,
                    'temu_lmp'        => $temuLmp ?? 0,
                    'lowest_mktplace' => $lowestMarketplaceName ?? 0,
                    'lowest_price'    => $lowestPrice ?? 0,
                ]
            );
        }

        return 0;
    }
}
