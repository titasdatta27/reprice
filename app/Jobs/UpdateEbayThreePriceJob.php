<?php

namespace App\Jobs;

use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use App\Services\EbayApiService;
use App\Services\EbayThreeApiService;
use Illuminate\Support\Facades\Log;
use Illuminate\Queue\SerializesModels;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Foundation\Bus\Dispatchable;

class UpdateEbayThreePriceJob
// implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    protected $itemId;
    protected $price;

    /**
     * Create a new job instance.
     */
    public function __construct($itemId, $price)
    {
        $this->itemId = $itemId;
        $this->price = $price;
    }

    public function handle(EbayThreeApiService $ebayApiService)
    {
        try {


            $response = $ebayApiService->reviseFixedPriceItem(
                $this->itemId,
                $this->price,
            );

            dd($this->itemId,$this->price,$response);

        } catch (\Throwable $e) {

            // Optional: rethrow to retry
            throw $e;
        }
    }
}