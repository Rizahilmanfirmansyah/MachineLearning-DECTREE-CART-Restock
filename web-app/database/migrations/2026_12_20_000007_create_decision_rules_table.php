<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('decision_rules', function (Blueprint $table) {
            $table->id();
            $table->foreignId('decision_model_id')->constrained()->cascadeOnDelete();
            $table->foreignId('leaf_node_id')->constrained('decision_tree_nodes')->cascadeOnDelete();
            $table->unsignedInteger('rule_order')->default(0);
            $table->json('conditions_json');
            $table->string('predicted_label');
            $table->decimal('confidence', 8, 6)->nullable();
            $table->unsignedInteger('support_count')->default(0);
            $table->text('rule_text')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->index(['decision_model_id', 'is_active']);
            $table->index(['decision_model_id', 'predicted_label']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('decision_rules');
    }
};
