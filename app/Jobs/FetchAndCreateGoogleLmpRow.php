<?php

namespace App\Jobs;

use App\Models\LmpgData;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Http;
use App\Services\CommonInventoryService;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;

class FetchAndCreateGoogleLmpRow
// implements ShouldQueue
{
    use Queueable;

    
}
