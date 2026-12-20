<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'model_version',
    'algorithm',
    'criterion',
    'max_depth',
    'min_samples_leaf',
    'train_rows',
    'test_rows',
    'accuracy',
    'precision_macro',
    'recall_macro',
    'f1_macro',
    'confusion_matrix_json',
    'class_distribution_json',
    'artifact_path',
    'training_batch_key',
    'is_active',
    'trained_at',
    'notes',
])]
class DecisionModel extends Model
{
    use HasFactory;

    protected function casts(): array
    {
        return [
            'max_depth' => 'integer',
            'min_samples_leaf' => 'integer',
            'train_rows' => 'integer',
            'test_rows' => 'integer',
            'accuracy' => 'decimal:6',
            'precision_macro' => 'decimal:6',
            'recall_macro' => 'decimal:6',
            'f1_macro' => 'decimal:6',
            'confusion_matrix_json' => 'array',
            'class_distribution_json' => 'array',
            'is_active' => 'boolean',
            'trained_at' => 'datetime',
        ];
    }

    public function nodes(): HasMany
    {
        return $this->hasMany(DecisionTreeNode::class);
    }

    public function rules(): HasMany
    {
        return $this->hasMany(DecisionRule::class);
    }

    public function predictions(): HasMany
    {
        return $this->hasMany(RestockPrediction::class);
    }
}
