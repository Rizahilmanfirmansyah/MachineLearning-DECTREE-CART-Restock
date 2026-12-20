<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('restock_predictions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('decision_model_id')->constrained()->cascadeOnUpdate()->restrictOnDelete();
            $table->foreignId('product_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('matched_rule_id')->nullable()->constrained('decision_rules')->nullOnDelete();
            $table->string('predicted_label');
            $table->decimal('confidence', 8, 6)->nullable();
            $table->json('features_snapshot_json');
            $table->unsignedInteger('recommended_qty')->nullable();
            $table->string('source', 30)->default('ml');
            $table->text('notes')->nullable();
            $table->timestamp('predicted_at')->useCurrent();
            $table->timestamps();

            $table->index(['product_id', 'predicted_at']);
            $table->index(['decision_model_id', 'predicted_at']);
            $table->index('predicted_label');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('restock_predictions');
    }
};
