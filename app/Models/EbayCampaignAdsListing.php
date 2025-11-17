<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class EbayCampaignAdsListing extends Model
{
    protected $connection = "central";

    protected $table = "ebay_campaign_ads_listings";

    public function getRawCampaignAttribute($value)
    {
        return json_decode($value);
    }

    public function getRawAdAttribute($value)
    {
        return json_decode($value);
    }

    public function getRawItemAttribute($value)
    {
        return  json_decode($value);
    }
}
