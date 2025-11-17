<?php

namespace App\Services;

use App\Models\LmpData;
use App\Models\SkuEpidMaster;
use SimpleXMLElement;
use Illuminate\Support\Str;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\File;

class EbayApiService
{
    protected $appId;
    protected $certId;
    protected $devId;
    protected $endpoint;
    protected $siteId;
    protected $compatLevel;
    protected $marketplaceId;

    public function __construct()
    {
        $this->appId       = env('EBAY_APP_ID');
        $this->certId      = env('EBAY_CERT_ID');
        $this->devId       = env('EBAY_DEV_ID');
        $this->endpoint    = env('EBAY_TRADING_API_ENDPOINT', 'https://api.ebay.com/ws/api.dll');
        $this->siteId      = env('EBAY_SITE_ID', 0); // US = 0
        $this->compatLevel = env('EBAY_COMPAT_LEVEL', '1189');
        $this->marketplaceId = env('EBAY_MARKETPLACE_ID', 'EBAY_US');
    }

    /**
     * Generate or return cached bearer token for eBay APIs.
     *
     * @return string
     * @throws \Exception
     */
    public function generateBearerToken()
    {
        // 1. If cached token exists, return it immediately
        if (Cache::has('ebay_bearer')) {
            // echo "\nBearer Token in Cache";
            return Cache::get('ebay_bearer');
        }

        // 2. Otherwise, request new token from eBay
        $clientId     = $this->appId;
        $clientSecret = $this->certId;
        $refreshToken = env('EBAY_REFRESH_TOKEN');

        $response = Http::asForm()
            ->withBasicAuth($clientId, $clientSecret)
            ->post('https://api.ebay.com/identity/v1/oauth2/token', [
                'grant_type'    => 'refresh_token',
                'refresh_token' => $refreshToken,
                // include the marketing & inventory & buy scopes you need
                'scope' => implode(' ', [
                    'https://api.ebay.com/oauth/api_scope',
                    'https://api.ebay.com/oauth/api_scope/sell.inventory',
                    'https://api.ebay.com/oauth/api_scope/sell.analytics.readonly',
                    'https://api.ebay.com/oauth/api_scope/sell.marketing.readonly',
                    'https://api.ebay.com/oauth/api_scope/sell.marketing',
                ]),
            ]);

        if ($response->failed()) {
            throw new \Exception('Failed to get eBay token: ' . $response->body());
        }

        $data = $response->json();
        if (!isset($data['access_token'])) {
            throw new \Exception('No access_token in eBay token response: ' . json_encode($data));
        }

        $accessToken = $data['access_token'];
        $expiresIn   = $data['expires_in'] ?? 3600; // seconds, default 1h

        // 3. Store token in cache for slightly less than expiry time
        Cache::put('ebay_bearer', $accessToken, now()->addSeconds($expiresIn - 60));

        return $accessToken;
    }

    public function getTrafficReport($sku)
    {

        $accessToken = $this->generateBearerToken();

        $listingId = LmpData::where('sku', $sku)->value('item_id');

        if (!$listingId) {
            return ['error' => 'No listing found for SKU: ' . $sku];
        }

        $url = 'https://api.ebay.com/sell/analytics/v1/traffic_report';

        $response = Http::withHeaders([
            'Authorization' => 'Bearer ' . $accessToken,
            'Accept'        => 'application/json',
            'Content-Type'  => 'application/json'
        ])->get($url, [
            'dimension' => 'LISTING',
            'metric' => 'LISTING_IMPRESSION_SEARCH_RESULTS_PAGE,LISTING_IMPRESSION_STORE,SALES_CONVERSION_RATE',
            // 'filter'    => "listing_ids:{v1|$listingId}",
        ]);

        // Step 4: Handle response
        if ($response->failed()) {
            return [
                'error' => true,
                'status' => $response->status(),
                'message' => $response->body()
            ];
        }

        // Step 5: Return JSON data
        $data = $response->json();
    }


    /**
     * Helper to call eBay Marketing API GET endpoints with bearer token and marketplace header.
     */
    protected function marketingGet(string $uri, array $query = [])
    {
        $token = $this->generateBearerToken();

        $request = Http::withToken($token)
            ->withHeaders([
                'Accept' => 'application/json',
                // include marketplace header for some endpoints
                'X-EBAY-C-MARKETPLACE-ID' => $this->marketplaceId,
            ])
            ->get($uri, $query);

        if ($request->failed()) {
            // return null or throw depending on your preference
            throw new \Exception("eBay Marketing GET failed: {$uri} -> " . $request->body());
        }

        return $request->json();
    }

