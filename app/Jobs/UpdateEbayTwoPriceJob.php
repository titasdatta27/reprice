<?php

namespace App\Jobs;

use App\Services\EbayTwoApiService;
use Illuminate\Queue\SerializesModels;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;

class UpdateEbayTwoPriceJob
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

    public function handle(EbayTwoApiService $ebayApiService)
    {
        try {


            $response = $ebayApiService->reviseFixedPriceItem(
                $this->itemId,
                $this->price,
            );

            return $response;
        } catch (\Throwable $e) {

            // Optional: rethrow to retry
            throw $e;
        }
    }
}
