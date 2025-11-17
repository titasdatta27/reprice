<?php

namespace App\Console\Commands;

use GuzzleHttp\Pool;
use GuzzleHttp\Client;
use App\Models\LmpData;
use App\Models\SkuEpidMaster;
use Illuminate\Console\Command;
use App\Services\EbayApiService;
use Illuminate\Support\Facades\DB;
use App\Jobs\FetchAndCreateEbayLmpRow;
use Illuminate\Support\Facades\Artisan;
use App\Services\CommonInventoryService;

class CalculateLMP extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'lmp:calculate';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'This Command Will Calculate LMP For Each SKU Using eBay API';

    /**
     * Execute the console command.
     */

    public function handle()
    {
        $delay = 0;

        $iterate = app(CommonInventoryService::class)->getAllSkus();

        LmpData::truncate();

        foreach ($iterate as $d) {
            $epids = SkuEpidMaster::where('mktplace', 'ebay')->where('sku', $d->sku)->get();

            if (!$epids->isEmpty()) {

                foreach ($epids as $e) {

                    FetchAndCreateEbayLmpRow::dispatch($e->sku, $e->epid)->delay(now()->addSeconds($delay))->onQueue('ebay');

                    $delay += 2;
                }
            } else {

                FetchAndCreateEbayLmpRow::dispatch($d->sku, null)->delay(now()->addSeconds($delay))->onQueue('ebay');

                // LmpData::create([
                //     'sku' => $d->sku,
                //     'parent' => $d->parent,
                //     'epid' => 'No EPID',
                //     'price' => 'No EPID',
                //     'our_price' => 0,
                // ]);
            }
        }

        return 0;
    }
}
