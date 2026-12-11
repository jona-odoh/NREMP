<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('recommendations', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('tenant_id')->nullable()->constrained('tenants')->nullOnDelete();
            $table->foreignId('state_id')->constrained('states')->cascadeOnDelete();
            $table->foreignId('lga_id')->constrained('lgas')->cascadeOnDelete();
            $table->foreignId('ward_id')->nullable()->constrained('wards')->nullOnDelete();
            $table->foreignId('community_id')->constrained('communities')->cascadeOnDelete();
            $table->foreignId('assessment_id')->constrained('assessments')->cascadeOnDelete();
            $table->foreignId('field_visit_id')->nullable()->constrained('field_visits')->nullOnDelete();
            $table->foreignId('recommender_id')->constrained('users')->cascadeOnDelete();

            $table->string('status', 32)->default('generated');
            $table->string('solution_type', 60);
            $table->string('solution_name');
            $table->decimal('confidence_score', 5, 2)->default(50.00);
            $table->decimal('feasibility_score', 5, 2)->default(100.00);
            $table->text('reasoning');
            $table->json('reasoning_breakdown');

            $table->decimal('system_size_kw', 10, 3)->nullable();
            $table->decimal('battery_capacity_kwh', 10, 2)->nullable();
            $table->unsignedInteger('panel_count')->nullable();
            $table->unsignedInteger('estimated_households_served')->nullable();
            $table->unsignedInteger('estimated_beneficiaries')->nullable();

            $table->string('alternative_solution_type', 60)->nullable();
            $table->text('alternative_reason')->nullable();
            $table->text('notes')->nullable();

            $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('approved_at')->nullable();
            $table->foreignId('superseded_by')->nullable()->constrained('recommendations')->nullOnDelete();
            $table->string('calculation_version', 20)->default('v2.0');

            $table->timestamps();

            $table->index(['tenant_id', 'state_id']);
            $table->index('community_id');
            $table->index('assessment_id');
            $table->index('solution_type');
            $table->index('status');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('recommendations');
    }
};
