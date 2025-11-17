<?php

namespace App\Services;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;

class WalmartApiService
{
    protected $clientId;
    protected $clientSecret;
    protected $endpoint;
    protected $marketplace;

    public function __construct()
    {
        $this->clientId     = env('WALMART_CLIENT_ID');
        $this->clientSecret = env('WALMART_CLIENT_SECRET');
        $this->endpoint     = env('WALMART_API_ENDPOINT', 'https://marketplace.walmartapis.com');
        $this->marketplace  = env('WALMART_MARKETPLACE_ID', 'WMTMP'); // default Marketplace
    }

    /**
     * Generate Walmart Bearer Token with caching
     */
    public function generateBearerToken()
    {
        if (Cache::has('walmart_bearer')) {
            return Cache::get('walmart_bearer');
        }

        $response = Http::withBasicAuth($this->clientId, $this->clientSecret)
            ->asForm()
            ->withHeaders([
                'WM_SVC.NAME' => 'Walmart',
                'WM_MARKET' => 'us',
                'WM_QOS.CORRELATION_ID' => 'b3261d2d-028a-4ef7-8602-633c23200af6',
            ])
            ->post("{$this->endpoint}/v3/token", [
                'grant_type' => 'client_credentials',
            ]);

        if ($response->failed()) {
            throw new \Exception('Failed to get Walmart token: ' . $response->body());
        }

        $data = $response->json();
        $accessToken = $data['access_token'];
        $expiresIn = $data['expires_in'] ?? 3600;

        Cache::put('walmart_bearer', $accessToken, now()->addSeconds($expiresIn - 60));

        return $accessToken;
    }


    /**
     * Revise / Update Item Price
     * Walmart requires feeds API
     */
    public function updatePrice($sku, $newPrice, $currency = 'USD')
    {
        $bearer = $this->generateBearerToken();

        $feed = [
            'PriceHeader' => [
                'version' => '1.7',
            ],
            'Price' => [[
                'itemIdentifier' => [
                    'sku' => $sku,
                ],
                'pricingList' => [[
                    'currentPrice' => [
                        'value'    => (string) $newPrice,
                        'currency' => $currency,
                    ],
                    'pricingType' => 'BASE',
                ]]
            ]]
        ];

        $response = Http::withToken($bearer)
            ->withHeaders([
                'WM_QOS.CORRELATION_ID' => uniqid(),
                'WM_MARKETPLACE_ID'     => $this->marketplace,
                'Content-Type'          => 'application/json',
                'Accept'                => 'application/json',
            ])
            ->post("{$this->endpoint}/v3/feeds?feedType=price", $feed);

        return $response->json();
    }

    /**
     * Search Items on Walmart Marketplace
     */
    public function searchItems($query, $limit = 10, $offset = 0)
    {
        $bearer = $this->generateBearerToken();

        $response = Http::withToken($bearer)
            ->withHeaders([
                'WM_QOS.CORRELATION_ID' => uniqid(),
                'WM_MARKETPLACE_ID'     => $this->marketplace,
                'Accept'                => 'application/json',
            ])
            ->get("{$this->endpoint}/v3/items", [
                'search' => $query,
                'limit'  => $limit,
                'offset' => $offset,
            ]);

        return $response->json();
    }

    /**
     * Get Rate Limit (from response headers)
     */
    public function getRateLimit()
    {
        $bearer = $this->generateBearerToken();

        $response = Http::withToken($bearer)
            ->withHeaders([
                'WM_QOS.CORRELATION_ID' => uniqid(),
                'WM_MARKETPLACE_ID'     => $this->marketplace,
                'Accept'                => 'application/json',
            ])
            ->get("{$this->endpoint}/v3/items?limit=1");

        return [
            'X-RateLimit-Limit'     => $response->header('X-RateLimit-Limit'),
            'X-RateLimit-Remaining' => $response->header('X-RateLimit-Remaining'),
            'X-RateLimit-Reset'     => $response->header('X-RateLimit-Reset'),
        ];
    }
}
