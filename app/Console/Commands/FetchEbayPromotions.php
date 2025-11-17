<?php

namespace App\Console\Commands;

use App\Services\EbayApiService;
use Illuminate\Console\Command;

class FetchEbayPromotions extends Command
{

    protected $signature = 'promotions:ebay';

    public function handle()
    {
        $service = app(EbayApiService::class);

        $data = $service->getAllCampaigns();

        return $data;
    }
}
