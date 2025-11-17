<?php

namespace App\Http\Controllers;

use App\Jobs\FetchAndCreateAliExpressLmpRow;
use App\Jobs\FetchAndCreateBbLmpRow;
use App\Jobs\FetchAndCreateGoogleLmpRow;
use App\Jobs\FetchAndCreateReverbLmpRow;
use App\Jobs\FetchAndCreateShopifyLmpRow;
use App\Jobs\FetchAndCreateTemuLmpRow;
use App\Jobs\FetchAndCreateTiktokLmpRow;
use App\Models\GoogleShoppingProductId;
use App\Models\SkuEpidMaster;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Cache;

class GoogleShoppingProductController extends Controller
{
    public function addToCompare(Request $request)
    {
        $validated = $request->validate([
            'sku' => 'required',
            'pid' => 'required',
            'mkt' => 'nullable',
        ]);

        SkuEpidMaster::firstOrCreate([
            'mktplace' => $validated['mkt'] ?? "shopify",
            'sku'      => $validated['sku'],
            'epid'     => $validated['pid'],
        ]);


        if ($validated['mkt'] == 'temu') {
            $job = new FetchAndCreateTemuLmpRow($request["sku"], $request["pid"]);
            $job->handle();
        } else if ($validated['mkt'] == 'bestbuy') {
            $job = new FetchAndCreateBbLmpRow($request["sku"], $request["pid"]);
            $job->handle();
        } else if ($validated['mkt'] == 'aliexpress') {
            $job = new FetchAndCreateAliExpressLmpRow($request["sku"], $request["pid"]);
            $job->handle();
        } else if ($validated['mkt'] == 'Tiktok Shop') {
            $job = new FetchAndCreateTiktokLmpRow($request["sku"], $request["pid"]);
            $job->handle();
        } else if ($validated['mkt'] == "shopify") {
            $job = new FetchAndCreateShopifyLmpRow($request["sku"], $request["pid"]);
            $job->handle();
        } else if ($validated['mkt'] == "reverb") {
            $job = new FetchAndCreateReverbLmpRow($request["sku"], $request["pid"]);
            $job->handle();
        }

        return response()->json(['status' => 200]);
    }
    public function index()
    {
        return view("repricer.shopping.products");
    }

    public function hitSerpApi($url, $query = null)
    {
        $apiKey = "1ce23be0f3d775e0d631854b4856791aefa6e003415b28e33eb99b5a9c6a83c9";

        $payload = Http::get($url);

        $response = $payload->json();

        $allData = [];

        if (array_key_exists('shopping_results', $response)) {
            $allData = $response['shopping_results'];
        }

        return $allData;
    }

    public function listProducts(Request $request)
    {

        $apiKey = "1ce23be0f3d775e0d631854b4856791aefa6e003415b28e33eb99b5a9c6a83c9";
        $mktplace = $request["mktplace"];
        $query  = $request["query"];
        $sQuery = (!is_null($mktplace) && strtolower($mktplace) !== 'shopify')
            ? $mktplace . ' ' . $request['query']
            : $request['query'];

        $offset = 0; // start from 0

        $allData = [];

        for ($i = 0; $i < 5; $i++) {
            $url = "https://serpapi.com/search.json?device=desktop&engine=google_shopping&gl=us&google_domain=google.com&q={$sQuery}&start={$offset}&api_key={$apiKey}";

            $allData = array_merge($allData, $this->hitSerpApi($url));

            $offset += 10;
        }

        $data = $allData;

        $skus = Cache::remember('shopify_skus', 60 * 24, function () {
            return DB::connection('mysql2')->table('shopify_skus')->select('sku')->distinct()->get();
        });

        $total = count($data);

        return view("repricer.shopping.products", compact("mktplace", "data", "skus", "total", "query"));
    }
}
