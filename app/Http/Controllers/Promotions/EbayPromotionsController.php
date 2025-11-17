<?php

namespace App\Http\Controllers\Promotions;

use App\Http\Controllers\Controller;
use App\Models\EbayCampaignAdsListing;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class EbayPromotionsController extends Controller
{
    public function index()
    {
        $data = EbayCampaignAdsListing::get();
        // dd($data[0]->raw_campaign->fundingStrategy->fundingModel);

        return view("promotions.ebay.index", compact("data"));
    }
}
