<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'decision_model_id',
    'leaf_node_id',
    'rule_order',
    'conditions_json',
    'predicted_label',
    'confidence',
    'support_count',
    'rule_text',
    'is_active',
])]
class DecisionRule extends Model
{
    use HasFactory;

    protected function casts(): array
    {
        return [
            'rule_order' => 'integer',
            'conditions_json' => 'array',
            'confidence' => 'decimal:6',
            'support_count' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    public function decisionModel(): BelongsTo
    {
        return $this->belongsTo(DecisionModel::class);
    }

    public function leafNode(): BelongsTo
    {
        return $this->belongsTo(DecisionTreeNode::class, 'leaf_node_id');
    }

    public function predictions(): HasMany
    {
        return $this->hasMany(RestockPrediction::class, 'matched_rule_id');
    }
}
