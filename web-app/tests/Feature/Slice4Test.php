<?php

namespace Tests\Feature;

use App\Livewire\ModelTraining;
use App\Livewire\RestockPredictor;
use App\Livewire\TreeVisualizer;
use App\Models\Category;
use App\Models\Product;
use App\Models\RestockPrediction;
use App\Models\TrainingDataset;
use App\Models\User;
use App\Services\Cart\CartTrainingService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Livewire\Livewire;
use Tests\TestCase;

class Slice4Test extends TestCase
{
    use RefreshDatabase;

    public function test_slice4_routes_require_authentication(): void
    {
        foreach (['/products', '/datasets', '/models', '/tree', '/predict'] as $uri) {
            $this->get($uri)->assertRedirect(route('login'));
        }
    }

    public function test_slice4_pages_render_for_authenticated_user(): void
    {
        $this->actingAs(User::factory()->create());

        $this->get('/models')->assertOk()->assertSee('Model training');
        $this->get('/tree')->assertOk()->assertSee('Decision tree inspector');
        $this->get('/predict')->assertOk()->assertSee('Restock predictor');
    }

    public function test_model_training_persists_metrics_nodes_and_rules(): void
    {
        $this->actingAs(User::factory()->create());
        Http::preventStrayRequests();
        Http::fake(['*' => Http::response($this->trainingResponse(), 200)]);

        TrainingDataset::query()->create($this->datasetRow('train'));
        TrainingDataset::query()->create($this->datasetRow('test'));

        Livewire::test(ModelTraining::class)
            ->set('batchKey', 'batch_slice4')
            ->set('modelVersion', 'cart_slice4_test')
            ->call('trainFromBatch')
            ->assertHasNoErrors();

        $this->assertDatabaseHas('decision_models', [
            'model_version' => 'cart_slice4_test',
            'training_batch_key' => 'batch_slice4',
            'is_active' => true,
            'train_rows' => 1,
            'test_rows' => 1,
        ]);
        $this->assertDatabaseCount('decision_tree_nodes', 3);
        $this->assertDatabaseCount('decision_rules', 2);
        Http::assertSent(fn (Request $request): bool => str_contains($request->url(), '/api/v1/cart/train'));
    }

    public function test_tree_visualizer_reads_nodes_and_rules_with_readable_labels(): void
    {
        $this->actingAs(User::factory()->create());

        $model = app(CartTrainingService::class)->persistTrainingResult(
            'batch_slice4',
            $this->trainingPayload(),
            $this->trainingResponse(),
            ['activate' => true],
        );

        Livewire::test(TreeVisualizer::class)
            ->set('selectedModelId', (int) $model->id)
            ->assertSee('Penjualan mingguan')
            ->assertSee('Restock tinggi')
            ->assertSee('Penjualan mingguan <= 10');
    }

    public function test_predictor_applies_feature_overrides_and_updates_audit(): void
    {
        $this->actingAs(User::factory()->create());
        Http::preventStrayRequests();

        $model = app(CartTrainingService::class)->persistTrainingResult(
            'batch_slice4',
            $this->trainingPayload(),
            $this->trainingResponse(),
            ['activate' => true],
        );

        Http::fake([
            '*' => Http::response([
                'model_version' => $model->model_version,
                'prediction' => [
                    'predicted_label' => 'restock_tinggi',
                    'confidence' => 0.9,
                    'matched_node_key' => 1,
                    'matched_rule_id' => null,
                    'notes' => null,
                ],
                'matched_node_key' => 1,
            ], 200),
        ]);

        $category = Category::query()->create(['name' => 'Beverages', 'slug' => 'beverages']);
        $product = Product::query()->create([
            'category_id' => $category->id,
            'sku' => 'SKU-SLICE4',
            'name' => 'slice4 product',
            'unit' => 'pcs',
            'cost_price' => 60,
            'selling_price' => 100,
            'min_stock' => 10,
            'is_active' => true,
        ]);

        $component = Livewire::test(RestockPredictor::class)
            ->set('productId', (string) $product->id)
            ->set('modelVersion', $model->model_version)
            ->set('overrideCategoryLabel', 'Beverages')
            ->set('overrideWeeklySalesQty', '5')
            ->set('overrideRemainingStock', '2')
            ->set('overrideTurnoverRate', '2.5')
            ->set('overrideDemandTrendPct', '10')
            ->set('overrideMarginPct', '40')
            ->call('predict')
            ->assertHasNoErrors()
            ->assertSee('matched_rule_id')
            ->assertSee('Restock Tinggi');

        $prediction = RestockPrediction::query()->latest('predicted_at')->firstOrFail();
        $this->assertSame(5.0, (float) $prediction->features_snapshot_json['weekly_sales_qty']);
        $this->assertSame(2, (int) $prediction->features_snapshot_json['remaining_stock']);
        $this->assertSame(18, (int) $prediction->recommended_qty);
        $this->assertNotNull($prediction->matched_rule_id);

        $component->call('updateAudit', (int) $prediction->id, 'disetujui')->assertHasNoErrors();

        $notes = json_decode((string) $prediction->fresh()->notes, true);
        $this->assertSame('disetujui', $notes['status'] ?? null);
        Http::assertSent(fn (Request $request): bool => str_contains($request->url(), '/api/v1/cart/predict'));
    }

