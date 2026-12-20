<?php

namespace App\Services\Cart;

use App\Models\Product;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\DB;

class ProductFeatureService
{
    public const FEATURE_KEYS = [
        'weekly_sales_qty',
        'remaining_stock',
        'turnover_rate',
        'demand_trend_pct',
        'margin_pct',
    ];

    public function snapshot(Product $product, ?CarbonInterface $asOf = null): array
    {
        $asOf ??= now();
        $currentStart = $asOf->copy()->subWeeks(4)->toDateString();
        $previousStart = $asOf->copy()->subWeeks(8)->toDateString();
        $previousEnd = $asOf->copy()->subWeeks(4)->subDay()->toDateString();
        $asOfDate = $asOf->toDateString();

        $stats = DB::table('stock_transactions')
            ->where('product_id', $product->id)
            ->selectRaw(
                "SUM(CASE WHEN type = 'out' AND transaction_date BETWEEN ? AND ? THEN quantity ELSE 0 END) AS current_sales,
                 SUM(CASE WHEN type = 'out' AND transaction_date BETWEEN ? AND ? THEN quantity ELSE 0 END) AS previous_sales,
                 SUM(CASE WHEN type = 'in' THEN quantity WHEN type = 'out' THEN -quantity ELSE 0 END) AS remaining",
                [$currentStart, $asOfDate, $previousStart, $previousEnd],
            )
            ->first();

        $currentSales = (int) ($stats->current_sales ?? 0);
        $previousSales = (int) ($stats->previous_sales ?? 0);
        $remaining = max(0, (int) ($stats->remaining ?? 0));

        $categoryLabel = DB::table('categories')
            ->where('id', $product->category_id)
            ->value('name');

        $cost = (float) $product->cost_price;
        $price = (float) $product->selling_price;

        return [
            'category_label' => (string) ($categoryLabel ?? ''),
            'weekly_sales_qty' => round($currentSales / 4, 4),
            'remaining_stock' => $remaining,
            'turnover_rate' => round($this->turnoverRate($currentSales, $remaining), 6),
            'demand_trend_pct' => round($this->demandTrend($currentSales, $previousSales), 2),
            'margin_pct' => round($price > 0 ? ($price - $cost) / $price * 100 : 0, 2),
        ];
    }

    public function derived(Product $product, ?CarbonInterface $asOf = null): array
    {
        $snapshot = $this->snapshot($product, $asOf);

        return array_intersect_key($snapshot, array_flip([
            'weekly_sales_qty',
            'turnover_rate',
            'demand_trend_pct',
        ]));
    }

    private function turnoverRate(int $currentSales, int $remaining): float
    {
        if ($remaining > 0) {
            return $currentSales / $remaining;
        }

        return $currentSales > 0 ? 1.0 : 0.0;
    }

    private function demandTrend(int $currentSales, int $previousSales): float
    {
        if ($previousSales <= 0) {
            return 0.0;
        }

        return ($currentSales - $previousSales) / $previousSales * 100;
    }
}
