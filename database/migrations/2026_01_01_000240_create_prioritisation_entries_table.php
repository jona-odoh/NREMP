<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('prioritisation_entries', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('prioritisation_run_id')->constrained('prioritisation_runs')->cascadeOnDelete();
            $table->foreignId('tenant_id')->nullable()->constrained('tenants')->nullOnDelete();
            $table->foreignId('state_id')->constrained('states')->cascadeOnDelete();
            $table->foreignId('lga_id')->constrained('lgas')->cascadeOnDelete();
            $table->foreignId('ward_id')->nullable()->constrained('wards')->nullOnDelete();
            $table->foreignId('community_id')->constrained('communities')->cascadeOnDelete();
            $table->foreignId('assessment_id')->constrained('assessments')->cascadeOnDelete();
            $table->foreignId('recommendation_id')->constrained('recommendations')->cascadeOnDelete();
            $table->foreignId('cost_estimate_id')->constrained('cost_estimates')->cascadeOnDelete();

            $table->unsignedInteger('rank');
            $table->unsignedInteger('rank_within_state')->nullable();

            $table->decimal('score_need', 5, 2)->default(0);
            $table->decimal('score_population', 5, 2)->default(0);
            $table->decimal('score_institutions', 5, 2)->default(0);
            $table->decimal('score_cost_effectiveness', 5, 2)->default(0);
            $table->decimal('score_feasibility', 5, 2)->default(0);
            $table->decimal('equity_bonus', 5, 2)->default(0);
            $table->decimal('total_score', 5, 2)->default(0);

            $table->decimal('demand_kw', 10, 3)->default(0);
            $table->unsignedInteger('households')->default(0);
            $table->unsignedInteger('beneficiaries')->default(0);
            $table->string('solution_type', 60);
            $table->decimal('grand_total', 14, 2)->default(0);
            $table->decimal('cost_per_household', 12, 2)->default(0);
            $table->decimal('cost_per_kw', 12, 2)->nullable();
            $table->decimal('frd_score', 5, 2)->default(0);
            $table->string('frd_level', 24);
            $table->timestamps();

            $table->unique(['prioritisation_run_id', 'community_id']);
            $table->index(['prioritisation_run_id', 'rank']);
            $table->index('community_id');
            $table->index('total_score');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('prioritisation_entries');
    }
};
