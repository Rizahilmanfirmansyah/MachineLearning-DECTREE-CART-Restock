<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('training_datasets', function (Blueprint $table) {
            $table->id();
            $table->foreignId('product_id')->nullable()->constrained()->nullOnDelete();
            $table->string('category_label');
            $table->unsignedInteger('weekly_sales_qty');
            $table->unsignedInteger('remaining_stock');
            $table->decimal('turnover_rate', 8, 4);
            $table->decimal('demand_trend_pct', 8, 2);
            $table->decimal('margin_pct', 8, 2);
            $table->enum('restock_label', ['restock_tinggi', 'stok_aman', 'kurangi_order']);
            $table->enum('split_role', ['train', 'test']);
            $table->string('batch_key');
            $table->date('source_period_start')->nullable();
            $table->date('source_period_end')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->index(['batch_key', 'split_role']);
            $table->index(['restock_label', 'split_role']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('training_datasets');
    }
};
