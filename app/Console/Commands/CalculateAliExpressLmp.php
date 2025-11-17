<?php

namespace App\Console\Commands;

use App\Jobs\FetchAndCreateAliExpressLmpRow;
use App\Models\SkuEpidMaster;
use Illuminate\Console\Command;
use App\Models\AliExpressLmpData;
use App\Services\CommonInventoryService;

class CalculateAliExpressLmp extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'lmpaliex:calculate';

    public function handle()
    {
        $delay = 0;

        $iterate = app(CommonInventoryService::class)->getAllSkus();

        AliExpressLmpData::truncate();

        foreach ($iterate as $d) {

            $epids = SkuEpidMaster::where('mktplace', 'aliexpress')->where('sku', $d->sku)->get();

            if (!$epids->isEmpty()) {

                foreach ($epids as $e) {

                    FetchAndCreateAliExpressLmpRow::dispatch($e->sku, $e->epid)->delay(now()->addSeconds($delay))->onQueue('aliex');

                    $delay += 2;
                }
            } else {

                FetchAndCreateAliExpressLmpRow::dispatch($d->sku, null)->delay(now()->addSeconds($delay))->onQueue('aliex');
            }
        }

        return 0;
    }
}
