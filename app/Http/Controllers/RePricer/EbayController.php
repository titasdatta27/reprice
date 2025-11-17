<?php

namespace App\Http\Controllers\RePricer;

use App\Models\LmpData;
use Illuminate\Support\Str;
use Illuminate\Http\Request;
use App\Models\SkuEpidMaster;
use App\Services\MiscService;
use App\Jobs\UpdateEbayPriceJob;
use App\Services\EbayApiService;
use Illuminate\Support\Facades\DB;
use App\Jobs\UpdateEbayTwoPriceJob;
use App\Http\Controllers\Controller;
use App\Jobs\FetchAndCreateAmzLmpRow;
use App\Jobs\FetchAndCreateEbayLmpRow;
use App\Jobs\UpdateEbayThreePriceJob;
use App\Services\CommonInventoryService;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Session;

class EbayController extends Controller

{

    public function addToCompare(Request $request)
    {
        $validated = $request->validate([
            'sku' => 'required',
            'pid' => 'required',
        ]);

        SkuEpidMaster::firstOrCreate([
            'mktplace' => "ebay",
            'sku'      => $validated['sku'],
            'epid'     => $validated['pid'],
        ]);



        $job = new FetchAndCreateEbayLmpRow($request["sku"], $request["pid"]);
        $job->handle();


        return response()->json(['status' => 200]);
    }

    public function listProducts(Request $request)
    {

        $data = app(EbayApiService::class)->doRepricing($request["query"]);

        $skus = Cache::remember('shopify_skus', 60 * 24, function () {
            return DB::connection('mysql2')->table('shopify_skus')->select('sku')->distinct()->get();
        });

        $total = count($data);
        $query  = $request["query"];

        return view("repricer.ebay.products", compact("data", "skus", "total", "query"));
    }


    public function searchPage()
    {
        return view("repricer.ebay.products");
    }
    public function manual(Request $request)
    {
        FetchAndCreateAmzLmpRow::dispatch($request["sku"], $request["epid"])->onQueue('manual-ebay');
        $data = Artisan::call('queue:work --queue=manual-ebay --stop-when-empty');
        return $data;
    }
    public function deleteLMP(Request $request)
    {
        $epid = LmpData::where('id', $request["id"])->value("epid");

        SkuEpidMaster::where('epid', $epid)->delete();

        LmpData::where('id', $request["id"])->update([
            'epid' => null,
            'price' => null,
            'link' => null,
            'item_id' => null,
        ]);

        return response()->json(['status' => 200]);
    }

    public function listLMPs(Request $request)
    {
        $data = LmpData::where('sku', $request['sku'])->select('id', 'item_id', 'sku', 'price', 'image', 'link')->orderBy('price', "ASC")->get();

        return response()->json(['data' => $data]);
    }
    public function updPrice(Request $request)
    {
        $validated = $request->validate([
            "sku" => "required",
            "price" => "required|numeric",
        ]);


        app(CommonInventoryService::class)->changePrice('Ebay', $validated['sku'], $validated['price']);

        DB::connection('mysql2')->table('ebay_metrics')->where('item_id', $validated['sku'])->update(['ebay_price' => $validated['price']]);

        LmpData::where('item_id', $validated['sku'])->update(['our_price' => $validated['price']]);

        Session::flash('success', 'Price Change Requested, Will Be Completed after 5 Minutes');

        return redirect()->back();
    }

    public function index(Request $request)
    {

        $parents = LmpData::select('parent')
            ->distinct('parent')
            ->orderBy('parent', 'ASC')
            ->get()
            ->pluck('parent');

        $maxKeys = count($parents);

        $index = $request["sku"] ?? null;
        $filterSKU = $parents[$index] ?? null;
        $mode = $request["mode"] ?? null;

        $lmpData = LmpData::when(!is_null($filterSKU), function ($query) use ($filterSKU) {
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
                    'conversions'      => $first->conversions,
                    'tprofit'      => $first->tprofit,
                    'troi'      => $first->troi,
                    'cvr'              => $first->cvr,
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
                    'views'           => $first->views,
                    'roi'              => $first->roi,
                    'ov_clicks_l30'    => $first->ov_clicks_l30,
                    'cnv_percent'      => $first->cnv_percent,
                    'sprofit_percent'  => $first->sprofit_percent,
                    'sroi_percent'     => $first->sroi_percent,
                ];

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

        $greaterThanLmp = LmpData::whereColumn('our_price', '>', 'price')
            ->distinct('sku')
            ->count('sku');

        $firstSync = LmpData::first()->value('updated_at');
        $latestSync = LmpData::latest()->value('updated_at');

        $syncTiming  = $firstSync->format('d M h:i A') . ' - ' . $latestSync->format('d-M h:i A');

        $missingSkus = app(MiscService::class)->getSkusWithNoEpidCount('ebay');

        return view("repricer.ebay.search", compact("missingSkus", "syncTiming", "greaterThanLmp", "data", "maxEpidCount", "index", "filterSKU", "maxKeys"));
    }



    public function search(Request $request)
    {
        $validated = $request->validate([
            'searchType' => 'required',
            'query'      => 'required',
        ]);

        $cacheKey = 'ebay-' . Str::slug($validated['searchType']) . '-' . Str::slug($validated['query']);

        $constructedQueryParam = "{$validated['searchType']}={$validated['query']}";

        if (Cache::has($cacheKey)) {

            $data = Cache::get($cacheKey);

            return response()->json(['data' => $data]);
        } else {
            $response = app(EbayApiService::class)->doRepricing($constructedQueryParam);

            if (!isset($response['error'])) {
                $data = Cache::remember($cacheKey, now()->addHours(24), function () use ($response) {
                    return $response;
                });
            }

            $data = $response;

            Cache::forget('ebay_rate_limit_api_data');

            return response()->json(['data' => $data]);
        }
    }
}
