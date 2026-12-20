<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Product;
use App\Models\StockTransaction;
use App\Models\User;
use App\Services\Cart\ProductFeatureService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Tests\TestCase;

class Slice3Test extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->actingAs(User::factory()->create());
    }

    public function test_product_page_renders_derived_features(): void
    {
        $category = Category::query()->create(['name' => 'Beverages', 'slug' => 'beverages']);
        $product = Product::query()->create([
            'category_id' => $category->id,
            'sku' => 'SKU-SLICE3',
            'name' => 'slice product',
            'unit' => 'pcs',
            'cost_price' => 60,
            'selling_price' => 100,
            'min_stock' => 10,
            'is_active' => true,
        ]);

        StockTransaction::query()->create([
            'product_id' => $product->id,
            'type' => 'in',
            'quantity' => 100,
            'transaction_date' => now()->subDays(30),
        ]);
        StockTransaction::query()->create([
            'product_id' => $product->id,
            'type' => 'out',
            'quantity' => 40,
            'transaction_date' => now()->subDays(7),
        ]);

        $features = app(ProductFeatureService::class)->snapshot($product);

        $this->assertSame('Beverages', $features['category_label']);
        $this->assertEquals(10, $features['weekly_sales_qty']);
        $this->assertSame(60, $features['remaining_stock']);
        $this->assertEquals(0.666667, $features['turnover_rate']);
        $this->assertEquals(40, $features['margin_pct']);

        $this->get('/products')
            ->assertOk()
            ->assertSee('SKU-SLICE3')
            ->assertSee('Beverages');
    }

    public function test_dataset_page_renders_and_csv_import_maps_aliases(): void
    {
        $this->get('/datasets')->assertOk()->assertSee('Training datasets');

        $csv = implode("\n", [
            'category_label,weekly_sales_qty,remaining_stock,turnover_rate,demand_trend_pct,margin_pct,restock_label,split_usage,batch_code',
            'Beverages,12,30,0.4,10,35,restock_tinggi,train,batch_slice3',
        ]);

        $this->post('/datasets/import', [
            'csv_file' => UploadedFile::fake()->createWithContent('rows.csv', $csv),
        ])->assertRedirect();

        $this->assertDatabaseHas('training_datasets', [
            'category_label' => 'Beverages',
            'restock_label' => 'restock_tinggi',
            'split_role' => 'train',
            'batch_key' => 'batch_slice3',
        ]);

        $this->get('/datasets')
            ->assertOk()
            ->assertSee('batch_slice3')
            ->assertSee('restock_tinggi');
    }
}
