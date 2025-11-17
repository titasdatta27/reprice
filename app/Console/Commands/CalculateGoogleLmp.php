<?php

namespace App\Console\Commands;

use App\Models\LmpgData;
use App\Models\SkuEpidMaster;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use App\Models\GoogleShoppingProductId;
use Illuminate\Support\Facades\Artisan;
use App\Jobs\FetchAndCreateGoogleLmpRow;
use App\Services\CommonInventoryService;

class CalculateGoogleLmp extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'lmpg:calculate';

    public function handle()
    {
        
    }
}