    /**
     * Get all campaigns (Promoted Listings). We'll return the campaigns array.
     */
    public function getAllCampaigns()
    {
        // URL
        $url = 'https://api.ebay.com/sell/marketing/v1/ad_campaign';

        // The Marketing API might paginate — this implementation fetches the first page
        // and checks for 'next' link. If you expect many campaigns, extend to follow pagination.
        $response = $this->marketingGet($url);

        // campaigns under 'campaigns' key or the response itself might be array
        if (isset($response['campaigns'])) {
            return $response['campaigns'];
        }

        // fallback: if response is array of campaigns
        if (is_array($response)) {
            return $response;
        }

        return [];
    }

    /**
     * Get campaign details by id
     */
    public function getCampaignDetails(string $campaignId)
    {
        $url = "https://api.ebay.com/sell/marketing/v1/ad_campaign/{$campaignId}";
        return $this->marketingGet($url);
    }

    /**
     * Get ads under a campaign
     */
    public function getAdsForCampaign(string $campaignId)
    {
        $url = "https://api.ebay.com/sell/marketing/v1/ad_campaign/{$campaignId}/ad";
        $response = $this->marketingGet($url);

        // expected key 'ads' (or similar) — adapt if different
        if (isset($response['ads'])) {
            return $response['ads'];
        }

        // if it's top-level array
        if (is_array($response)) {
            return $response;
        }

        return [];
    }

    /**
     * Get public item details by listingId (itemId) using Buy Browse API.
     * Returns item or null on not found.
     */
    public function getItemDetailsByItemId(string $itemId)
    {
        $token = $this->generateBearerToken();

        // Buy Browse endpoint
        $url = "https://api.ebay.com/buy/browse/v1/item/{$itemId}";

        $response = Http::withToken($token)
            ->withHeaders([
                'Accept' => 'application/json',
                'X-EBAY-C-MARKETPLACE-ID' => $this->marketplaceId,
            ])
            ->get($url);

        if ($response->failed()) {
            // Some item IDs may not be retrievable via Browse API (private/variation issues).
            // Return null when not found or 404.
            if ($response->status() === 404) {
                return null;
            }
            // For other errors, we'll throw so you can detect issues.
            throw new \Exception("Buy Browse API failed for item {$itemId}: " . $response->body());
        }

        return $response->json();
    }

    /**
     * Check if campaign is Promoted Listings on-site (General or Priority).
     * Keep only COST_PER_SALE or COST_PER_CLICK with channels ON_SITE.
     */
    protected function isPromotedListingsOnSite(array $campaign): bool
    {
        if (!isset($campaign['fundingStrategy']['fundingModel'])) {
            return false;
        }
        $model = $campaign['fundingStrategy']['fundingModel'];

        if ($model === 'COST_PER_SALE') {
            return true;
        }

        if ($model === 'COST_PER_CLICK') {
            // If channels present and includes OFF_SITE => exclude
            if (isset($campaign['channels']) && is_array($campaign['channels'])) {
                return in_array('ON_SITE', $campaign['channels'], true);
            }
            // If no channels provided, assume ON_SITE (but safe fallback: require ON_SITE)
            return false;
        }

        return false;
    }

