<?php

namespace App\Services\Cart;

use App\Models\DecisionModel;
use App\Models\DecisionRule;
use App\Models\Product;
use App\Models\RestockPrediction;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use InvalidArgumentException;
use RuntimeException;
use Throwable;

class CartPredictionService
{
    private const FEATURES = [
        'weekly_sales_qty',
        'remaining_stock',
        'turnover_rate',
        'demand_trend_pct',
        'margin_pct',
    ];

    private readonly ProductFeatureService $featureService;

    public function __construct(private readonly CartMlClient $client, ?ProductFeatureService $featureService = null)
    {
        $this->featureService = $featureService ?? app(ProductFeatureService::class);
    }

    public function predictForProduct(
        Product $product,
        ?DecisionModel $model = null,
        ?string $requestId = null,
        array $featureOverrides = [],
    ): RestockPrediction {
        $model ??= DecisionModel::query()->where('is_active', true)->latest('trained_at')->first();
        if (! $model) {
            throw new InvalidArgumentException('No active decision model is available.');
        }

        $features = array_replace(
            $this->snapshot($this->featureService->snapshot($product)),
            $this->normalizeOverrides($featureOverrides),
        );

        try {
            $response = $this->client->predict([
                'model_version' => $model->model_version,
                'features' => $features,
            ], $requestId);

            $result = $this->parsePrediction($response);
            $ruleId = $result['matched_rule_id'] ?? null;
            if ($ruleId !== null && ! DecisionRule::query()->where('id', $ruleId)->where('decision_model_id', $model->id)->exists()) {
                $ruleId = null;
            }
            if ($ruleId === null) {
                $ruleId = $this->matchActiveRule($model, $features)?->id;
            }

            $source = 'ml';
        } catch (Throwable $exception) {
            Log::warning('CART ML prediction failed; using local tree traversal.', [
                'model_id' => $model->id,
                'product_id' => $product->id,
                'error' => $exception->getMessage(),
            ]);

            $result = $this->traverseLocalTree($model, $features);
            $ruleId = $result['matched_rule_id'] ?? null;
            $source = 'fallback';
        }

        return RestockPrediction::query()->create([
            'decision_model_id' => $model->id,
            'product_id' => $product->id,
            'matched_rule_id' => $ruleId,
            'predicted_label' => $result['predicted_label'],
            'confidence' => $result['confidence'] ?? null,
            'features_snapshot_json' => $features,
            'recommended_qty' => $this->recommendedQty($result['predicted_label'], $features),
            'source' => $source,
            'notes' => $result['notes'] ?? null,
            'predicted_at' => now(),
        ]);
    }

    public function traverseLocalTree(DecisionModel $model, array $features): array
    {
        $nodes = DB::table('decision_tree_nodes')
            ->where('decision_model_id', $model->id)
            ->orderBy('depth')
            ->orderBy('node_key')
            ->get()
            ->map(fn ($node) => (array) $node)
            ->all();

        if (empty($nodes)) {
            throw new RuntimeException('Decision model has no nodes for local traversal.');
        }

        $childrenByParent = [];
        foreach ($nodes as $node) {
            if ($node['parent_node_key'] !== null) {
                $childrenByParent[(int) $node['parent_node_key']][] = $node;
            }
        }

        $roots = array_values(array_filter($nodes, fn ($node) => $node['parent_node_key'] === null));
        if (empty($roots)) {
            throw new RuntimeException('Decision model has no root node for local traversal.');
        }

        $rule = null;
        $label = null;
        $confidence = null;

        $walk = function (array $node) use (&$walk, $childrenByParent, $features, &$rule, &$label, &$confidence): void {
            if ($label !== null) {
                return;
            }

            if ((bool) $node['is_leaf']) {
                $label = $node['predicted_label'];
                $rule = $this->matchRuleForNode($node);
                if ($node['class_distribution_json'] !== null) {
                    $distribution = is_array($node['class_distribution_json'])
                        ? $node['class_distribution_json']
                        : json_decode((string) $node['class_distribution_json'], true);
                    if (is_array($distribution)) {
                        $confidence = $this->confidenceFromDistribution($distribution, $label);
                    }
                }

                return;
            }

            $child = $this->matchingChild($node, $childrenByParent[(int) $node['node_key']] ?? [], $features);
            if ($child !== null) {
                $walk($child);
            }
        };

        foreach ($roots as $root) {
            $walk($root);
            if ($label !== null) {
                break;
            }
        }

        if (! $label) {
            $rule = $this->matchActiveRule($model, $features);
            $label = $rule?->predicted_label;
        }

        if (! $label) {
            throw new RuntimeException('No local tree path or rule matched the feature snapshot.');
        }

        return [
            'predicted_label' => (string) $label,
            'confidence' => $confidence,
            'matched_rule_id' => $rule?->id,
        ];
    }

    private function snapshot(array $features): array
    {
        return array_intersect_key($features, array_flip([...self::FEATURES, 'category_label']));
    }

