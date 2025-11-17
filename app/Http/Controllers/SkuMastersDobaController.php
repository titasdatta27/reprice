<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\SkuEpidMaster;
use App\Services\DobaApiService;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Session;

class SkuMastersDobaController extends Controller
{
    public function edit($id)
    {
        $decID = Crypt::decrypt($id);

        $data = SkuEpidMaster::where('id', $decID)->firstOrFail();

        return response()->json(['data' => $data]);
    }


    public function delete($id)
    {
        $decID = Crypt::decrypt($id);

        SkuEpidMaster::where('id', $decID)->delete();

        return response()->json(['status' => 200]);
    }

    public function store(Request $request)
    {

        $validated = $request->validate([
            "mktplace" => "required|in:doba",
            "sku" => "required|max:50",
            "epid" => "required|max:38",
        ]);


        if (is_null($request["id"])) {
            $data = SkuEpidMaster::create($validated);
        } else {
            $decID = Crypt::decrypt($request["id"]);
            $data = SkuEpidMaster::where('id', $decID)->update($validated);
        }

        Session::flash('success', 'Action Successful');

        return redirect()->back();
    }
    public function index()
    {
        dd(app(DobaApiService::class)->getItemPricingAndShipping('D0102HH6RLP'));

        $data = SkuEpidMaster::where('mktplace', 'doba')->get();

        return view('masters.doba', compact("data"));
    }
}
