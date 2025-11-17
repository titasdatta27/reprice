<?php

namespace App\Console\Commands;

use App\Models\SkuEpidMaster;
use Illuminate\Console\Command;
use App\Jobs\FetchAndCreateTemuLmpRow;
use App\Models\TemuLmpData;
use App\Services\CommonInventoryService;

class CalculateTemuLmp extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'lmpt:calculate';

    public function handle()
    {
        $delay = 0;

        $iterate = app(CommonInventoryService::class)->getAllSkus();

        TemuLmpData::truncate();

        foreach ($iterate as $d) {

            $epids = SkuEpidMaster::where('mktplace', 'temu')->where('sku', $d->sku)->get();
            
            if (!$epids->isEmpty()) {

                foreach ($epids as $e) {

                    FetchAndCreateTemuLmpRow::dispatch($e->sku, $e->epid)->delay(now()->addSeconds($delay))->onQueue('temu');

                    $delay += 2;
                }
            } else {

                FetchAndCreateTemuLmpRow::dispatch($d->sku, null)->delay(now()->addSeconds($delay))->onQueue('temu');
            }
        }

        return 0;
    }
}
