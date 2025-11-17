<?php

namespace App\Console\Commands;

use App\Models\BestBuyLmp;
use App\Models\SkuEpidMaster;
use Illuminate\Console\Command;
use App\Jobs\FetchAndCreateBbLmpRow;
use App\Services\CommonInventoryService;

class CalculateBestBuyLmp extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'lmpbb:calculate';

    public function handle()
    {
        $delay = 0;

        $iterate = app(CommonInventoryService::class)->getAllSkus();

        BestBuyLmp::truncate();

        foreach ($iterate as $d) {

            $epids = SkuEpidMaster::where('mktplace', 'bestbuy')->where('sku', $d->sku)->get();
            
            if (!$epids->isEmpty()) {

                foreach ($epids as $e) {

                    FetchAndCreateBbLmpRow::dispatch($e->sku, $e->epid)->delay(now()->addSeconds($delay))->onQueue('bestbuy');

                    $delay += 2;
                }
            } else {

                FetchAndCreateBbLmpRow::dispatch($d->sku, null)->delay(now()->addSeconds($delay))->onQueue('bestbuy');
            }
        }

        return 0;
    }
}