    private function trainingPayload(): array
    {
        return [
            'batch_key' => 'batch_slice4',
            'model_version' => 'cart_slice4_test',
            'criterion' => 'gini',
            'train_rows' => [$this->datasetRow('train')],
            'test_rows' => [$this->datasetRow('test')],
        ];
    }

    private function trainingResponse(): array
    {
        return [
            'model_version' => 'cart_slice4_test',
            'model' => [
                'model_version' => 'cart_slice4_test',
                'algorithm' => 'cart_gini',
                'criterion' => 'gini',
                'artifact_path' => 'artifacts/cart_slice4_test.joblib',
            ],
            'metrics' => [
                'train_rows' => 1,
                'test_rows' => 1,
                'accuracy' => 1.0,
                'precision_macro' => 1.0,
                'recall_macro' => 1.0,
                'f1_macro' => 1.0,
                'confusion_matrix' => [[1, 0], [0, 1]],
                'class_distribution' => ['restock_tinggi' => 1, 'stok_aman' => 1],
            ],
            'tree_nodes' => [
                [
                    'node_key' => 0,
                    'parent_node_key' => null,
                    'depth' => 0,
                    'is_leaf' => false,
                    'split_feature' => 'weekly_sales_qty',
                    'operator' => '<=',
                    'threshold_value' => 10,
                    'category_value' => null,
                    'predicted_label' => null,
                    'samples' => 2,
                    'gini' => 0.5,
                    'class_distribution' => ['restock_tinggi' => 1, 'stok_aman' => 1],
                ],
                [
                    'node_key' => 1,
                    'parent_node_key' => 0,
                    'depth' => 1,
                    'is_leaf' => true,
                    'split_feature' => null,
                    'operator' => null,
                    'threshold_value' => null,
                    'category_value' => null,
                    'predicted_label' => 'restock_tinggi',
                    'samples' => 1,
                    'gini' => 0,
                    'class_distribution' => ['restock_tinggi' => 1],
                ],
                [
                    'node_key' => 2,
                    'parent_node_key' => 0,
                    'depth' => 1,
                    'is_leaf' => true,
                    'split_feature' => null,
                    'operator' => null,
                    'threshold_value' => null,
                    'category_value' => null,
                    'predicted_label' => 'stok_aman',
                    'samples' => 1,
                    'gini' => 0,
                    'class_distribution' => ['stok_aman' => 1],
                ],
            ],
            'rules' => [
                [
                    'leaf_node_key' => 1,
                    'rule_order' => 1,
                    'conditions' => [['feature' => 'weekly_sales_qty', 'operator' => '<=', 'threshold' => 10]],
                    'predicted_label' => 'restock_tinggi',
                    'confidence' => 1.0,
                    'support_count' => 1,
                ],
                [
                    'leaf_node_key' => 2,
                    'rule_order' => 2,
                    'conditions' => [['feature' => 'weekly_sales_qty', 'operator' => '>', 'threshold' => 10]],
                    'predicted_label' => 'stok_aman',
                    'confidence' => 1.0,
                    'support_count' => 1,
                ],
            ],
        ];
    }

    private function datasetRow(string $split): array
    {
        return [
            'category_label' => 'Beverages',
            'weekly_sales_qty' => 8,
            'remaining_stock' => 12,
            'turnover_rate' => 0.67,
            'demand_trend_pct' => 5,
            'margin_pct' => 40,
            'restock_label' => 'restock_tinggi',
            'split_role' => $split,
            'batch_key' => 'batch_slice4',
        ];
    }
}
