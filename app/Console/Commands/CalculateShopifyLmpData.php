<?php

namespace App\Console\Commands;

use App\Jobs\FetchAndCreateShopifyLmpRow;
use App\Models\SkuEpidMaster;
use App\Models\ShopifyLmpData;
use Illuminate\Console\Command;
use App\Services\CommonInventoryService;

class CalculateShopifyLmpData extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'lmpshopify:calculate';

    public function handle()
    {
        $delay = 0;

        $iterate = app(CommonInventoryService::class)->getAllSkus();

        ShopifyLmpData::truncate();

        foreach ($iterate as $d) {

            $epids = SkuEpidMaster::where('mktplace', 'shopify')->where('sku', $d->sku)->get();

            if (!$epids->isEmpty()) {

                foreach ($epids as $e) {

                    FetchAndCreateShopifyLmpRow::dispatch($e->sku, $e->epid)->delay(now()->addSeconds($delay))->onQueue('shopify');

                    $delay += 2;
                }
            } else {

                FetchAndCreateShopifyLmpRow::dispatch($d->sku, null)->delay(now()->addSeconds($delay))->onQueue('shopify');
            }
        }

        return 0;
    }
}
