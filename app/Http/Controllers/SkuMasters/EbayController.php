<?php

namespace App\Http\Controllers\SkuMasters;

use App\Http\Controllers\Controller;
use App\Jobs\FetchAndCreateEbayLmpRow;
use App\Models\SkuEpidMaster;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Session;

class EbayController extends Controller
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
            "mktplace" => "required|in:ebay",
            "sku" => "required|max:50",
            "epid" => "required|max:38",
        ]);


        if (is_null($request["id"])) {
            $data = SkuEpidMaster::create($validated);
            $job = new FetchAndCreateEbayLmpRow($request["sku"], $request["epid"]);
            $job->handle();
        } else {
            $decID = Crypt::decrypt($request["id"]);
            $data = SkuEpidMaster::where('id', $decID)->update($validated);
        }

        Session::flash('success', 'Action Successful');

        return redirect()->back();
    }
    public function index()
    {
        $data = SkuEpidMaster::where('mktplace', 'ebay')->get();

        return view('masters.ebay', compact("data"));
    }
}
