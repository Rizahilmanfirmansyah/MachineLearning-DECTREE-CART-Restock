<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

#[Fillable([
    'decision_model_id',
    'node_key',
    'parent_node_key',
    'depth',
    'is_leaf',
    'split_feature',
    'operator',
    'threshold_value',
    'category_value',
    'predicted_label',
    'samples',
    'gini',
    'class_distribution_json',
])]
class DecisionTreeNode extends Model
{
    use HasFactory;

    protected function casts(): array
    {
        return [
            'node_key' => 'integer',
            'parent_node_key' => 'integer',
            'depth' => 'integer',
            'is_leaf' => 'boolean',
            'threshold_value' => 'decimal:6',
            'samples' => 'integer',
            'gini' => 'decimal:8',
            'class_distribution_json' => 'array',
        ];
    }

    public function decisionModel(): BelongsTo
    {
        return $this->belongsTo(DecisionModel::class);
    }

    public function rule(): HasOne
    {
        return $this->hasOne(DecisionRule::class, 'leaf_node_id');
    }
}
