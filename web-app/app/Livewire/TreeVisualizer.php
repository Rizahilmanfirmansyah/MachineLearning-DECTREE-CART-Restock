<?php

namespace App\Livewire;

use App\Models\DecisionModel;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Computed;
use Livewire\Component;

class TreeVisualizer extends Component
{
    private const FEATURE_LABELS = [
        'category_label' => 'Kategori',
        'weekly_sales_qty' => 'Penjualan mingguan',
        'remaining_stock' => 'Stok tersisa',
        'turnover_rate' => 'Turnover',
        'demand_trend_pct' => 'Tren permintaan (%)',
        'margin_pct' => 'Margin (%)',
    ];

    private const LABEL_LABELS = [
        'restock_tinggi' => 'Restock tinggi',
        'stok_aman' => 'Stok aman',
        'kurangi_order' => 'Kurangi order',
    ];

    public int $selectedModelId = 0;

    public function mount(): void
    {
        $this->selectedModelId = (int) (DecisionModel::query()->where('is_active', true)->latest('trained_at')->value('id')
            ?? DecisionModel::query()->latest('trained_at')->value('id')
            ?? 0);
    }

    #[Computed]
    public function modelOptions(): array
    {
        return DecisionModel::query()
            ->select('id', 'model_version', 'is_active')
            ->orderByDesc('trained_at')
            ->limit(25)
            ->get()
            ->map(fn (DecisionModel $model): array => [
                'id' => (int) $model->id,
                'model_version' => $model->model_version.($model->is_active ? ' (active)' : ''),
            ])
            ->all();
    }

    #[Computed]
    public function selectedModel(): ?array
    {
        if ($this->selectedModelId <= 0) {
            return null;
        }

        $model = DecisionModel::query()->select('id', 'model_version', 'is_active')->find($this->selectedModelId);

        return $model ? [
            'id' => (int) $model->id,
            'model_version' => $model->model_version,
            'is_active' => (bool) $model->is_active,
        ] : null;
    }

    #[Computed]
    public function featureLabels(): array
    {
        return self::FEATURE_LABELS;
    }

    #[Computed]
    public function nodes(): array
    {
        if ($this->selectedModelId <= 0) {
            return [];
        }

        $records = DB::table('decision_tree_nodes')
            ->where('decision_model_id', $this->selectedModelId)
            ->orderBy('depth')
            ->orderBy('node_key')
            ->get();

        $childrenByParent = [];
        foreach ($records as $record) {
            if ($record->parent_node_key !== null) {
                $childrenByParent[(int) $record->parent_node_key][] = (int) $record->node_key;
            }
        }

        return $records->map(function ($node) use ($childrenByParent): array {
            $nodeKey = (int) $node->node_key;

            return [
                'node_key' => $nodeKey,
                'parent_node_key' => $node->parent_node_key === null ? null : (int) $node->parent_node_key,
                'depth' => (int) $node->depth,
                'is_leaf' => (bool) $node->is_leaf,
                'description' => $this->nodeDescription($node),
                'samples' => (int) $node->samples,
                'gini' => $node->gini === null ? null : (float) $node->gini,
                'distribution' => $this->formatDistribution($node->class_distribution_json),
                'children' => $childrenByParent[$nodeKey] ?? [],
            ];
        })->all();
    }

    #[Computed]
    public function rules(): array
    {
        if ($this->selectedModelId <= 0) {
            return [];
        }

        return DB::table('decision_rules')
            ->where('decision_model_id', $this->selectedModelId)
            ->orderBy('rule_order')
            ->get()
            ->map(function ($rule): array {
                $conditions = $this->decodeJson($rule->conditions_json);
                $parts = array_map(fn ($condition): string => $this->formatCondition($condition), $conditions);

                return [
                    'id' => (int) $rule->id,
                    'rule_order' => (int) $rule->rule_order,
                    'conditions_text' => $parts === [] ? '(root)' : implode(' AND ', $parts),
                    'predicted_label' => $this->labelLabel((string) $rule->predicted_label),
                    'confidence' => $rule->confidence === null ? null : (float) $rule->confidence,
                    'support_count' => (int) $rule->support_count,
                    'is_active' => (bool) $rule->is_active,
                ];
            })
            ->all();
    }

    public function updatedSelectedModelId(): void
    {
        unset($this->selectedModel, $this->nodes, $this->rules);
    }

    public function render()
    {
        return view('livewire.tree-visualizer');
    }

    private function nodeDescription(object $node): string
    {
        if ((bool) $node->is_leaf) {
            return 'Prediksi: '.$this->labelLabel((string) $node->predicted_label);
        }

        $value = $node->category_value !== null && $node->category_value !== ''
            ? (string) $node->category_value
            : $this->formatNumber($node->threshold_value);

        return $this->featureLabel((string) $node->split_feature).' '.$this->operatorLabel((string) $node->operator).' '.$value;
    }

    private function formatCondition(mixed $condition): string
    {
        if (! is_array($condition)) {
            return '';
        }

        $feature = $this->featureLabel((string) ($condition['feature'] ?? $condition['field'] ?? ''));
        $category = $condition['category_value'] ?? $condition['category'] ?? null;
        $threshold = $condition['threshold'] ?? $condition['threshold_value'] ?? ($category === null ? ($condition['value'] ?? null) : null);
        $value = is_array($category)
            ? implode(', ', array_map('strval', $category))
            : (string) ($category ?? $this->formatNumber($threshold));

        return $feature.' '.$this->operatorLabel((string) ($condition['operator'] ?? '<=')).' '.$value;
    }

    private function formatDistribution(mixed $raw): string
    {
        $distribution = $this->decodeJson($raw);
        $parts = [];

        foreach ($distribution as $label => $count) {
            $parts[] = $this->labelLabel((string) $label).': '.$count;
        }

        return $parts === [] ? '-' : implode(', ', $parts);
    }

    private function decodeJson(mixed $raw): array
    {
        if (is_array($raw)) {
            return $raw;
        }

        if (! is_string($raw) || $raw === '') {
            return [];
        }

        $decoded = json_decode($raw, true);

        return is_array($decoded) ? $decoded : [];
    }

    private function featureLabel(string $feature): string
    {
        return self::FEATURE_LABELS[$feature] ?? $feature;
    }

    private function labelLabel(string $label): string
    {
        return self::LABEL_LABELS[$label] ?? $label;
    }

    private function operatorLabel(string $operator): string
    {
        return match ($operator) {
            '==' => '=',
            default => $operator !== '' ? $operator : '<=',
        };
    }

    private function formatNumber(mixed $value): string
    {
        if ($value === null || $value === '') {
            return '';
        }

        return rtrim(rtrim(number_format((float) $value, 6, '.', ''), '0'), '.');
    }
}
