<?php

namespace App\Console\Commands;

use App\Jobs\FetchAndCreateAmzFbaLmpRow;
use App\Models\SkuEpidMaster;
use Illuminate\Console\Command;
use App\Services\CommonInventoryService;

class CalculateAmazonFbaLmp extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'lmpafba:calculate';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'This Command Will Calculate LMP For Each SKU Using Amazon FBA API';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $delay = 0;

        $iterate = SkuEpidMaster::where('mktplace', 'amazon_fba')->select('sku')->distinct('sku')->get();

        foreach ($iterate as $d) {
            $epids = SkuEpidMaster::where('mktplace', 'amazon_fba')->where('sku', $d->sku)->get();

            if (!$epids->isEmpty()) {

                foreach ($epids as $e) {

                    FetchAndCreateAmzFbaLmpRow::dispatch($e->sku, $e->epid)->delay(now()->addSeconds($delay))->onQueue('amazon_fba');

                    $delay += 3;
                }
            } else {

                FetchAndCreateAmzFbaLmpRow::dispatch($d->sku)->delay(now()->addSeconds($delay))->onQueue('amazon_fba');

                $delay += 3;
            }
        }

        return 0;
    }
}
