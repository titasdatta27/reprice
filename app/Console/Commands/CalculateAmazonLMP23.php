<?php

namespace App\Console\Commands;

use App\Models\AmazonLmpData;
use App\Models\SkuEpidMaster;
use Illuminate\Console\Command;
use App\Services\AmazonApiService;
use Illuminate\Support\Facades\DB;
use App\Services\CommonInventoryService;

class CalculateAmazonLMP23 extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'lmp2a:calculate';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'This Command Will Calculate LMP For Each SKU Using Amazon API';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        // 🔹 Step 1: Get unique SKUs with parent (first row’s parent per SKU)
        $iterate = app(CommonInventoryService::class)->getAllSkus();


        AmazonLmpData::truncate();

        // 🔹 Step 2: Loop through each SKU
        foreach ($iterate as $d) {

            // 🚫 Skip if SKU contains "PARENT"
            if (stripos($d->sku, 'PARENT') !== false) {
                $this->warn("⏭️ Skipped SKU: {$d->sku} (contains 'PARENT')");
                continue;
            }

            // Fetch all EPIDs for this SKU from SkuEpidMaster
            $epids = SkuEpidMaster::where('mktplace', 'amazon')
                ->where('sku', $d->sku)
                ->pluck('epid');

            // Common details (independent of EPID)
            $itemID = DB::connection('mysql2')->table('amazon_datsheets')
                ->where('sku', $d->sku)
                ->value('asin');

            $ourPrice = DB::connection('mysql2')->table('amazon_datsheets')
                ->where('sku', $d->sku)
                ->value('price');

            $inv = DB::connection('mysql2')->table('shopify_skus')
                ->where('sku', $d->sku)
                ->value('inv');

            $ov_l30 = DB::connection('mysql2')->table('shopify_skus')
                ->where('sku', $d->sku)
                ->value('quantity');

            $el_30 = DB::connection('mysql2')->table('amazon_datsheets')
                ->where('sku', $d->sku)
                ->value('units_ordered_l30');

            $productMaster = DB::connection('mysql2')
                ->table('product_master')
                ->where('sku', $d->sku)
                ->value('Values');

            $arrayProductMaster = json_decode($productMaster);

            $lp   = $arrayProductMaster->lp   ?? 0;
            $ship = $arrayProductMaster->ship ?? 0;

            $percent = DB::connection('mysql2')
                ->table('marketplace_percentages')
                ->where('marketplace', 'Amazon')
                ->value('percentage');


            $conversions = DB::connection('mysql2')->table('amazon_datsheets')
                ->where('sku', $d->sku)
                ->value('sessions_l30');

            $cvr = ($conversions > 0) ? number_format($ov_l30 / $conversions, 1) * 100 : 0;

            // 🔹 Case 1: If EPIDs exist → process each EPID

            if (!$epids->isEmpty()) {
                foreach ($epids as $epid) {
                    $resp = app(AmazonApiService::class)->getAmazonProductAndOffers($epid);
                    $newPrice = $resp['price'] + $resp['shipping'];
                    print_r($resp['price']);
                    $this->info("Starting For :- {$d->sku} - {$epid}");

                    AmazonLmpData::create([
                        'cvr'          => round($cvr, 2) ?? 0,
                        'conversions'          => $conversions ?? 0,
                        'percent'          => round($percent, 2) ?? 0,
                        'lp'               => round($lp, 2),
                        'ship'             => round($ship, 2),
                        'inv'              => $inv,
                        'ov_l30'           => $ov_l30,
                        'ov_dil'           => 0,
                        'el_30'            => $el_30,
                        'e_dil'            => 0,
                        'pft' => ($ourPrice > 0)
                            ? number_format(((($ourPrice * 0.68) - $lp - $ship) / $ourPrice) * 100, 0)
                            : 0,
                        'roi'              => 0,
                        'ov_clicks_l30'    => 0,
                        'cnv_percent'      => 0,
                        'sprofit_percent'  => 0,
                        'sroi_percent'     => 0,
                        'parent'           => $d->parent,
                        'sku'              => $d->sku,
                        'epid'             => $epid,
                        'price'            => ($newPrice) ?? 0,
                        'our_price'        => $ourPrice ?? null,
                        'link'             => $resp[0]["link"] ?? null,
                        'item_id'          => $resp["asin"] ?? null,
                        'title'            => $resp[0]["title"] ?? null,
                        'seller'           => $resp[0]["seller"] ?? null,
                        'condition'        => $resp[0]["condition"] ?? null,
                        'image'            => $resp["image"] ?? null,
                        'shipping_type'    => $resp[0]["shipping_type"] ?? null,
                        'buying_option'    => $resp[0]["buying_options"] ?? null,
                        'shipping_cost'    => $resp["shipping"] ?? null,
                        'shipping_from'    => $resp[0]["shipping_from"] ?? null,
                    ]);

                    $this->info("Inserted For :- {$d->sku} - {$epid} - {$newPrice}");
                }
            } else {
                // 🔹 Case 2: No EPIDs → still insert one row with nulls
                AmazonLmpData::create([
                    'cvr'          => round($cvr, 2) ?? 0,
                    'conversions'          => $conversions ?? 0,
                    'percent'          => round($percent, 2) ?? 0,
                    'lp'               => round($lp, 2),
                    'ship'             => round($ship, 2),
                    'inv'              => $inv,
                    'ov_l30'           => $ov_l30,
                    'ov_dil'           => 0,
                    'el_30'            => $el_30,
                    'e_dil'            => 0,
                    'pft'              => ($ourPrice > 0) ? number_format(((($ourPrice * 0.68) - $lp - $ship) / $ourPrice) * 100, 0) : 0,
                    'roi'              => 0,
                    'ov_clicks_l30'    => 0,
                    'cnv_percent'      => 0,
                    'sprofit_percent'  => 0,
                    'sroi_percent'     => 0,
                    'parent'           => $d->parent,
                    'sku'              => $d->sku,
                    'epid'             => null,   // no EPID
                    'price'            => 'No EPID',
                    'our_price'        => $ourPrice ?? 0,
                    'link'             => null,
                    'item_id'          => $itemID ?? null,
                    'title'            => null,
                    'seller'           => null,
                    'condition'        => null,
                    'image'            => null,
                    'shipping_type'    => null,
                    'buying_option'    => null,
                    'shipping_cost'    => null,
                    'shipping_from'    => null,
                ]);

                $this->warn("⚠️ Inserted fallback row for SKU: {$d->sku} (no EPIDs)");
            }
        }

        $this->info('✅ Done Everything');
    }
}
