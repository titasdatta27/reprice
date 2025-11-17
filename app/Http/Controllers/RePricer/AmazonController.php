<?php

namespace App\Http\Controllers\Repricer;

use App\Models\LmpData;
use Illuminate\Support\Str;
use Illuminate\Http\Request;
use App\Models\AmazonLmpData;
use App\Models\SkuEpidMaster;
use App\Services\MiscService;
use App\Services\AmazonApiService;
use Illuminate\Support\Facades\DB;
use App\Http\Controllers\Controller;
use App\Jobs\FetchAndCreateAmzLmpRow;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Session;

class AmazonController extends Controller
{

    public function addToCompare(Request $request)
    {
        $validated = $request->validate([
            'sku' => 'required',
            'pid' => 'required',
        ]);

        SkuEpidMaster::firstOrCreate([
            'mktplace' => "amazon",
            'sku'      => $validated['sku'],
            'epid'     => $validated['pid'],
        ]);



        $job = new FetchAndCreateAmzLmpRow($request["sku"], $request["pid"]);
        $job->handle();


        return response()->json(['status' => 200]);
    }

    public function hitSerpApi($url, $query = null)
    {
        $apiKey = "1ce23be0f3d775e0d631854b4856791aefa6e003415b28e33eb99b5a9c6a83c9";

        $payload = Http::get($url);

        $response = $payload->json();

        $allData = [];

        if (array_key_exists('organic_results', $response)) {
            $allData = $response['organic_results'];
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
            $url = "https://serpapi.com/search.json?"
                . "api_key=1ce23be0f3d775e0d631854b4856791aefa6e003415b28e33eb99b5a9c6a83c9"
                . "&engine=amazon"
                . "&k=" . $request["query"]
                . "&language=amazon.com|en_US"
                . "&amazon_domain=amazon.com"
                . "&delivery_zip=43311"
                . "&shipping_location=US"
                . "&s=exact-aware-popularity-rank"
                . "&no_cache=true";

            $allData = array_merge($allData, $this->hitSerpApi($url));

            $offset += 10;
        }

        $data = $allData;

        $skus = Cache::remember('shopify_skus', 60 * 24, function () {
            return DB::connection('mysql2')->table('shopify_skus')->select('sku')->distinct()->get();
        });

        $total = count($data);

        return view("repricer.amazon.products", compact("mktplace", "data", "skus", "total", "query"));
    }


    public function searchPage()
    {
        return view("repricer.amazon.products");
    }


    public function deleteLMP(Request $request)
    {

        $epid = AmazonLmpData::where('id', $request["id"])->value("epid");

        SkuEpidMaster::where('epid', $epid)->delete();

        AmazonLmpData::where('id', $request["id"])->update([
            'epid' => null,
            'price' => null,
            'link' => null,
            'item_id' => null,
        ]);

        return response()->json(['status' => 200]);
    }

    public function listLMPs(Request $request)
    {
        $data = AmazonLmpData::where('sku', $request['sku'])->select('id', 'sku', 'epid', 'price', 'image', 'seller', 'item_id')->orderBy('price', "ASC")->get();

        return response()->json(['data' => $data]);
    }
    public function updPrice(Request $request)
    {
        $validated = $request->validate([
            "sku" => "required",
            "price" => "required|numeric",
        ]);

        $sID = env('AMAZON_SELLER_ID');

        $apiService = new AmazonApiService();
        $result = $apiService->updatePriceBySku($sID, $validated['sku'], $validated['price']);

        AmazonLmpData::where('sku', $validated['sku'])->update(['our_price' => $validated['price']]);

        DB::connection('mysql2')->table('amazon_datsheets')->where('sku', $validated['sku'])->update(['price' => $validated['price']]);

        Session::flash('success', 'Price Change Requested, Will Be Completed after 5 Minutes');

        return redirect()->back();
    }

