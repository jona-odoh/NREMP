<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('investment_plans', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('tenant_id')->nullable()->constrained('tenants')->nullOnDelete();
            $table->string('scope', 24)->default('state'); // state, national
            $table->foreignId('state_id')->nullable()->constrained('states')->nullOnDelete();
            $table->string('name');
            $table->unsignedSmallInteger('plan_year');
            $table->decimal('budget_cap', 16, 2)->nullable();
            $table->unsignedInteger('total_selected')->default(0);
            $table->decimal('total_capex', 16, 2)->default(0);
            $table->unsignedInteger('total_households')->default(0);
            $table->unsignedInteger('total_beneficiaries')->default(0);
            $table->decimal('total_demand_kw', 12, 3)->default(0);
            $table->string('status', 24)->default('draft');
            $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('approved_at')->nullable();
            $table->foreignId('created_by')->constrained('users')->cascadeOnDelete();
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->index(['tenant_id', 'scope']);
            $table->index('plan_year');
            $table->index('status');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('investment_plans');
    }
};
