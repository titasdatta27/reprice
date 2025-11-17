<?php

namespace App\Http\Controllers;

use App\Models\LmpgData;
use App\Models\TemuLmpData;
use Illuminate\Http\Request;
use App\Models\SkuEpidMaster;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Session;
use App\Services\CommonInventoryService;

class TemuController extends Controller
{
    public function updPrice(Request $request)
    {
        $validated = $request->validate([
            "sku" => "required",
            "price" => "required|numeric",
        ]);


        app(CommonInventoryService::class)->changePrice('TEMU', $validated['sku'], $validated['price']);
        
        DB::connection('mysql2')->table('temu_metrics')->where('sku', $validated['sku'])->update(['base_price' => $validated['price']]);

        TemuLmpData::where('sku', $validated['sku'])->update(['our_price' => $validated['price']]);

        Session::flash('success', 'Price Change Auto Task Assigned');

        return redirect()->back();
    }
    public function deleteLMP($id)
    {
        $epid = TemuLmpData::where('id', $id)->value("epid");

        SkuEpidMaster::where('epid', $epid)->delete();

        TemuLmpData::where('id', $id)->delete();

        return response()->json(['data' => 200]);
    }


    public function listLMPs(Request $request)
    {
        $data = TemuLmpData::where('sku', $request['sku'])->select('id', 'sku', 'price', 'image', 'link')->orderBy('price', "ASC")->get();

        return response()->json(['data' => $data]);
    }
    public function index(Request $request)
    {
        $parents = TemuLmpData::select('parent')
            ->distinct('parent')
            ->orderBy('parent', 'ASC')
            ->get()
            ->pluck('parent');

        $maxKeys = count($parents);

        $index = $request["sku"] ?? null;
        $filterSKU = $parents[$index] ?? null;

        $lmpData = TemuLmpData::when(!is_null($filterSKU), function ($query) use ($filterSKU) {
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
                    'link'     => $first->link,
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

        $greaterThanLmp = TemuLmpData::whereColumn('our_price', '>', 'price')
            ->distinct('sku')
            ->count('sku');

        return view("repricer.temu.search", compact("greaterThanLmp", "data", "maxEpidCount", "index", "filterSKU", "maxKeys"));
    }
}