    /**
     * Final function: fetch campaigns -> campaign details -> ads -> item details,
     * then upsert into single DB table 'ebay_campaign_ads_listings'.
     *
     * Returns array with counts about inserted/updated rows.
     */
    public function syncPromotedCampaignsToDb(): array
    {
        $inserted = 0;
        $updated  = 0;
        $errors   = [];

        // 1. Get campaigns
        try {
            echo "\nGETTING CAMPAIGNS";
            $campaigns = $this->getAllCampaigns();
            echo "\nGOT CAMPAIGNS";
        } catch (\Exception $e) {
            throw new \Exception('Failed to fetch campaigns: ' . $e->getMessage());
        }

        foreach ($campaigns as $campaign) {
            // filter only Promoted Listings General + Priority ON_SITE
            if (!$this->isPromotedListingsOnSite($campaign)) {
                continue;
            }

            // ensure campaignId exists
            $campaignId = data_get($campaign, 'campaignId') ?? data_get($campaign, 'id') ?? null;
            if (!$campaignId) {
                // skip malformed campaign record
                continue;
            }

            // optionally fetch campaign full details (not always necessary)
            echo "\nFetching For Campaign: " . $campaignId;
            try {
                $campaignDetails = $this->getCampaignDetails($campaignId);
            } catch (\Exception $e) {
                // fallback to the provided campaign object if detail call fails
                $campaignDetails = $campaign;
            }

            // get ads for campaign
            try {
                echo "\nGetting Ads";
                $ads = $this->getAdsForCampaign($campaignId);
                File::append(storage_path('ads.txt'), "\n");
                File::append(storage_path('ads.txt'), json_encode($ads));
            } catch (\Exception $e) {
                $ads = [];
                $errors[] = "Failed to fetch ads for campaign {$campaignId}: " . $e->getMessage();
            }


            if (empty($ads)) {
                // Upsert a row for campaign with no ad (ad_id null)
                $payload = [
                    'campaign_id' => (string)$campaignId,
                    'campaign_name' => data_get($campaignDetails, 'campaignName'),
                    'funding_model' => data_get($campaignDetails, 'fundingStrategy.fundingModel'),
                    'channels' => json_encode(data_get($campaignDetails, 'channels', [])),
                    'campaign_status' => data_get($campaignDetails, 'campaignStatus'),
                    'marketplace_id' => data_get($campaignDetails, 'marketplaceId'),
                    'ad_id' => null,
                    'listing_id' => null,
                    'inventory_reference_id' => null,
                    'ad_status' => null,
                    'ad_budget' => null,
                    'item_title' => null,
                    'item_price' => null,
                    'item_currency' => null,
                    'item_quantity' => null,
                    'raw_campaign' => json_encode($campaignDetails),
                    'raw_ad' => null,
                    'raw_item' => null,
                    'updated_at' => Carbon::now()->toDateTimeString(),
                    'created_at' => Carbon::now()->toDateTimeString(),
                ];

                // Use upsert with unique key campaign_id + ad_id — here ad_id is null so unique uses campaign+null
                DB::table('ebay_campaign_ads_listings')->updateOrInsert(
                    ['campaign_id' => $payload['campaign_id'], 'ad_id' => null],
                    $payload
                );

                $inserted++;
                continue;
            }

            // iterate ads
            foreach ($ads as $ad) {
                try {
                    $adId = data_get($ad, 'adId') ?? Str::random(12);
                    $listingId = data_get($ad, 'listingId') ?? data_get($ad, 'itemId') ?? null;
                    $inventoryReferenceId = data_get($ad, 'inventoryReferenceId') ?? null;

                    // fetch item details if listingId exists
                    $item = null;
                    if ($listingId) {
                        try {
                            $item = $this->doRepricing($listingId);
                            File::append(storage_path('ads.txt'), "\n");
                            File::append(storage_path('ads.txt'), json_encode($item));
                        } catch (\Exception $e) {
                            // don't fail entire sync on single item
                            $errors[] = "Failed to fetch item {$listingId}: " . $e->getMessage();
                            $item = null;
                        }
                    }

                    // map item price/details if available
                    $itemTitle = data_get($item, 'title') ?? data_get($item, 'title', null);
                    $priceValue = null;
                    $priceCurrency = null;
                    if (isset($item['price']['value'])) {
                        $priceValue = $item['price']['value'];
                        $priceCurrency = $item['price']['currency'] ?? null;
                    } elseif (isset($item['price']['convertedFrom']['value'])) {
                        $priceValue = $item['price']['convertedFrom']['value'];
                        $priceCurrency = $item['price']['convertedFrom']['currency'] ?? null;
                    }

                    // item quantity not always available in Browse API; set null if not present.
                    $itemQuantity = data_get($item, 'quantity', null);

                    $payload = [
                        'campaign_id' => (string)$campaignId,
                        'campaign_name' => data_get($campaignDetails, 'campaignName'),
                        'funding_model' => data_get($campaignDetails, 'fundingStrategy.fundingModel'),
                        'channels' => json_encode(data_get($campaignDetails, 'channels', [])),
                        'campaign_status' => data_get($campaignDetails, 'campaignStatus'),
                        'marketplace_id' => data_get($campaignDetails, 'marketplaceId'),
                        'ad_id' => (string)$adId,
                        'listing_id' => $listingId ? (string)$listingId : null,
                        'inventory_reference_id' => $inventoryReferenceId,
                        'ad_status' => data_get($ad, 'status'),
                        'ad_budget' => json_encode(data_get($ad, 'budget', null)),
                        'item_title' => $itemTitle,
                        'item_price' => $priceValue,
                        'item_currency' => $priceCurrency,
                        'item_quantity' => $itemQuantity,
                        'raw_campaign' => json_encode($campaignDetails),
                        'raw_ad' => json_encode($ad),
                        'raw_item' => $item ? json_encode($item) : null,
                        'updated_at' => Carbon::now()->toDateTimeString(),
                        'created_at' => Carbon::now()->toDateTimeString(),
                    ];

                    // Upsert row using unique key campaign_id+ad_id
                    $affected = DB::table('ebay_campaign_ads_listings')->updateOrInsert(
                        ['campaign_id' => $payload['campaign_id'], 'ad_id' => $payload['ad_id']],
                        $payload
                    );

                    // update counters (we can't directly know inserted vs updated from updateOrInsert)
                    // increment inserted for now
                    $inserted++;
                } catch (\Exception $ex) {
                    $errors[] = "Error processing campaign {$campaignId}, ad: " . ($adId ?? 'unknown') . " -> " . $ex->getMessage();
                }
            } // end ads loop
        } // end campaigns loop

        return [
            'inserted_or_updated_rows' => $inserted,
            'errors' => $errors,
        ];
    }


