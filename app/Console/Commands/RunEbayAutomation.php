<?php

namespace App\Console\Commands;

use App\Models\EbayAi;
use App\Models\LmpData;
use App\Services\OpenAiService;
use Illuminate\Console\Command;
use App\Services\EbayApiService;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\File;
use App\Services\CommonInventoryService;
use Illuminate\Support\Facades\DB;

class RunEbayAutomation extends Command
{
    protected $signature = 'automation:ebay';


    public function handle()
    {

        // dd(app(EbayApiService::class)->getAllRateLimits());

        $service = app(CommonInventoryService::class);
        $openAi = app(OpenAiService::class);

        $skus = [
            'SS ECO 1PK BLK WoB',
            'DS 01 BLK',
            'CAPO RED',
            'CAPO BLUE 1Pc',
            'GSS BPNK 1PC',
            'SPKN BLU 6PCS',
            'SS HD 2PK BLK BAG',
            'WF 8"-890 1PC',
            'xlr 1 pair'

        ];

        foreach ($skus as $sku) {


            // 🔹 Fetch base instance safely
            $lmpInstance = LmpData::where('sku', $sku);
            // 🔹 Basic attributes
            $itemID = $lmpInstance->value('item_id');
            $ourPrice = (float) ($lmpInstance->value('our_price') ?? 0);
            $inv = (int) ($lmpInstance->value('inv') ?? 0);
            $views = (int) ($lmpInstance->value('views') ?? 0); // Use `views` if available
            $clicks = (int) ($lmpInstance->value('conversions') ?? 0);
            $sales = (float) ($lmpInstance->value('el_30') ?? 0);
            $profitPercent = (float) ($lmpInstance->value('pft') ?? 0);

            // 🔹 External service data (wrapped safely)
            try {
                $lmps = $service->getLmpsForSku($sku) ?? [];
            } catch (\Throwable $e) {
                $lmps = [];
            }

            try {
                $shopifyData = $service->getShopifyData($sku) ?? [];
            } catch (\Throwable $e) {
                $shopifyData = [];
            }

            // 🔹 Competitor prices (safe fallback)
            $competitorPrices = LmpData::where('sku', $sku)
                ->pluck('price')
                ->filter(fn($p) => is_numeric($p) && $p > 0)
                ->map(fn($p) => (float) $p)
                ->toArray();

            // 🔹 Avoid division by zero
            $ctr = ($views > 0) ? round($clicks / $views, 4) : 0;
            $cvr = ($views > 0) ? number_format(($sales / $views) * 100, 1) : 0;
            $salesVelocity = ($sales > 0) ? round($sales / 7, 2) : 0;

            $minCompetitor = count($competitorPrices) > 0 ? min($competitorPrices) : 0;
            $avgCompetitor = count($competitorPrices) > 0
                ? round(array_sum($competitorPrices) / count($competitorPrices), 2)
                : 0;

            $priceGapPct = ($minCompetitor > 0)
                ? round((($ourPrice - $minCompetitor) / $minCompetitor) * 100, 2)
                : 0;

            $daysOfStock = ($salesVelocity > 0)
                ? round($inv / $salesVelocity, 2)
                : null;

            $campaignInstance = DB::connection('mysql2')->table('ebay_priority_reports')
                ->where('campaign_name', $sku)
                ->where('report_range', 'L30');

            $campaignStatus = $campaignInstance->value('campaignStatus') == "RUNNING" ? 1 : 0;


            $adSpend = (float)str_replace("USD", "", $campaignInstance->value('cpc_ad_fees_payout_currency'));

            $metrics = [
                'sku' => $sku,
                'campaign_status' => $campaignStatus,
                'ad_spends' => $adSpend,
                'item_id' => $itemID,
                'our_price' => $ourPrice,
                'inventory' => $inv,
                'views' => $views,
                'clicks' => $clicks,
                'sales' => $sales,
                'profit_percent' => $profitPercent,
                'ctr' => $ctr,
                'cvr' => $cvr,
                'sales_velocity' => $salesVelocity,
                'min_competitor' => $minCompetitor,
                'avg_competitor' => $avgCompetitor,
                'price_gap_pct' => $priceGapPct,
                'days_of_stock' => $daysOfStock,
            ];



            $features = [
                'sku' => $sku,
                'campaign_status' => $campaignStatus,
                'ad_spends' => $adSpend,
                'profit_percent' => $profitPercent,
                'our_price' => $ourPrice,
                'inventory_on_hand' => $inv,
                'views' => $views,
                'clicks' => $clicks,
                'ctr' => $ctr,
                'sales' => $sales,
                'cvr' => $cvr,
                'competitor_prices' => $competitorPrices,
                'min_competitor_price' => $minCompetitor,
                'avg_competitor_price' => $avgCompetitor,
                'price_gap_pct' => $priceGapPct,
            ];

            // 2️⃣ Guardrails (optional)
            if ($inv <= 0) {
                $this->warn("Skipping SKU: $sku — no inventory.");
                continue;
            }

            // 3️⃣ Build AI prompt
            $system = <<<EOT
                    You are an expert ecommerce marketplace analyst. Return ONLY JSON. 
                    Ignore restocking or inventory management. Focus ONLY on:
                    1. Price adjustments suggestions (increase_price, decrease_price, match_min_competitor, no_change)
                    2. Ad campaigns (start_ads, increase_ad_budget, decrease_ad_budget, maintain_ad_budget, pause_ads)

                    JSON schema:
                    {
                    "price_action": {"action": "...", "action_value": 0-100% for percent change required in price, return in positive or negative},
                    "ad_action": {"action": "...", "action_value": 0-100 for percent change in budget},
                    "listing_action": {"action": "..."},
                    "confidence": "high/medium/low",
                    "profit_percent_after_price_change": "0 to 500",
                    "rationale": "...",
                    "metrics": {
                        "expected_impact_estimated_incremental_units_per_week": 0,
                        "reason_codes": []
                    }
                    }

                    Rules:
                    - Analyze all numeric metrics provided: CTR, CVR, sales velocity, price gap, competitor prices, profitPercent.
                    - Profit margin (profitPercent) > 20% is "good".
                    - CVR > 5% is "good", 3-5% is "medium", <3% is "low".
                    - Make **data-driven recommendations** only; do not give longer & textbook / theoritical advice.
                    - Respect profitPercent. Do not recommend price decreases that will make this profit percent go into loss.
                    - Only suggest price decreases if high price **and low CVR** indicate a need.
                    - If CVR is high despite higher price, do not recommend a price decrease, as CVR might be high even with high price due to our brand value.
                    - Ads recommendations should consider CTR, CVR, units sold, current ad budget, and ROI.
                    - Always provide reason_codes referencing the metrics triggering the recommendation.
                    - Only return JSON. No extra text.
            EOT;

            $userMessage = "Product data: " . json_encode($features) .
                ". Recommend specific actions for price, ads, and listing. Provide action_value where applicable. 
                Base recommendations strictly on numerical metrics. Give rationale that explains which metric triggered the recommendation.
                Populate reason_codes from metrics (e.g., 'low_CVR', 'high_price_gap', 'low_CTR', 'profit_margin_limit').";

            $messages = [
                ["role" => "system", "content" => $system],
                ["role" => "user", "content" => $userMessage],
            ];

            // 4️⃣ Call OpenAI
            try {
                $resp = $openAi->chat($messages, []); // temperature default

                $content = $resp['choices'][0]['message']['content'] ?? '';
                $json = $this->extractJson($content);

                if (!$json) {
                    $this->error("⚠️ Invalid response for $sku");
                    File::append(storage_path('openai.txt'), "\n\nInvalid JSON for $sku:\n$content");
                    continue;
                }

                // Log to file for review
                File::append(storage_path('openai.txt'), "\n\nSKU: $sku\n" . json_encode($json, JSON_PRETTY_PRINT));

                // 5️⃣ Save or update in DB
                EbayAi::updateOrCreate(
                    ['sku' => $sku],
                    [
                        'inv' => $inv,
                        'campaign_status' => $campaignStatus,
                        'ad_spends' => $adSpend,
                        'impressions' => $views,
                        'clicks' => $clicks,
                        'units_sold' => $sales,
                        'profit' => $profitPercent,
                        'our_price' => $ourPrice,
                        'cvr' => $cvr,
                        'ctr' => $ctr,
                        'min_comp' => $minCompetitor,
                        'avg_comp' => $avgCompetitor,
                        'price_gap' => $priceGapPct,
                        'lmps' => json_encode($lmps),
                        'price_action' => $json['price_action']['action'] ?? null,
                        'price_value' => $json['price_action']['action_value'] ?? null,
                        'ad_action' => $json['ad_action']['action'] ?? null,
                        'ad_value' => $json['ad_action']['action_value'] ?? null,
                        'listing_action' => $json['listing_action']['action'] ?? null,
                        'listing_value' => $json['listing_action']['action_value'] ?? null,
                        'confidence' => $json['confidence'] ?? null,
                        'summary' => $json['rationale'] ?? null,
                        'tags' => json_encode($json['metrics']['reason_codes'] ?? []),
                    ]
                );

                $this->info("✅ AI insights saved for SKU: $sku");
            } catch (\Exception $e) {
                $this->error("❌ Error for SKU: $sku — " . $e->getMessage());
                File::append(storage_path('openai.txt'), "\n\nError for $sku: " . $e->getMessage());
            }
        }

        $this->info("🎯 Completed all SKUs");
    }

    private function extractJson(string $content)
    {
        $start = strpos($content, '{');
        $end = strrpos($content, '}');
        if ($start === false || $end === false) {
            return null;
        }
        $jsonString = substr($content, $start, $end - $start + 1);
        return json_decode($jsonString, true);
    }

    public function getListingRecommendations() {}
}
