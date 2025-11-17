<?php

namespace App\Http\Controllers\General;

use App\Http\Controllers\Controller;
use App\Services\EbayApiService;
use App\Services\MiscService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;

class ApiStatsController extends Controller
{
    public function getMissingEpids(Request $request)
    {
        $store = $request['store'] ?? abort(404);

        $rawData = app(MiscService::class)->getSkusWithNoEpidCount($store);

        $rawData2  = $rawData[$store]['missing_sample'] ?? [];

        $data = collect($rawData2)->map(function ($sku) {
            return ['sku' => $sku];
        });

        $missingSkus = app(MiscService::class)->getSkusWithNoEpidCount();

        return view("repricer.missing", compact("data", "missingSkus"));
    }
    public function getStats(Request $request)
    {
        $validated = $request->validate([
            'api_name' => 'required|in:browse',
            'api_context' => 'required|in:buy',
        ]);

        if (Cache::has('ebay_rate_limit_api_data')) {

            $data = Cache::get('ebay_rate_limit_api_data');
        } else {
            $response = app(EbayApiService::class)->getRateLimitForAPI($validated['api_name'], $validated['api_context']);
            $data = Cache::remember('ebay_rate_limit_api_data', 600, function () use ($response) {
                return $response;
            });
        }

        return response()->json(['data' => $data]);
    }
}
