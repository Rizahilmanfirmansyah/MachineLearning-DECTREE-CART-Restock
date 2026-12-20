<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'product_id',
    'category_label',
    'weekly_sales_qty',
    'remaining_stock',
    'turnover_rate',
    'demand_trend_pct',
    'margin_pct',
    'restock_label',
    'split_role',
    'batch_key',
    'source_period_start',
    'source_period_end',
    'notes',
])]
class TrainingDataset extends Model
{
    use HasFactory;

    protected function casts(): array
    {
        return [
            'weekly_sales_qty' => 'integer',
            'remaining_stock' => 'integer',
            'turnover_rate' => 'decimal:4',
            'demand_trend_pct' => 'decimal:2',
            'margin_pct' => 'decimal:2',
            'source_period_start' => 'date',
            'source_period_end' => 'date',
        ];
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }
}
