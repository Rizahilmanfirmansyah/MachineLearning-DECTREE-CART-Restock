<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class TrainingDatasetSeeder extends Seeder
{
    private const BATCH_KEY = 'gudang_v1';

    public function run(): void
    {
        DB::table('training_datasets')->where('batch_key', self::BATCH_KEY)->delete();

        DB::table('training_datasets')->insert($this->rows());
    }

    private function rows(): array
    {
        $samples = [
            ['Bahan Pokok', 120, 10, 12.0000, 25.00, 20.00, 'restock_tinggi', 'train'],
            ['Bahan Pokok', 95, 18, 5.2778, 15.00, 18.00, 'restock_tinggi', 'train'],
            ['Minuman', 40, 80, 0.5000, -5.00, 30.00, 'stok_aman', 'train'],
            ['Minuman', 55, 100, 0.5500, 4.00, 25.00, 'stok_aman', 'train'],
            ['Snack', 12, 150, 0.0800, -30.00, 15.00, 'kurangi_order', 'train'],
            ['Snack', 8, 120, 0.0667, -20.00, 12.00, 'kurangi_order', 'train'],
            ['Bahan Pokok', 110, 12, 9.1667, 22.00, 19.00, 'restock_tinggi', 'test'],
            ['Minuman', 60, 90, 0.6667, 10.00, 28.00, 'stok_aman', 'test'],
            ['Snack', 10, 140, 0.0714, -25.00, 14.00, 'kurangi_order', 'test'],
        ];

        $now = now();
        $rows = [];
        foreach ($samples as $index => $sample) {
            [$categoryLabel, $weeklySales, $remainingStock, $turnover, $trend, $margin, $label, $split] = $sample;

            $rows[] = [
                'product_id' => null,
                'category_label' => $categoryLabel,
                'weekly_sales_qty' => $weeklySales,
                'remaining_stock' => $remainingStock,
                'turnover_rate' => $turnover,
                'demand_trend_pct' => $trend,
                'margin_pct' => $margin,
                'restock_label' => $label,
                'split_role' => $split,
                'batch_key' => self::BATCH_KEY,
                'source_period_start' => now()->subWeeks(4)->toDateString(),
                'source_period_end' => now()->toDateString(),
                'notes' => 'Seed row '.($index + 1),
                'created_at' => $now,
                'updated_at' => $now,
            ];
        }

        return $rows;
    }
}
