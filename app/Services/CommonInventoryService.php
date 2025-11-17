<?php

namespace App\Services;

use App\Models\LmpData;
use Illuminate\Support\Facades\DB;

class CommonInventoryService
{

    public function getLmpsForSku($sku)
    {
        $data = LmpData::where([['price', '>', 0]])
            ->where('sku', $sku)
            ->select('price')
            ->orderBy('price', 'ASC')
            ->get()
            ->toArray();

        return $data;
    }

    public function getAllSkus()
    {
        return DB::connection('mysql2')
            ->table('product_master')
            ->whereNot([['sku', 'LIKE', '%PARENT%']])
            ->whereNull('deleted_at')
            ->select('sku', DB::raw('MIN(parent) as parent'))
            ->groupBy('sku')
            ->get();
    }

    public function getShopifyData($sku)
    {
        $shopifyData = DB::connection('mysql2')->table('shopify_skus')->where('sku', $sku)->first();

        $qty = $shopifyData->quantity ?? 0;

        $inv = $shopifyData->inv ?? 0;

        $price = $shopifyData->price ?? 0;

        return ['qty' => $qty, 'inv' => $inv, 'price' => $price];
    }

    public function getProductsData($sku)
    {
        $productsData = DB::connection('mysql2')
            ->table('product_master')
            ->where('sku', $sku)
            ->first();

        // Safety check
        if (!$productsData) {
            return ['lp' => null, 'ship' => null, 'parent' => null];
        }

        $productValues = $productsData->Values ?? null;

        // If null or empty, return defaults immediately
        if (empty($productValues) || strtolower($productValues) === 'null') {
            return [
                'lp' => null,
                'ship' => null,
                'parent' => $productsData->parent ?? null,
            ];
        }

        // Step 1: Decode outer JSON
        $firstDecode = json_decode($productValues, true);

        if (json_last_error() !== JSON_ERROR_NONE) {
            // Stop here if decoding fails
            dd('First JSON Decode Error: ' . json_last_error_msg(), $productValues);
        }

        // Step 2: Decode inner JSON if needed
        if (is_string($firstDecode)) {
            $pValuesDecoded = json_decode($firstDecode, true);
            if (json_last_error() !== JSON_ERROR_NONE) {
                dd('Second JSON Decode Error: ' . json_last_error_msg(), $firstDecode);
            }
        } else {
            $pValuesDecoded = $firstDecode;
        }

        // Step 3: Return extracted values safely
        return [
            'lp' => $pValuesDecoded['lp'] ?? null,
            'ship' => $pValuesDecoded['ship'] ?? null,
            'parent' => $productsData->parent ?? null,
        ];
    }

    public function changePrice($mktplace, $sku, $newPrice)
    {
        // API endpoint
        $url = "https://new-tm.5coremanagement.com/api/v1/task-create";

        // API Key
        $apiKey = "quBLXRgWq2XbDtWxJIJ84ebAoiCI67gXt7";

        // Build task data
        $data = [
            "title" => "AUTO_TASK: {$mktplace} Price Change: {$sku} to " . $newPrice,
            "assign_to" => ["pricing1@5core.com"],
            "assignor" => ["president@5core.com"],
            // "assign_to" => ["software9@5core.com"],
            // "assignor" => ["software9@5core.com"],
            "priority" => "urgent",
            "start_date" => date('Y-m-d'),
            "due_date" => date('Y-m-d'),
            "group" => "REPRICING",
            "stage_id" => "",
            "eta_time" => 10,
            "link1" => "",
            "link2" => "",
            "link3" => "",
            "link4" => "",
            "link5" => "",
            "link6" => "",
            "link7" => "",
            "link8" => "",
            "link9" => "",
            "split_tasks" => 0,
            "description" => "The price of SKU {$sku} has to be updated to {$newPrice}. Please do so.",
            "file" => ""
        ];

        // Initialize cURL
        $ch = curl_init($url);

        // Set cURL options
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_POST => true,
            CURLOPT_HTTPHEADER => [
                "Content-Type: application/json",
                "X-TaskManager-Key: {$apiKey}"
            ],
            CURLOPT_POSTFIELDS => json_encode($data),
            CURLOPT_TIMEOUT => 30
        ]);

        // Execute the request
        $response = curl_exec($ch);

        // Handle errors
        if (curl_errno($ch)) {
            $error = curl_error($ch);
            curl_close($ch);
            return [
                'success' => false,
                'message' => "cURL Error: $error"
            ];
        }

        // Close connection
        curl_close($ch);

        // Decode response
        $decoded = json_decode($response, true);

        // Return structured result
        return [
            'success' => isset($decoded['success']) ? $decoded['success'] : false,
            'response' => $decoded ?: $response
        ];
    }
}
