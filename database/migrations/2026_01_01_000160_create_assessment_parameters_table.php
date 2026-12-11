<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('assessment_parameters', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('tenant_id')->nullable()->constrained('tenants')->cascadeOnDelete();
            $table->foreignId('state_id')->nullable()->constrained('states')->nullOnDelete();
            $table->decimal('distribution_loss_margin', 4, 3)->default(0.100);
            $table->decimal('coincidence_factor_dense', 3, 2)->default(0.75);
            $table->decimal('coincidence_factor_dispersed', 3, 2)->default(0.60);
            $table->decimal('coincidence_factor_clustered', 3, 2)->default(0.70);
            $table->decimal('coincidence_factor_default', 3, 2)->default(0.70);
            $table->unsignedInteger('system_voltage')->default(230);
            $table->unsignedSmallInteger('days_per_year')->default(365);
            $table->boolean('is_active')->default(true);
            $table->foreignId('changed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->text('change_reason')->nullable();
            $table->timestamps();

            $table->index(['tenant_id', 'state_id']);
            $table->index('is_active');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('assessment_parameters');
    }
};