    public function reviseFixedPriceItem($itemId, $price, $quantity = null, $sku = null, $variationSpecifics = null, $variationSpecificsSet = null)
    {

        // Build XML body
        $xml = new SimpleXMLElement('<?xml version="1.0" encoding="utf-8"?><ReviseFixedPriceItemRequest xmlns="urn:ebay:apis:eBLBaseComponents"/>');
        $credentials = $xml->addChild('RequesterCredentials');

        $authToken = $this->generateBearerToken();

        $credentials->addChild('eBayAuthToken', $authToken ?? '');


        $item = $xml->addChild('Item');
        $item->addChild('ItemID', $itemId);

        // Update price
        $item->addChild('StartPrice', $price);

        // Optionally update quantity
        if ($quantity !== null) {
            $item->addChild('Quantity', $quantity);
        }

        // If variation exists, use variation structure
        if ($variationSpecifics && $variationSpecificsSet) {
            $variations = $item->addChild('Variations');
            $variation = $variations->addChild('Variation');

            if ($sku) {
                $variation->addChild('SKU', $sku);
            }

            $variation->addChild('StartPrice', $price);
            if ($quantity !== null) {
                $variation->addChild('Quantity', $quantity);
            }

            // VariationSpecifics
            $vs = $variation->addChild('VariationSpecifics');
            foreach ($variationSpecifics as $name => $value) {
                $nvl = $vs->addChild('NameValueList');
                $nvl->addChild('Name', $name);
                $nvl->addChild('Value', $value);
            }

            // VariationSpecificsSet
            $vss = $item->addChild('VariationSpecificsSet');
            foreach ($variationSpecificsSet as $name => $values) {
                $nvl = $vss->addChild('NameValueList');
                $nvl->addChild('Name', $name);
                foreach ($values as $val) {
                    $nvl->addChild('Value', $val);
                }
            }
        }

        $xmlBody = $xml->asXML();

        // Prepare headers
        $headers = [
            'X-EBAY-API-COMPATIBILITY-LEVEL' => $this->compatLevel,
            'X-EBAY-API-DEV-NAME'            => $this->devId,
            'X-EBAY-API-APP-NAME'            => $this->appId,
            'X-EBAY-API-CERT-NAME'           => $this->certId,
            'X-EBAY-API-CALL-NAME'           => 'ReviseFixedPriceItem',
            'X-EBAY-API-SITEID'              => $this->siteId,
            'Content-Type'                   => 'text/xml',
        ];



        // Send API request
        $response = Http::withHeaders($headers)
            ->withBody($xmlBody, 'text/xml')
            ->post($this->endpoint);

        $body = $response->body();

        // Parse XML response
        libxml_use_internal_errors(true);
        $xmlResp = simplexml_load_string($body);
        if ($xmlResp === false) {
            return [
                'success' => false,
                'message' => 'Invalid XML response',
                'raw' => $body,
            ];
        }

        $responseArray = json_decode(json_encode($xmlResp), true);

        $ack = $responseArray['Ack'] ?? 'Failure';

        if ($ack === 'Success' || $ack === 'Warning') {
            return [
                'success' => true,
                'message' => 'Item updated successfully.',
                'data' => $responseArray,
            ];
        } else {
            return [
                'success' => false,
                'errors' => $responseArray['Errors'] ?? 'Unknown error',
                'data' => $responseArray,
            ];
        }
    }

