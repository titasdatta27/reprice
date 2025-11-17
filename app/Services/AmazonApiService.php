<?php

namespace App\Services;

use GuzzleHttp\Client;
use GuzzleHttp\Psr7\Request;
use Aws\Signature\SignatureV4;
use Aws\Credentials\Credentials;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Cache;

class AmazonApiService
{
    protected $clientId;
    protected $clientSecret;
    protected $refreshToken;
    protected $region;
    protected $marketplaceId;

    protected $awsAccessKey;
    protected $awsSecretKey;

    public function __construct()
    {
        $this->clientId      = env('SPAPI_CLIENT_ID');
        $this->clientSecret  = env('SPAPI_CLIENT_SECRET');
        $this->refreshToken  = env('SPAPI_REFRESH_TOKEN');
        $this->region        = env('SPAPI_REGION', 'us-east-1');
        $this->marketplaceId = env('SPAPI_MARKETPLACE_ID');
    }

    public function updatePriceBySku($sellerId, $sku, $price, $currency = 'USD')
    {
        $accessToken = $this->generateBearerToken();
        $encodedSku = rawurlencode($sku);

        // STEP 1: Get product type using catalog API
        // $asin = 'B0DKVGSDQJ'; // manually fetched from earlier step
        $productType = "SPEAKERS"; // based on catalog or seller central

        $uri = "/listings/2021-08-01/items/{$sellerId}/{$encodedSku}?marketplaceIds={$this->marketplaceId}";
        $endpoint = "https://sellingpartnerapi-na.amazon.com";
        $url = $endpoint . $uri;

        $payload = [
            "productType" => "SPEAKERS", // Replace with actual product type from catalog
            "patches" => [
                [
                    "op" => "replace",
                    "path" => "/attributes/purchasable_offer",
                    "value" => [
                        [
                            "marketplace_id" => "ATVPDKIKX0DER",
                            "currency" => "USD",
                            "our_price" => [
                                [
                                    "schedule" => [
                                        [
                                            "value_with_tax" => (float) $price
                                        ]
                                    ]
                                ]
                            ]
                        ]
                    ]
                ]
            ]
        ];


        $credentials = new Credentials($this->awsAccessKey, $this->awsSecretKey);
        $signature = new SignatureV4('execute-api', $this->region);
        $timestamp = gmdate('Ymd\THis\Z');

        $headers = [
            'host' => parse_url($endpoint, PHP_URL_HOST),
            'content-type' => 'application/json',
            'x-amz-access-token' => $accessToken,
            'x-amz-date' => $timestamp,
            'accept' => 'application/json',
        ];

        $request = new Request('PATCH', $url, $headers, json_encode($payload));
        $signedRequest = $signature->signRequest($request, $credentials);

        $client = new Client();
        $response = $client->send($signedRequest);

        return json_decode($response->getBody(), true);
    }

    /**
     * Generate & cache bearer token for Amazon SP-API
     */
    public function generateBearerToken()
    {
        $response = Http::asForm()->post('https://api.amazon.com/auth/o2/token', [
            'grant_type'    => 'refresh_token',
            'refresh_token' => $this->refreshToken,
            'client_id'     => $this->clientId,
            'client_secret' => $this->clientSecret,
        ]);

        if ($response->failed()) {
            throw new \Exception("Failed to get Amazon token: " . $response->body());
        }

        $data        = $response->json();
        $accessToken = $data['access_token'];
        $expiresIn   = $data['expires_in'] ?? 3600;

        // Cache::put('amazon_bearer', $accessToken, now()->addSeconds($expiresIn - 60));

        return $accessToken;
    }

    /**
     * Update price for a SKU
     * Equivalent to ReviseFixedPriceItem in eBay
     */

    /**
     * Fetch competitor pricing for ASINs
     * Equivalent to doRepricing()
     */
    function getAmazonProductAndOffers($asin)
    {
        $marketplaceId = env('SPAPI_MARKETPLACE_ID'); // e.g. ATVPDKIKX0DER
        $accessToken   = $this->generateBearerToken(); // your function to get SP-API access token

        // Pricing/Offers Info (all sellers)
        $offersUrl = "https://sellingpartnerapi-na.amazon.com/products/pricing/v0/items/{$asin}/offers"
            . "?MarketplaceId={$marketplaceId}&ItemCondition=New";


        sleep(1);


        $offersRes = Http::withHeaders([
            'Authorization' => "Bearer {$accessToken}",
            'x-amz-access-token' => $accessToken,
        ])->get($offersUrl)->json();


        $payload = $offersRes['payload'] ?? null;


        if (!$payload || empty($payload['Offers'])) {
            return [
                'asin'     => $asin,
                'price'    => null,
                'shipping' => null,
                'seller'   => null,
                'image'    => null,
            ];
        }

        $firstOffer = $payload['Offers'][0]; // take first seller (often BuyBox winner)

        return [
            'asin'     => $asin,
            'price'    => $firstOffer['ListingPrice']['Amount'] ?? null,
            'shipping' => $firstOffer['Shipping']['Amount'] ?? null,
            'seller'   => $firstOffer['SellerId'] ?? null,
            // For image, Pricing API doesn’t return it → keeping null placeholder
            'image'    => null,
        ];
    }

    public function getProductDetails($asin)
    {

        $marketplaceId = env('SPAPI_MARKETPLACE_ID'); // e.g. ATVPDKIKX0DER
        $accessToken   = $this->generateBearerToken(); // your SP-API access token generator

        // Catalog Items API URL
        $catalogUrl = "https://sellingpartnerapi-na.amazon.com/catalog/2020-12-01/items/{$asin}?marketplaceIds={$marketplaceId}&includedData=summaries,attributes,images,variations,salesRanks";

        // Optional: small delay to avoid throttling
        sleep(1);

        $response = Http::withHeaders([
            'Authorization'     => "Bearer {$accessToken}",
            'x-amz-access-token' => $accessToken,
            'Content-Type'       => 'application/json',
        ])->get($catalogUrl);

        $res = $response->json();

        $payload = $res ?? null; // Catalog API returns 'items' array

        $title = $payload['summaries'][0]['title'] ?? null;
        $brand = $payload['attributes']['brand'] ?? null;
        $attributes = $payload['attributes'] ?? [];
        $salesRank = $payload['salesRanks'][0]['rank'] ?? null;

        return [
            'asin'        => $asin,
            'title'       => $title,
            'brand'       => $brand,
            'images'      => $payload["images"][0]["images"] ?? [],
            'attributes'  => $attributes,
            'sales_rank'  => $salesRank,
        ];
    }

    /**
     * Get API rate limits (tokens/usage)
     */
    public function getRateLimitForAPI(string $apiName, string $operation)
    {
        $bearerToken = $this->generateBearerToken();

        $url = "https://sellingpartnerapi-na.amazon.com/tokens/2021-03-01/restrictedDataToken";

        $response = Http::withHeaders([
            "Authorization" => "Bearer {$bearerToken}",
            "Content-Type"  => "application/json",
            "x-amz-access-token" => $bearerToken,
        ])->post($url, [
            "restrictedResources" => [
                [
                    "method" => $operation,
                    "path"   => "/{$apiName}",
                ]
            ]
        ]);

        return $response->json();
    }
}
