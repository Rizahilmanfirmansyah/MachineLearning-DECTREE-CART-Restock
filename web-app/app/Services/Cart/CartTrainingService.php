<?php

namespace App\Services\Cart;

use App\Models\DecisionModel;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use InvalidArgumentException;

class CartTrainingService
{
    public function __construct(private readonly CartMlClient $client) {}

    public function train(string $batchKey, array $options = [], ?string $requestId = null): DecisionModel
    {
        $rows = DB::table('training_datasets')
            ->where('batch_key', $batchKey)
            ->orderBy('id')
            ->get();

        $trainRows = $rows->where('split_role', 'train')->values();
        $testRows = $rows->where('split_role', 'test')->values();

        if ($trainRows->isEmpty() || $testRows->isEmpty()) {
            throw new InvalidArgumentException('Training dataset batch must contain both train and test rows.');
        }

        $payload = [
            'batch_key' => $batchKey,
            'model_version' => $options['model_version'] ?? $this->makeModelVersion($batchKey),
            'criterion' => 'gini',
            'max_depth' => $options['max_depth'] ?? null,
            'min_samples_leaf' => $options['min_samples_leaf'] ?? 1,
            'train_rows' => $trainRows->map(fn ($row) => $this->mapDatasetRow($row))->all(),
            'test_rows' => $testRows->map(fn ($row) => $this->mapDatasetRow($row))->all(),
        ];

        $response = $this->client->train($payload, $requestId);

        return $this->persistTrainingResult($batchKey, $payload, $response, $options);
    }

    public function trainFromBatch(string $batchKey, array $options = [], ?string $requestId = null): DecisionModel
    {
        return $this->train($batchKey, $options, $requestId);
    }

    public function persistTrainingResult(string $batchKey, array $payload, array $response, array $options = []): DecisionModel
    {
        $modelData = is_array($response['model'] ?? null) ? $response['model'] : [];
        $metrics = is_array($response['metrics'] ?? null) ? $response['metrics'] : [];
        $nodes = is_array($response['tree_nodes'] ?? null) ? $response['tree_nodes'] : (is_array($response['nodes'] ?? null) ? $response['nodes'] : []);
        $rules = is_array($response['rules'] ?? null) ? $response['rules'] : [];

        if (empty($nodes)) {
            throw new InvalidArgumentException('ML training response missing tree_nodes.');
        }

        $modelVersion = $modelData['model_version'] ?? $payload['model_version'] ?? $this->makeModelVersion($batchKey);
        $trainedAt = isset($modelData['trained_at']) ? Carbon::parse($modelData['trained_at']) : now();

        return DB::transaction(function () use ($batchKey, $payload, $modelData, $metrics, $nodes, $rules, $modelVersion, $trainedAt, $options) {
            $shouldActivate = (bool) ($options['activate'] ?? true);
            if ($shouldActivate) {
                DB::table('decision_models')->where('is_active', true)->update(['is_active' => false, 'updated_at' => now()]);
            }

            $model = DecisionModel::query()->create([
                'model_version' => $modelVersion,
                'algorithm' => $modelData['algorithm'] ?? 'cart_gini',
                'criterion' => $modelData['criterion'] ?? ($payload['criterion'] ?? 'gini'),
                'max_depth' => $modelData['max_depth'] ?? $payload['max_depth'] ?? null,
                'min_samples_leaf' => $modelData['min_samples_leaf'] ?? $payload['min_samples_leaf'] ?? 1,
                'train_rows' => $metrics['train_rows'] ?? count($payload['train_rows'] ?? []),
                'test_rows' => $metrics['test_rows'] ?? count($payload['test_rows'] ?? []),
                'accuracy' => $metrics['accuracy'] ?? null,
                'precision_macro' => $metrics['precision_macro'] ?? null,
                'recall_macro' => $metrics['recall_macro'] ?? null,
                'f1_macro' => $metrics['f1_macro'] ?? null,
                'confusion_matrix_json' => $metrics['confusion_matrix'] ?? ($metrics['confusion_matrix_json'] ?? null),
                'class_distribution_json' => $metrics['class_distribution'] ?? ($metrics['class_distribution_json'] ?? null),
                'artifact_path' => $modelData['artifact_path'] ?? null,
                'training_batch_key' => $batchKey,
                'is_active' => $shouldActivate,
                'trained_at' => $trainedAt,
                'notes' => $options['notes'] ?? ($modelData['notes'] ?? null),
            ]);

            $nodeIdByKey = $this->insertNodes($model->id, $nodes);
            $this->insertRules($model->id, $rules, $nodeIdByKey);

            return $model->fresh(['nodes', 'rules']);
        });
    }