    public function doRepricing($query)
    {
        $bearerToken = $this->generateBearerToken();

        // Initial URL
        $url = 'https://api.ebay.com/buy/browse/v1/item_summary/search?q=' . urlencode($query);

        $constructedData = [];
        $i = 0;

        sleep(2);

        // First request to check total count
        $firstResponse = Http::withHeaders([
            'Authorization' => "Bearer {$bearerToken}"
        ])->get($url);

        $firstData = $firstResponse->json() ?? [];

        // Check if "total" exists and exceeds limit
        if (!empty($firstData['total']) && $firstData['total'] > 2000) {
            return [
                'error'   => true,
                'message' => 'Data too large (' . $firstData['total'] . ' items found)'
            ];
        }

        // Process first page
        $responseJSON = $firstData;

        do {
            foreach ($responseJSON['itemSummaries'] ?? [] as $data) {
                $constructedData[$i]['title']         = data_get($data, 'title', '');
                $constructedData[$i]['item_id']       = data_get($data, 'itemId', '');
                $constructedData[$i]['link']          = data_get($data, 'itemWebUrl', '');
                $constructedData[$i]['condition']     = data_get($data, 'condition', '');
                $constructedData[$i]['shipping_type'] = data_get($data, 'shippingOptions.0.shippingCostType', '');
                $constructedData[$i]['shipping_cost'] = data_get($data, 'shippingOptions.0.shippingCost.value', 0);
                $constructedData[$i]['shipping_from'] = data_get($data, 'shippingOptions.0.itemLocation.country', '');
                $constructedData[$i]['buying_options'] = data_get($data, 'buyingOptions.0', '');
                $constructedData[$i]['image']         = data_get($data, 'image.imageUrl', '');

                // Price = price.value + shippingCost.value
                $price        = data_get($data, 'price.value', 0);
                $shippingCost = data_get($data, 'shippingOptions.0.shippingCost.value', 0);
                $constructedData[$i]['price'] = (float) ($price + $shippingCost);

                $constructedData[$i]['seller']        = data_get($data, 'seller.username', '');
                $constructedData[$i]['seller_rating'] = data_get($data, 'seller.feedbackPercentage', '');
                $constructedData[$i]['seller_score']  = data_get($data, 'seller.feedbackScore', '');

                $originDate  = data_get($data, 'itemOriginDate');
                $listingDate = data_get($data, 'itemCreationDate');

                $constructedData[$i]['origin_date']  = $originDate ? date('d-m-Y h:i:s A', strtotime($originDate)) : '';
                $constructedData[$i]['listing_date'] = $listingDate ? date('d-m-Y h:i:s A', strtotime($listingDate)) : '';

                $constructedData[$i]['listing_type'] = !empty(data_get($data, 'buyingOptions'))
                    ? implode('-', data_get($data, 'buyingOptions', []))
                    : '';

                $i++;
            }

            // Get next page URL
            $url = data_get($responseJSON, 'next');

            // Fetch next page if exists
            if (!empty($url)) {
                $response = Http::withHeaders([
                    'Authorization' => "Bearer {$bearerToken}"
                ])->get($url);

                $responseJSON = $response->json() ?? [];
            }
        } while (!empty($url));

        return $constructedData;
    }


    public function getRateLimitForAPI(String $name, String $context)
    {
        $bearerToken = $this->generateBearerToken();

        $response = Http::withHeaders([
            'Authorization' => "Bearer {$bearerToken}"
        ])
            ->get('https://api.ebay.com/developer/analytics/v1_beta/rate_limit', [
                'api_name' => $name,
                'api_context' => $context,
            ]);

        return $response->json();
    }

    public function getAllRateLimits()
    {
        $bearerToken = $this->generateBearerToken();

        $url = 'https://api.ebay.com/developer/analytics/v1_beta/rate_limit';

        $response = Http::withHeaders([
            'Authorization' => "Bearer {$bearerToken}",
            'Accept'        => 'application/json',
            'Content-Type'  => 'application/json',
        ])->get($url);

        if ($response->failed()) {
            return [
                'error' => true,
                'status' => $response->status(),
                'body' => $response->body()
            ];
        }

        return $response->json();
    }
}
