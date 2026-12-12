<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('investment_plan_items', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('investment_plan_id')->constrained('investment_plans')->cascadeOnDelete();
            $table->foreignId('prioritisation_entry_id')->nullable()->constrained('prioritisation_entries')->nullOnDelete();
            $table->foreignId('community_id')->constrained('communities')->cascadeOnDelete();
            $table->foreignId('assessment_id')->constrained('assessments')->cascadeOnDelete();
            $table->foreignId('recommendation_id')->constrained('recommendations')->cascadeOnDelete();
            $table->foreignId('cost_estimate_id')->constrained('cost_estimates')->cascadeOnDelete();
            $table->unsignedInteger('rank');
            $table->unsignedTinyInteger('phase')->default(1);
            $table->date('planned_start_date')->nullable();
            $table->date('planned_end_date')->nullable();
            $table->string('funding_source', 32)->default('TBD');
            $table->string('status', 32)->default('planned');
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->index(['investment_plan_id', 'rank']);
            $table->index('community_id');
            $table->index('status');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('investment_plan_items');
    }
};
