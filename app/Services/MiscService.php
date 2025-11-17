<?php

namespace App\Services;

use App\Models\SkuEpidMaster;
use Illuminate\Support\Facades\DB;

class MiscService
{

    public function getSkusWithNoEpidCount($mktplace = null)
    {
        // marketplaces to check
        $stores = $mktplace ? [$mktplace] : ['ebay', 'amazon', 'walmart', 'temu', 'google', 'bestbuy'];

        $result = [];

        foreach ($stores as $store) {
            // 1) total distinct SKUs in product_master (mysql2)
            $totalProducts = DB::connection('mysql2')
                ->table('product_master')
                ->distinct()
                ->count('sku');

            // If you need total only for this store and mktplace is stored in main DB,
            // we can't filter product_master by mktplace (you've said mktplace is in main connection).
            // So totalProducts is total SKUs in product_master table (as you described).
            //
            // 2) Now find which of those product_master SKUs have at least one non-null EPID in main DB.
            // We'll iterate product_master SKUs in chunks to avoid huge whereIn.
            $skusWithEpid = []; // associative set to avoid duplicates

            DB::connection('mysql2')
                ->table('product_master')
                ->select('sku')
                ->distinct()
                ->orderBy('sku')
                ->chunk(1000, function ($rows) use (&$skusWithEpid, $store) {
                    $chunkSkus = $rows->pluck('sku')->filter()->values()->all(); // remove nulls

                    if (empty($chunkSkus)) {
                        return;
                    }

                    // Query main DB for SKUs in this chunk that have non-null epid
                    $found = SkuEpidMaster::where('mktplace', $store)->whereIn('sku', $chunkSkus)
                        ->whereNotNull('epid')
                        ->distinct()
                        ->pluck('sku')
                        ->all();

                    // add to the set
                    foreach ($found as $s) {
                        $skusWithEpid[$s] = true;
                    }
                });

            $countWithEpid = count($skusWithEpid);

            // missing count = totalProducts - countWithEpid
            $missingCount = max(0, $totalProducts - $countWithEpid);

            // optional: sample of missing SKUs (useful for debugging). Build by subtracting sets.
            // NOTE: only do this if totalProducts is reasonably small — otherwise remove or limit.
            $missingSample = [];
            if ($totalProducts <= 50000) { // safe threshold — adjust as needed
                $allProductSkus = DB::connection('mysql2')
                    ->table('product_master')
                    ->distinct()
                    ->pluck('sku')
                    ->filter()
                    ->values()
                    ->all();

                $missingSkus = array_values(array_diff($allProductSkus, array_keys($skusWithEpid)));
                $missingSample = array_slice($missingSkus, 0, 5000); // return up to 50 samples
            }

            $result[$store] = [
                'total_product_master_skus' => $totalProducts,
                'skus_with_epid_count' => $countWithEpid,
                'missing_count' => $missingCount,
                'missing_sample' => $missingSample,
            ];
        }

        return $result;
    }
}
