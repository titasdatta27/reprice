<?php

namespace App\Console\Commands;

use App\Jobs\FetchAndCreateTiktokLmpRow;
use App\Models\SkuEpidMaster;
use App\Models\TiktokLmpData;
use Illuminate\Console\Command;
use App\Services\CommonInventoryService;

class CalculateTiktokLmp extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'lmptiktok:calculate';

    public function handle()
    {
        $delay = 0;

        $iterate = app(CommonInventoryService::class)->getAllSkus();

        TiktokLmpData::truncate();

        foreach ($iterate as $d) {

            $epids = SkuEpidMaster::where('mktplace', 'Tiktok Shop')->where('sku', $d->sku)->get();

            if (!$epids->isEmpty()) {

                foreach ($epids as $e) {

                    FetchAndCreateTiktokLmpRow::dispatch($e->sku, $e->epid)->delay(now()->addSeconds($delay))->onQueue('tiktok');

                    $delay += 2;
                }
            } else {

                FetchAndCreateTiktokLmpRow::dispatch($d->sku, null)->delay(now()->addSeconds($delay))->onQueue('tiktok');
            }
        }

        return 0;
    }
}