    private function insertNodes(int $modelId, array $nodes): array
    {
        $normalized = collect($nodes)->map(function ($node) {
            if (! is_array($node)) {
                throw new InvalidArgumentException('Each tree node must be an array.');
            }

            $nodeKey = $node['node_key'] ?? $node['key'] ?? null;
            if ($nodeKey === null) {
                throw new InvalidArgumentException('Each tree node must have node_key or key.');
            }

            $parentKey = $node['parent_node_key'] ?? $node['parent_key'] ?? null;

            return [
                'node_key' => (int) $nodeKey,
                'parent_node_key' => $parentKey !== null ? (int) $parentKey : null,
                'depth' => (int) ($node['depth'] ?? 0),
                'is_leaf' => (bool) ($node['is_leaf'] ?? false),
                'split_feature' => $node['split_feature'] ?? null,
                'operator' => $node['operator'] ?? null,
                'threshold_value' => $node['threshold_value'] ?? null,
                'category_value' => $node['category_value'] ?? null,
                'predicted_label' => $node['predicted_label'] ?? null,
                'samples' => (int) ($node['samples'] ?? 0),
                'gini' => $node['gini'] ?? null,
                'class_distribution_json' => $node['class_distribution'] ?? ($node['class_distribution_json'] ?? null),
            ];
        })->sortBy([['depth', 'asc'], ['node_key', 'asc']])->values();

        $now = now();
        $nodeIdByKey = [];

        foreach ($normalized->groupBy('depth') as $depthNodes) {
            $rows = [];
            foreach ($depthNodes as $node) {
                $rows[] = [
                    'decision_model_id' => $modelId,
                    'node_key' => $node['node_key'],
                    'parent_node_key' => $node['parent_node_key'],
                    'depth' => $node['depth'],
                    'is_leaf' => $node['is_leaf'],
                    'split_feature' => $node['split_feature'],
                    'operator' => $node['operator'],
                    'threshold_value' => $node['threshold_value'],
                    'category_value' => $node['category_value'],
                    'predicted_label' => $node['predicted_label'],
                    'samples' => $node['samples'],
                    'gini' => $node['gini'],
                    'class_distribution_json' => $this->encodeJson($node['class_distribution_json']),
                    'created_at' => $now,
                    'updated_at' => $now,
                ];
            }

            DB::table('decision_tree_nodes')->insert($rows);

            $inserted = DB::table('decision_tree_nodes')
                ->where('decision_model_id', $modelId)
                ->whereIn('node_key', $depthNodes->pluck('node_key')->all())
                ->get(['id', 'node_key']);

            foreach ($inserted as $row) {
                $nodeIdByKey[(int) $row->node_key] = (int) $row->id;
            }
        }

        return $nodeIdByKey;
    }

    private function insertRules(int $modelId, array $rules, array $nodeIdByKey): void
    {
        if (empty($rules)) {
            return;
        }

        $now = now();
        $rows = [];
        foreach (array_values($rules) as $index => $rule) {
            if (! is_array($rule)) {
                continue;
            }

            $leafNodeKey = $rule['leaf_node_key'] ?? $rule['leaf_key'] ?? null;
            $leafNodeId = $leafNodeKey !== null ? ($nodeIdByKey[(int) $leafNodeKey] ?? null) : null;
            if ($leafNodeId === null) {
                throw new InvalidArgumentException('Rule references unknown leaf node key: '.($leafNodeKey ?? 'null'));
            }

            $rows[] = [
                'decision_model_id' => $modelId,
                'leaf_node_id' => $leafNodeId,
                'rule_order' => (int) ($rule['rule_order'] ?? ($index + 1)),
                'conditions_json' => $this->encodeJson($rule['conditions'] ?? ($rule['conditions_json'] ?? [])) ?? '[]',
                'predicted_label' => (string) ($rule['predicted_label'] ?? 'stok_aman'),
                'confidence' => $rule['confidence'] ?? null,
                'support_count' => (int) ($rule['support_count'] ?? $rule['samples'] ?? 0),
                'rule_text' => $rule['rule_text'] ?? null,
                'is_active' => (bool) ($rule['is_active'] ?? true),
                'created_at' => $now,
                'updated_at' => $now,
            ];
        }

        if (! empty($rows)) {
            DB::table('decision_rules')->insert($rows);
        }
    }

    private function mapDatasetRow(object $row): array
    {
        return [
            'category_label' => (string) $row->category_label,
            'weekly_sales_qty' => (int) $row->weekly_sales_qty,
            'remaining_stock' => (int) $row->remaining_stock,
            'turnover_rate' => (float) $row->turnover_rate,
            'demand_trend_pct' => (float) $row->demand_trend_pct,
            'margin_pct' => (float) $row->margin_pct,
            'restock_label' => (string) $row->restock_label,
        ];
    }

    private function makeModelVersion(string $batchKey): string
    {
        return 'cart_'.Str::slug($batchKey, '_').'_'.now()->format('Ymd_His');
    }

    private function encodeJson(mixed $value): ?string
    {
        if ($value === null) {
            return null;
        }

        return json_encode($value, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    }
}
