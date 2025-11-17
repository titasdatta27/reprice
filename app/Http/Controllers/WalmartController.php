<?php

namespace App\Http\Controllers;

use App\Jobs\FetchAndCreateWalmartLmpRow;
use Carbon\Carbon;
use Illuminate\Http\Request;
use App\Models\SkuEpidMaster;
use App\Services\MiscService;
use App\Models\WalmartLmpData;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Cache;

class WalmartController extends Controller
{
    public function addToCompare(Request $request)
    {
        $validated = $request->validate([
            'sku' => 'required',
            'pid' => 'required',
        ]);

        SkuEpidMaster::firstOrCreate([
            'mktplace' => "walmart",
            'sku'      => $validated['sku'],
            'epid'     => $validated['pid'],
        ]);



        $job = new FetchAndCreateWalmartLmpRow($request["sku"], $request["pid"]);
        $job->handle();


        return response()->json(['status' => 200]);
    }

    public function hitSerpApi($url, $query = null)
    {
        $apiKey = "1ce23be0f3d775e0d631854b4856791aefa6e003415b28e33eb99b5a9c6a83c9";

        $payload = Http::get($url);

        $response = $payload->json();

        $allData = [];

        if (!is_null($response)) {

            if (array_key_exists('organic_results', $response)) {
                $allData = $response['organic_results'];
            }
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

        for ($i = 0; $i < 2; $i++) {
            $url = "https://serpapi.com/search.json?device=desktop&no_cache=true&engine=walmart&query={$sQuery}&start={$offset}&api_key={$apiKey}";

            $allData = array_merge($allData, $this->hitSerpApi($url));

            $offset += 100;
        }

        $data = $allData;

        $skus = Cache::remember('shopify_skus', 60 * 24, function () {
            return DB::connection('mysql2')->table('shopify_skus')->select('sku')->distinct()->get();
        });

        $total = count($data);

        return view("repricer.walmart.products", compact("mktplace", "data", "skus", "total", "query"));
    }


    public function searchPage()
    {
        return view("repricer.walmart.products");
    }
    public function index(Request $request)
    {

        $parents = WalmartLmpData::select('parent')
            ->distinct('parent')
            ->orderBy('parent', 'ASC')
            ->get()
            ->pluck('parent');

        $maxKeys = count($parents);

        $index = $request["sku"] ?? null;
        $filterSKU = $parents[$index] ?? null;
        $mode = $request["mode"] ?? null;


        $lmpData = WalmartLmpData::when(!is_null($filterSKU), function ($query) use ($filterSKU) {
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
                    'cvr'          => $first->cvr,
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
                        ? number_format(($first->ov_l30 / $first->inv) * 100, 0)
                        : 0,
                    'el_30'            => $first->el_30,
                    'e_dil'            => ($first->inv && $first->inv != 0)
                        ? number_format(($first->el_30 / $first->inv) * 100, 0)
                        : 0,
                    'pft'           => $first->pft,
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



        $firstSync = WalmartLmpData::orderBy('id', 'asc')->value('updated_at');
        $latestSync = WalmartLmpData::orderBy('id', 'desc')->value('updated_at');

        $syncTiming = '';

        if ($firstSync && $latestSync) {
            $syncTiming = Carbon::parse($firstSync)->format('d M h:i A') . ' - ' . Carbon::parse($latestSync)->format('d M h:i A');
        }



        $greaterThanLmp = WalmartLmpData::whereColumn('our_price', '>', 'price')
            ->distinct('sku')
            ->count('sku');

        $missingSkus = app(MiscService::class)->getSkusWithNoEpidCount('walmart');

        return view("repricer.walmart.search", compact("missingSkus", "syncTiming", "greaterThanLmp", "data", "maxEpidCount", "index", "filterSKU", "maxKeys"));
    }
}