    private function normalizeOverrides(array $overrides): array
    {
        $normalized = [];

        foreach ([...self::FEATURES, 'category_label'] as $key) {
            if (! array_key_exists($key, $overrides) || $overrides[$key] === '' || $overrides[$key] === null) {
                continue;
            }

            $value = $overrides[$key];
            if ($key === 'category_label') {
                $normalized[$key] = (string) $value;

                continue;
            }

            if (is_numeric($value)) {
                $normalized[$key] = round((float) $value, 6);
            }
        }

        return $normalized;
    }

    private function parsePrediction(array $response): array
    {
        $result = is_array($response['prediction'] ?? null) ? $response['prediction'] : $response;
        $label = $result['predicted_label'] ?? $result['label'] ?? null;
        if (! in_array($label, ['restock_tinggi', 'stok_aman', 'kurangi_order'], true)) {
            throw new RuntimeException('ML prediction response missing valid predicted_label.');
        }

        return [
            'predicted_label' => $label,
            'confidence' => $result['confidence'] ?? null,
            'matched_rule_id' => $result['matched_rule_id'] ?? ($result['rule_id'] ?? null),
            'notes' => $result['notes'] ?? null,
        ];
    }

    private function matchingChild(array $node, array $children, array $features): ?array
    {
        $feature = (string) ($node['split_feature'] ?? '');
        if ($feature === '' || ! array_key_exists($feature, $features)) {
            return null;
        }

        $value = $features[$feature];
        foreach ($children as $child) {
            $condition = [
                'operator' => $child['operator'] ?? $node['operator'] ?? '<=',
                'threshold' => $child['threshold_value'] ?? $node['threshold_value'] ?? null,
                'category_value' => $child['category_value'] ?? $node['category_value'] ?? null,
            ];

            if ($this->conditionMatches($condition, $value)) {
                return $child;
            }
        }

        return null;
    }

    private function matchRuleForNode(array $node): ?DecisionRule
    {
        if (! (bool) ($node['is_leaf'] ?? false)) {
            return null;
        }

        return DecisionRule::query()
            ->where('decision_model_id', $node['decision_model_id'])
            ->where('leaf_node_id', $node['id'])
            ->where('is_active', true)
            ->orderBy('rule_order')
            ->first();
    }

    private function matchActiveRule(DecisionModel $model, array $features): ?DecisionRule
    {
        return DecisionRule::query()
            ->where('decision_model_id', $model->id)
            ->where('is_active', true)
            ->orderBy('rule_order')
            ->get()
            ->first(fn (DecisionRule $rule) => $this->conditionsMatch((array) ($rule->conditions_json ?? []), $features));
    }

    private function conditionsMatch(array $conditions, array $features): bool
    {
        if (empty($conditions)) {
            return false;
        }

        foreach ($conditions as $condition) {
            if (! is_array($condition)) {
                return false;
            }

            $feature = (string) ($condition['feature'] ?? $condition['field'] ?? '');
            if ($feature === '' || ! array_key_exists($feature, $features)) {
                return false;
            }

            if (! $this->conditionMatches($condition, $features[$feature])) {
                return false;
            }
        }

        return true;
    }

    private function conditionMatches(array $condition, mixed $actual): bool
    {
        $operator = strtolower((string) ($condition['operator'] ?? '<='));
        $category = $condition['category_value'] ?? $condition['category'] ?? null;
        $threshold = $condition['threshold'] ?? $condition['threshold_value'] ?? ($category === null ? ($condition['value'] ?? null) : null);

        if (in_array($operator, ['=', '==', 'eq', 'in', '!=', '<>', 'neq'], true)) {
            if (is_array($category)) {
                $matched = in_array($actual, $category, true);
            } elseif ($category !== null) {
                $matched = (string) $actual === (string) $category;
            } else {
                $matched = (string) $actual === (string) $threshold;
            }

            return in_array($operator, ['!=', '<>', 'neq'], true) ? ! $matched : $matched;
        }

        $threshold = is_numeric($threshold) ? (float) $threshold : 0.0;
        $actual = is_numeric($actual) ? (float) $actual : 0.0;

        return match ($operator) {
            '<' => $actual < $threshold,
            '<=' => $actual <= $threshold,
            '>' => $actual > $threshold,
            '>=' => $actual >= $threshold,
            default => false,
        };
    }

    private function confidenceFromDistribution(array $distribution, ?string $label): ?float
    {
        if ($label === null) {
            return null;
        }

        $total = array_sum(array_map(fn ($value) => is_numeric($value) ? (float) $value : 0, $distribution));
        $count = $distribution[$label] ?? null;

        return $total > 0 && is_numeric($count) ? round((float) $count / $total, 6) : null;
    }

    private function recommendedQty(string $label, array $features): ?int
    {
        $weekly = max(0, (float) ($features['weekly_sales_qty'] ?? 0));
        $stock = max(0, (float) ($features['remaining_stock'] ?? 0));

        return match ($label) {
            'restock_tinggi' => max(0, (int) round($weekly * 4 - $stock)),
            'kurangi_order' => 0,
            default => max(0, (int) round($weekly * 2 - $stock)),
        };
    }
}