    public function index(Request $request)
    {

        $parents = AmazonLmpData::select('parent')
            ->distinct('parent')
            ->orderBy('parent', 'ASC')
            ->get()
            ->pluck('parent');

        $maxKeys = count($parents);

        $index = $request["sku"] ?? null;
        $filterSKU = $parents[$index] ?? null;
        $mode = $request["mode"] ?? null;

        $lmpData = AmazonLmpData::when(!is_null($filterSKU), function ($query) use ($filterSKU) {
            $query->where('parent', $filterSKU);
        })->when($request["nrl"] == '0' || is_null($request["nrl"]), function ($query) {
            $query->where([['inv', '>', 0]]);
        })->orderBy('parent', 'ASC')->get()->groupBy('sku');

        $data = [];
        $maxEpidCount = 0;

        // group by parent first
        $groupedByParent = $lmpData->groupBy(fn($item, $sku) => $item->first()->parent);

        foreach ($groupedByParent as $parent => $skus) {

            $parentTotals = [
                'our_price' => 0,
                'inv' => 0,
                'pft' => 0,
                'roi' => 0,
                'count' => 0,
            ];

            // 🔹 loop each sku under this parent
            foreach ($skus as $sku => $records) {
                $first = $records->first();

                $row = [
                    'cvr'          => number_format($first->cvr, 1),
                    'conversions'          => $first->conversions,
                    'percent'          => $first->percent,
                    'lp'               => $first->lp,
                    'ship'             => $first->ship,
                    'sku'              => $first->sku,
                    'item_id'          => $first->item_id,
                    'our_price'        => $first->our_price,
                    'parent'           => $first->parent,
                    'inv'              => $first->inv,
                    'ov_l30'           => $first->ov_l30,
                    'ov_dil'           => ($first->inv && $first->inv != 0)
                        ? floor(($first->ov_l30 / $first->inv) * 100)
                        : 0,
                    'el_30'            => $first->el_30,
                    'e_dil'            => ($first->inv && $first->inv != 0)
                        ? floor(($first->el_30 / $first->inv) * 100)
                        : 0,
                    'pft'           => $first->pft,
                    'tprft'           => $first->trpft,
                    'troi'           => round($first->troi),
                    'roi'              => $first->roi,
                    'ov_clicks_l30'    => $first->ov_clicks_l30,
                    'cnv_percent'      => $first->cnv_percent,
                    'sprofit_percent'  => $first->sprofit_percent,
                    'sroi_percent'     => $first->sroi_percent,
                ];

                // sort by price asc
                $sorted = $records->sortBy(function ($rec) {
                    return $rec->price == 0 ? PHP_INT_MAX : $rec->price;
                })->values();

                $i = 1;
                foreach ($sorted as $rec) {
                    $row["lmp{$i}"] = $rec->price;
                    $row["lmp{$i}_link"] = $rec->link;
                    $row["lmp{$i}_image"] = $rec->image;
                    $i++;
                }



                $maxEpidCount = max($maxEpidCount, $sorted->count());
                $data[] = $row;

                // collect totals
                $parentTotals['our_price'] += $first->our_price;
                $parentTotals['inv'] = $parentTotals['inv'] + $first->inv;
                $parentTotals['pft'] = null;
                $parentTotals['roi'] = null;
                $parentTotals['count']++;
            }

            if ($mode != "sku" || is_null($mode)) {
                $data[] = [
                    'sku'        => "Parent-{$parent}",
                    'parent'     => $parent,
                    'our_price'  => $parentTotals['count']
                        ? number_format($parentTotals['our_price'] / $parentTotals['count'], 2)
                        : 0,

                    'inv'        => $parentTotals['inv'],
                    'pft'        => number_format($parentTotals['pft'], 2),
                    'roi'        => $parentTotals['count'] ? number_format($parentTotals['roi'] / $parentTotals['count'], 2) : 0,
                    'is_summary' => true,
                    'lmp1' => 0,
                ];
            }
        }

        $firstSync = AmazonLmpData::first()->value('updated_at');
        $latestSync = AmazonLmpData::latest()->value('updated_at');

        $syncTiming  = $firstSync->format('d M h:i A') . ' - ' . $latestSync->format('d-M h:i A');


        $greaterThanLmp = AmazonLmpData::whereColumn('our_price', '>', 'price')
            ->distinct('sku')
            ->count('sku');

        $missingSkus = app(MiscService::class)->getSkusWithNoEpidCount('amazon');

        return view("repricer.amazon.search", compact("missingSkus", "syncTiming", "greaterThanLmp", "data", "maxEpidCount", "index", "filterSKU", "maxKeys"));
    }


    public function search(Request $request)
    {
        $validated = $request->validate([
            'searchType' => 'required',
            'query'      => 'required',
        ]);

        $cacheKey = 'amazon-' . Str::slug($validated['searchType']) . '-' . Str::slug($validated['query']);

        $constructedQueryParam = "{$validated['searchType']}={$validated['query']}";

        if (Cache::has($cacheKey)) {

            $data = Cache::get($cacheKey);

            return response()->json(['data' => $data]);
        } else {
            $response = app(AmazonApiService::class)->getAmazonProductAndOffers($constructedQueryParam);

            if (!isset($response['error'])) {
                $data = Cache::remember($cacheKey, now()->addHours(24), function () use ($response) {
                    return $response;
                });
            }

            $data = $response;

            Cache::forget('amazon_rate_limit_api_data');

            return response()->json(['data' => $data]);
        }
    }
}
