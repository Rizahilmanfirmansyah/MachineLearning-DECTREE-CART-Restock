<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'decision_model_id',
    'product_id',
    'matched_rule_id',
    'predicted_label',
    'confidence',
    'features_snapshot_json',
    'recommended_qty',
    'source',
    'notes',
    'predicted_at',
])]
class RestockPrediction extends Model
{
    use HasFactory;

    protected function casts(): array
    {
        return [
            'confidence' => 'decimal:6',
            'features_snapshot_json' => 'array',
            'recommended_qty' => 'integer',
            'predicted_at' => 'datetime',
        ];
    }

    public function decisionModel(): BelongsTo
    {
        return $this->belongsTo(DecisionModel::class);
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function matchedRule(): BelongsTo
    {
        return $this->belongsTo(DecisionRule::class, 'matched_rule_id');
    }
}
