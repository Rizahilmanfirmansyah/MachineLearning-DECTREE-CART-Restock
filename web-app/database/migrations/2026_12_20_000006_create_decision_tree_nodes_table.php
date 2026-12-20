<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('decision_tree_nodes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('decision_model_id')->constrained()->cascadeOnDelete();
            $table->unsignedInteger('node_key');
            $table->unsignedInteger('parent_node_key')->nullable();
            $table->unsignedSmallInteger('depth')->default(0);
            $table->boolean('is_leaf')->default(false);
            $table->string('split_feature')->nullable();
            $table->string('operator', 10)->nullable();
            $table->decimal('threshold_value', 12, 6)->nullable();
            $table->string('category_value')->nullable();
            $table->string('predicted_label')->nullable();
            $table->unsignedInteger('samples')->default(0);
            $table->decimal('gini', 10, 8)->nullable();
            $table->json('class_distribution_json')->nullable();
            $table->timestamps();

            $table->unique(['decision_model_id', 'node_key']);
            $table->index(['decision_model_id', 'parent_node_key']);
            $table->index(['decision_model_id', 'depth']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('decision_tree_nodes');
    }
};
