<?php

namespace App\Http\Controllers;

use App\Jobs\UpdateEbayPriceJob;
use App\Models\AmazonLmpData;
use App\Models\LmpData;
use App\Models\LmpMaster;
use App\Models\WalmartLmpData;
use App\Services\AmazonApiService;
use App\Services\MiscService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class LmpMastersController extends Controller
{
    public function updPrice(Request $request)
    {

        $prices = $request["price"];

        $itemID = LmpData::where('sku', $request["sku"][1])->value('item_id');
        UpdateEbayPriceJob::dispatch($itemID, $request["price"][1]);

        $sID = env('AMAZON_SELLER_ID');
        $apiService = new AmazonApiService();
        $result = $apiService->updatePriceBySku($sID, $request['sku'][0], $request['price'][0]);

        return redirect()->back();
    }

    public function getMetricsForSprice(Request $request)
    {
        $data = [];
        $metricsString = DB::connection('mysql2')->table('product_master')->value('Values');
        $metricObj = json_decode($metricsString, true);

        $data['ebay']['sku'] = $request["sku"] ?? 0;
        $data['ebay']['lp'] = $metricObj['lp'] ?? 0;
        $data['ebay']['ship'] = $metricObj['ship'] ?? 0;
        $data['ebay']['lmp'] = LmpMaster::where('sku', $request["sku"])->value('ebay_lmp') ?? 0;
        $data['ebay']['percent'] = 77;

        $amzMetrics = AmazonLmpData::where('sku', $request["sku"])->first();
        $data['amazon']['sku'] = $request["sku"] ?? 0;
        $data['amazon']['lp'] = $metricObj['lp'] ?? 0;
        $data['amazon']['ship'] = $metricObj['ship'] ?? 0;
        $data['amazon']['lmp'] = LmpMaster::where('sku', $request["sku"])->value('amazon_lmp') ?? 0;
        $data['amazon']['percent'] = 67;

        return response()->json(['data' => $data]);
    }
    public function all(Request $request)
    {
        $sku = $request->input('sku');
        $data = [
            'ebay' => [],
            'walmart' => [],
            'amazon' => []
        ];

        // Get all eBay data for given SKU, ordered by price ascending
        $ebayItems = LmpData::where('sku', $sku)
            ->where('price', '!=', 0)
            ->whereNotNull('price')
            ->orderBy('price', 'ASC')
            ->get();

        foreach ($ebayItems as $item) {
            $data['ebay'][] = [
                'price' => round($item->price, 2),  // Round to 2 decimals
                'epid'  => $item->epid,
                'link'  => $item->link,
            ];
        }

        // Get all Amazon data for given SKU, ordered by price ascending
        $amazonItems = AmazonLmpData::where('sku', $sku)
            ->where('price', '!=', 0)
            ->whereNotNull('price')
            ->orderBy('price', 'ASC')
            ->get();

        foreach ($amazonItems as $item) {
            $data['amazon'][] = [
                'price' => round($item->price, 2),  // Round to 2 decimals
                'epid'  => $item->epid,
                'link'  => $item->link,
            ];
        }

        // Get all Amazon data for given SKU, ordered by price ascending
        $walmartItems = WalmartLmpData::where('sku', $sku)
            ->where('price', '!=', 0)
            ->whereNotNull('price')
            ->orderBy('price', 'ASC')
            ->get();

        foreach ($walmartItems as $item) {
            $data['walmart'][] = [
                'price' => round($item->price, 2),  // Round to 2 decimals
                'epid'  => $item->epid,
                'link'  => $item->link,
            ];
        }

        return response()->json(['data' => $data]);
    }



    public function index(Request $request)
    {

        $parents = LmpData::select('parent')
            ->distinct('parent')
            ->orderBy('parent', 'ASC')
            ->get()
            ->pluck('parent');

        $index = $request["sku"] ?? null;
        $filterSKU = $parents[$index] ?? null;

        $maxKeys = count($parents);

        $lmpData = LmpMaster::when(!is_null($filterSKU), function ($query) use ($filterSKU) {
            $query->where('parent', $filterSKU);
        })->orderBy('parent', 'ASC')
            ->when($request["nrl"] == '0' || is_null($request["nrl"]), function ($query) {
                $query->where([['inv', '>', 0]]);
            })
            ->orderBy('sku', 'ASC')
            ->get()
            ->groupBy('sku');

        $data = [];
        $maxEpidCount = 0;

        // Group by parent
        $groupedByParent = $lmpData->groupBy(fn($item, $sku) => $item->first()->parent);

        foreach ($groupedByParent as $parent => $skus) {

            $parentTotals = [
                'our_price' => 0,
                'inv' => 0,
                'pfrt' => 0,
                'roi' => 0,
                'count' => 0,
            ];

            foreach ($skus as $sku => $records) {
                $first = $records->first();



                $row = [
                    'sku'              => $first->sku,
                    'parent'           => $first->parent,
                    'item_id'          => $first->item_id,
                    'our_price'        => $first->our_price,
                    'inv'              => $first->inv,
                    'pfrt'             => $first->pfrt,
                    'roi'              => $first->roi,
                    'lp'               => $first->lp,
                    'ship'             => $first->ship,
                    'views'            => $first->views,
                    'ov_l30'           => $first->ov_l30,
                    'el_30'            => $first->el_30,
                    'amz_price'        => number_format($first->amazon_lmp, 2),
                    'ebay_lmp'        => number_format($first->ebay_lmp, 2),
                    'walmart_lmp'        => number_format($first->walmart_lmp, 2),
                    'amz_link'         => $first->amazon_lmp,
                    'ebay_link'        => $first->ebay_lmp,
                    'lowest_price'     => $first->lowest_price,
                    'lowest_mktplace'  => $first->lowest_mktplace,
                    'buybox_price'     => $first->buybox_price,
                    'buybox_mktplace'  => $first->buybox_mktplace,
                    'cvr'              => $first->cvr,
                    'conversions'      => $first->conversions,
                    'percent'          => $first->percent,
                    'sprofit_percent'  => $first->sprofit_percent,
                    'sroi_percent'     => $first->sroi_percent,
                    'cnv_percent'      => $first->cnv_percent,
                    'ov_clicks_l30'    => $first->ov_clicks_l30,
                    'ov_dil'           => ($first->inv && $first->inv != 0) ? number_format(($first->ov_l30 / $first->inv) * 100, 0) : 0,
                    'e_dil'            => ($first->inv && $first->inv != 0) ? number_format(($first->el_30 / $first->inv) * 100, 0) : 0,
                ];

                // Sort by lowest non-zero price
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
                $parentTotals['inv'] += $first->inv;
                $parentTotals['pfrt'] += $first->pfrt;
                $parentTotals['roi'] += $first->roi;
                $parentTotals['count']++;
            }

            // Add Parent summary row
            $data[] = [
                'sku'        => "Parent-{$parent}",
                'parent'     => $parent,
                'our_price'  => $parentTotals['count']
                    ? number_format($parentTotals['our_price'] / $parentTotals['count'], 2)
                    : 0,
                'inv'        => $parentTotals['inv'],
                'pfrt'        => round($parentTotals['pfrt'], 0),
                'roi'        => $parentTotals['count']
                    ? number_format($parentTotals['roi'] / $parentTotals['count'], 2)
                    : 0,
                'is_summary' => true,
                'lmp1'       => 0,
            ];
        }

        $greaterThanLmp = LmpMaster::whereColumn('our_price', '>', 'lowest_price')->select('sku')
            ->where('lowest_price', '>', 0)
            ->when($request["nrl"] == '0' || is_null($request["nrl"]), function ($query) {
                $query->where([['inv', '>', 0]]);
            })
            ->distinct()
            ->count();

        $missingSkus = app(MiscService::class)->getSkusWithNoEpidCount();

        return view("repricer.master.index", compact("maxKeys", "filterSKU", "index", "missingSkus", "greaterThanLmp", "data", "maxEpidCount"));
    }
}
