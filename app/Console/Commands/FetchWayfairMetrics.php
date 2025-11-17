<?php

namespace App\Console\Commands;

use App\Models\WayfairLmpData;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class FetchWayfairMetrics extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'lmpw:calculate';

    /**
     * The console command description.
     *
     * @var string
     */
    public function handle()
    {
        $data = WayfairLmpData::select('sku', 'parent')->distinct('sku')->orderBy('id', 'ASC')->get();

        foreach ($data as $d) {

            $this->info('Starting For :- ' . $d->sku . ' - ' . $d->epid);

            $parent = DB::connection('mysql2')->table('product_master')->where('sku', $d->sku)->value('parent');

            $itemID = 0;

            $ourPrice = DB::connection('mysql2')->table('wayfair_product_sheets')->where('sku', $d->sku)->value('price');

            $inv = DB::connection('mysql2')->table('shopify_skus')->where('sku', $d->sku)->value('inv');
            $ov_l30 = DB::connection('mysql2')->table('shopify_skus')->where('sku', $d->sku)->value('shopify_l30');
            $ov_dil = 0;
            $el_30 = 0;
            $e_dil = 0;
            $pft = 0;
            $roi = 0;
            $ov_clicks_l30 = 0;
            $cnv_percent = 0;
            $sprofit_percent = 0;
            $sroi_percent = 0;

            $productMaster = DB::connection('mysql2')->table('product_master')->where('sku', $d->sku)->value('Values');

            $arrayProductMaster = json_decode($productMaster);

            $lp = round($arrayProductMaster->lp ?? null, 2) ?? 0;

            $ship = round($arrayProductMaster->ship ?? null, 2) ?? 0;

            $percent = DB::connection('mysql2')->table('marketplace_percentages')->where('marketplace', 'Wayfair')->value('percentage');

            WayfairLmpData::where('sku', $d->sku)->update([
                'percent' => round($percent, 2) ?? 0,
                'lp' => $lp,
                'ship' => $ship,
                'inv' => $inv,
                'ov_l30' => $ov_l30,
                'ov_dil' => $ov_dil,
                'el_30' => $el_30,
                'e_dil' => $e_dil,
                'pft' => $pft,
                'roi' => $roi,
                'ov_clicks_l30' => $ov_clicks_l30,
                'cnv_percent' => $cnv_percent,
                'sprofit_percent' => $sprofit_percent,
                'sroi_percent' => $sroi_percent,
                'our_price' => $ourPrice ?? null, //123
                'link' =>  null, //123
                'item_id' =>  $itemID ?? null,
                'title' =>  null, //123
                'seller' =>  $resp[0]["seller"] ?? null, //123
                'condition' =>  null, //123
                'image' =>  null, //123
                'shipping_type' => null, //123
                'buying_option' => null,
                'shipping_cost' => $resp["shipping"] ?? null, //123
                'shipping_from' => null, //123
            ]);

            $this->info('Fetched For :- ' . $d->sku . ' - ' . $d->epid);
        }

        $this->info('Done Everything');
    }
}
