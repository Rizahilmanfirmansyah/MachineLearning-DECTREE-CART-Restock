<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('decision_models', function (Blueprint $table) {
            $table->id();
            $table->string('model_version')->unique();
            $table->string('algorithm')->default('cart_gini');
            $table->string('criterion')->default('gini');
            $table->unsignedSmallInteger('max_depth')->nullable();
            $table->unsignedSmallInteger('min_samples_leaf')->default(1);
            $table->unsignedInteger('train_rows')->default(0);
            $table->unsignedInteger('test_rows')->default(0);
            $table->decimal('accuracy', 8, 6)->nullable();
            $table->decimal('precision_macro', 8, 6)->nullable();
            $table->decimal('recall_macro', 8, 6)->nullable();
            $table->decimal('f1_macro', 8, 6)->nullable();
            $table->json('confusion_matrix_json')->nullable();
            $table->json('class_distribution_json')->nullable();
            $table->string('artifact_path')->nullable();
            $table->string('training_batch_key')->nullable();
            $table->boolean('is_active')->default(false);
            $table->timestamp('trained_at')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->index(['is_active', 'trained_at']);
            $table->index('training_batch_key');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('decision_models');
    }
};
