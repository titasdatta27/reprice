<?php

namespace App\Http\Controllers;

use App\Models\PricingMaster;
use Illuminate\Http\Request;

class PricingMasterController extends Controller
{
    public function index()
    {
        $data = $this->frameData();

        return view("pricing.master", compact("data"));
    }

    private function frameData()
    {
        $records = PricingMaster::get();

        // Group all items by parent
        $grouped = $records->groupBy('parent');

        $finalData = collect();

        foreach ($grouped as $parent => $items) {

            $parentTotals = [
                'our_price' => 0,
                'inv'       => 0,
                'pft'       => 0,
                'roi'       => 0,
                'count'     => 0,
            ];

            // Loop through each SKU under the same parent
            foreach ($items as $item) {

                $finalData->push([
                    'thumbnail'         => $item->thumbnail,
                    'parent'            => $item->parent,
                    'sku'               => $item->sku,
                    'inv'               => $item->inv,
                    'ov_dil'            => $item->avg_price,
                    'avg_price'         => $item->avg_price,
                    'avg_profit'        => $item->avg_profit,
                    'avg_roi'           => $item->avg_roi,
                    'avg_cvr'           => $item->avg_cvr,
                    'total_views'       => $item->total_views,
                    'total_req_views'   => $item->total_req_views,
                    'total_l30_count'   => $item->total_l30_count,
                    'total_l60_count'   => $item->total_l60_count,
                    'msrp'              => $item->msrp,
                    'map'               => $item->map,
                    'lp'                => $item->lp,
                    'ship'              => $item->ship,
                    'is_summary'        => false,
                ]);

                // Totals for summary
                $parentTotals['our_price'] += $item->our_price;
                $parentTotals['inv']       += $item->inv;
                $parentTotals['pft']       += $item->avg_profit;
                $parentTotals['roi']       += $item->avg_roi;
                $parentTotals['count']++;
            }

            // Add one summary row after all SKUs of that parent
            $finalData->push([
                'thumbnail'       => null,
                'parent'          => $parent,
                'sku'             => "Parent-{$parent}",
                'our_price'       => $parentTotals['count']
                    ? number_format($parentTotals['our_price'] / $parentTotals['count'], 2)
                    : 0,
                'inv'             => $parentTotals['inv'],
                'avg_profit'      => $parentTotals['count']
                    ? number_format($parentTotals['pft'] / $parentTotals['count'], 2)
                    : 0,
                'avg_roi'         => $parentTotals['count']
                    ? number_format($parentTotals['roi'] / $parentTotals['count'], 2)
                    : 0,
                'is_summary'      => true,
                'lmp1'            => 0,
            ]);
        }

        return $finalData->values();
    }
}
