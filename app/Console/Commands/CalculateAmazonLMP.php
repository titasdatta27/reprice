<?php

namespace App\Console\Commands;

use App\Models\AmazonLmpData;
use App\Models\SkuEpidMaster;
use Illuminate\Console\Command;
use App\Services\AmazonApiService;
use Illuminate\Support\Facades\DB;
use App\Jobs\FetchAndCreateAmzLmpRow;
use App\Services\CommonInventoryService;
use Illuminate\Support\Facades\Artisan;

class CalculateAmazonLMP extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'lmpa:calculate';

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
        $delay = 0;

        $iterate = app(CommonInventoryService::class)->getAllSkus();


        foreach ($iterate as $d) {
            $epids = SkuEpidMaster::where('mktplace', 'amazon')->where('sku', $d->sku)->get();

            if (!$epids->isEmpty()) {

                foreach ($epids as $e) {

                    FetchAndCreateAmzLmpRow::dispatch($e->sku, $e->epid)->delay(now()->addSeconds($delay))->onQueue('amazon');

                    $delay += 3;
                }
            } else {

                FetchAndCreateAmzLmpRow::dispatch($d->sku)->delay(now()->addSeconds($delay))->onQueue('amazon');

                $delay += 3;
            }
        }

        return 0;
    }
}
