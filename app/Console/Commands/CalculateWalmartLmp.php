<?php

namespace App\Console\Commands;

use App\Models\SkuEpidMaster;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use App\Services\CommonInventoryService;
use App\Jobs\FetchAndCreateWalmartLmpRow;

class CalculateWalmartLmp extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'lmpwm:calculate';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Command description';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $delay = 0;

        $iterate = app(CommonInventoryService::class)->getAllSkus();



        foreach ($iterate as $d) {
            $epids = SkuEpidMaster::where('mktplace', 'walmart')->where('sku', $d->sku)->get();

            if (!$epids->isEmpty()) {

                foreach ($epids as $e) {

                    FetchAndCreateWalmartLmpRow::dispatch($e->sku, $e->epid)->delay(now()->addSeconds($delay))->onQueue('walmart');

                    $delay += 3;
                }
            } else {

                FetchAndCreateWalmartLmpRow::dispatch($d->sku)->delay(now()->addSeconds($delay))->onQueue('walmart');

                $delay += 3;
            }
        }

        return 0;
    }
}
