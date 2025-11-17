<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Services\EbayApiService;

class SyncPromotedListingsEbay extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'pls:ebay';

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
        app(EbayApiService::class)->syncPromotedCampaignsToDb();
    }
}
