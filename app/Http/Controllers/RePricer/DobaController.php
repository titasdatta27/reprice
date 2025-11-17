<?php

namespace App\Http\Controllers\Repricer;

use Illuminate\Support\Str;
use Illuminate\Http\Request;
use App\Http\Controllers\Controller;
use App\Models\DobaLmpData;
use App\Services\DobaApiService;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Session;

class DobaController extends Controller
{

    public function sync()
    {
        echo "Process Started, Kindly do not refresh / close tab, wait for 5 minutes";

        sleep(2);

        echo "\n\n\n";
        
        echo Artisan::call('lmpd:calculate');

        Session::flash('success','Doba Metrics Synced');

        return redirect()->route('doba.index');
    }

    public function deleteLMP($id)
    {
        DobaLmpData::where('id', $id)->delete();

        return response()->json(['data' => 200]);
    }
    public function addItem(Request $request)
    {
        $validated = $request->validate([
            "parent" => "required",
            "sku" => "required",
            "epid" => "required",
            "price" => "required|numeric|min:1|max:99999",
        ]);

        $insert = DobaLmpData::create($validated);

        if ($insert) {
            Session::flash('success', 'Data Added');
        } else {
            Session::flash('success', 'Data Updated');
        }

        return redirect()->back();
    }

    public function listLMPs(Request $request)
    {
        $data = DobaLmpData::where('sku', $request['sku'])->select('id', 'sku', 'price', 'image')->orderBy('price', "ASC")->get();

        return response()->json(['data' => $data]);
    }
    public function updPrice(Request $request)
    {

        $validated = $request->validate([
            "sku" => "required",
            "price" => "required|numeric",
        ]);

        $apiService = new DobaApiService();
        $result = $apiService->updateItemPrice($validated['sku'], $validated['price']);

        Session::flash('success', 'Price Change Requested, Will Be Completed after 5 Minutes');

        return redirect()->back();
    }

    public function index(Request $request)
    {

        $parents = DobaLmpData::select('parent')->distinct('parent')->get()->pluck('parent');

        $maxKeys = count($parents);

        $index = $request["sku"] ?? null;

        $filterSKU = $parents[$index] ?? null;

        $lmpData = DobaLmpData::when(!is_null($filterSKU), function ($query) use ($filterSKU) {
            $query->where('parent', $filterSKU);
        })->get()->groupBy('sku');


        $final = [];
        $maxEpidCount = 0;
        $data = [];

        foreach ($lmpData as $sku => $records) {
            $first = $records->first();

            $row = [
                'percent'          => $first->percent,
                'lp'          => $first->lp,
                'epid'          => $first->epid,
                'ship'          => $first->ship,
                'sku'             => $sku,
                'item_id'         => $first->item_id,
                'our_price'       => $first->our_price,
                'parent'          => $first->parent,
                'inv'             => $first->inv,
                'ov_l30'          => $first->ov_l30,
                'ov_dil'          => ($first->inv && $first->inv != 0)
                    ? number_format(($first->ov_l30 / $first->inv) * 100, 2) . "%"
                    : 0,
                'el_30'           => $first->el_30,
                'e_dil'           => ($first->inv && $first->inv != 0)
                    ? number_format(($first->el_30 / $first->inv) * 100, 2) . "%"
                    : 0,
                'pft'             => $first->pft,
                'roi'             => $first->roi,
                'ov_clicks_l30'   => $first->ov_clicks_l30,
                'cnv_percent'     => $first->cnv_percent,
                'sprofit_percent' => $first->sprofit_percent,
                'sroi_percent'    => $first->sroi_percent,
            ];


            // 🔥 Sort records by price ASC
            $sorted = $records->sortBy('price')->values();

            $i = 1;
            foreach ($sorted as $rec) {
                $row["lmp{$i}"] = $rec->price;
                $row["lmp{$i}_link"] = $rec->link;
                $row["lmp{$i}_image"] = $rec->image;
                $i++;
            }

            $maxEpidCount = max($maxEpidCount, $sorted->count());
            $data[] = $row;
        }

        return view("repricer.doba.search", compact("data", "maxEpidCount", "index", "filterSKU", "maxKeys"));
    }
}
