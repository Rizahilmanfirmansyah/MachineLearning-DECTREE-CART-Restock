<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Product;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class CategoryProductSeeder extends Seeder
{
    use WithoutModelEvents;

    private const CATEGORIES = [
        ['name' => 'Bahan Pokok', 'slug' => 'bahan-pokok', 'description' => 'Kebutuhan pokok harian'],
        ['name' => 'Minuman', 'slug' => 'minuman', 'description' => 'Minuman kemasan dan siap minum'],
        ['name' => 'Snack', 'slug' => 'snack', 'description' => 'Camilan ringan kemasan'],
    ];

    private const PRODUCTS = [
        ['category_slug' => 'bahan-pokok', 'sku' => 'BP-001', 'name' => 'Beras Premium 5 kg', 'unit' => 'karung', 'cost_price' => 62000, 'selling_price' => 72000, 'min_stock' => 10],
        ['category_slug' => 'bahan-pokok', 'sku' => 'BP-002', 'name' => 'Minyak Goreng 1 L', 'unit' => 'botol', 'cost_price' => 15000, 'selling_price' => 18000, 'min_stock' => 20],
        ['category_slug' => 'bahan-pokok', 'sku' => 'BP-003', 'name' => 'Gula Pasir 1 kg', 'unit' => 'pak', 'cost_price' => 12000, 'selling_price' => 14500, 'min_stock' => 15],
        ['category_slug' => 'minuman', 'sku' => 'MN-001', 'name' => 'Air Mineral 600 ml', 'unit' => 'botol', 'cost_price' => 3000, 'selling_price' => 5000, 'min_stock' => 48],
        ['category_slug' => 'minuman', 'sku' => 'MN-002', 'name' => 'Teh Botol 350 ml', 'unit' => 'botol', 'cost_price' => 4500, 'selling_price' => 6500, 'min_stock' => 36],
        ['category_slug' => 'minuman', 'sku' => 'MN-003', 'name' => 'Kopi Susu 250 ml', 'unit' => 'kaleng', 'cost_price' => 7000, 'selling_price' => 10000, 'min_stock' => 24],
        ['category_slug' => 'snack', 'sku' => 'SN-001', 'name' => 'Keripik Kentang 68 g', 'unit' => 'pak', 'cost_price' => 9000, 'selling_price' => 13000, 'min_stock' => 20],
        ['category_slug' => 'snack', 'sku' => 'SN-002', 'name' => 'Biskuit Roma 100 g', 'unit' => 'pak', 'cost_price' => 8000, 'selling_price' => 11000, 'min_stock' => 24],
        ['category_slug' => 'snack', 'sku' => 'SN-003', 'name' => 'Kacang Goreng 100 g', 'unit' => 'pak', 'cost_price' => 11000, 'selling_price' => 15000, 'min_stock' => 18],
    ];

    public function run(): void
    {
        $categories = [];

        foreach (self::CATEGORIES as $category) {
            $categories[$category['slug']] = Category::query()->updateOrCreate(
                ['slug' => $category['slug']],
                [
                    'name' => $category['name'],
                    'description' => $category['description'],
                ],
            );
        }

        foreach (self::PRODUCTS as $product) {
            Product::query()->updateOrCreate(
                ['sku' => $product['sku']],
                [
                    'category_id' => $categories[$product['category_slug']]->id,
                    'name' => $product['name'],
                    'unit' => $product['unit'],
                    'cost_price' => $product['cost_price'],
                    'selling_price' => $product['selling_price'],
                    'min_stock' => $product['min_stock'],
                    'is_active' => true,
                ],
            );
        }
    }
}
