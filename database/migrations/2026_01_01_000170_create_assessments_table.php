<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('assessments', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('tenant_id')->nullable()->constrained('tenants')->nullOnDelete();
            $table->foreignId('state_id')->constrained('states')->cascadeOnDelete();
            $table->foreignId('lga_id')->constrained('lgas')->cascadeOnDelete();
            $table->foreignId('ward_id')->nullable()->constrained('wards')->nullOnDelete();
            $table->foreignId('community_id')->constrained('communities')->cascadeOnDelete();
            $table->foreignId('field_visit_id')->nullable()->constrained('field_visits')->nullOnDelete();
            $table->foreignId('public_report_id')->nullable()->constrained('public_reports')->nullOnDelete();
            $table->foreignId('assessor_id')->constrained('users')->cascadeOnDelete();

            $table->string('status', 32)->default('draft');
            $table->unsignedInteger('households');
            $table->json('households_with_appliances');

            $table->decimal('total_connected_load_kw', 10, 3)->default(0);
            $table->decimal('diversified_demand_kw', 10, 3)->default(0);
            $table->decimal('distribution_loss_kw', 10, 3)->default(0);
            $table->decimal('total_demand_kw', 10, 3)->default(0);
            $table->decimal('daily_energy_kwh', 10, 2)->default(0);
            $table->decimal('monthly_energy_kwh', 10, 2)->default(0);
            $table->decimal('yearly_energy_kwh', 10, 2)->default(0);
            $table->decimal('peak_demand_kw', 10, 3)->default(0);

            $table->decimal('solar_psh_used', 3, 2)->default(5.50);
            $table->decimal('coincidence_factor_used', 3, 2)->default(0.70);
            $table->decimal('distribution_loss_margin_used', 4, 3)->default(0.100);
            $table->json('parameters_snapshot');

            $table->string('frd_level', 24)->default('unassessed');
            $table->decimal('frd_score', 5, 2)->default(0);
            $table->text('frd_reason')->nullable();
            $table->string('calculation_version', 20)->default('v2.0');
            $table->text('notes')->nullable();

            $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('approved_at')->nullable();
            $table->foreignId('superseded_by')->nullable()->constrained('assessments')->nullOnDelete();

            $table->timestamps();

            $table->index(['tenant_id', 'state_id']);
            $table->index('community_id');
            $table->index('status');
            $table->index('frd_level');
            $table->index('created_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('assessments');
    }
};
