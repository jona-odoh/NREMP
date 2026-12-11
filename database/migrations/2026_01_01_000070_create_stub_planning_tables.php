<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Stub tables initialized during Step 1 tenant onboarding; expanded in later steps.
        Schema::create('appliances', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('tenant_id')->nullable()->constrained('tenants')->cascadeOnDelete();
            $table->foreignId('state_id')->nullable()->constrained('states')->nullOnDelete();
            $table->string('name');
            $table->string('category', 60)->default('household');
            $table->unsignedInteger('rated_watts')->default(0);
            $table->decimal('daily_hours', 5, 2)->default(0);
            $table->boolean('is_default')->default(false);
            $table->timestamps();

            $table->index(['tenant_id', 'state_id']);
        });

        Schema::create('cost_templates', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('tenant_id')->nullable()->constrained('tenants')->cascadeOnDelete();
            $table->foreignId('state_id')->nullable()->constrained('states')->nullOnDelete();
            $table->string('name');
            $table->string('technology', 60)->default('mini_grid');
            $table->json('parameters')->nullable();
            $table->boolean('is_default')->default(false);
            $table->timestamps();

            $table->index(['tenant_id', 'state_id']);
        });

        Schema::create('solar_profiles', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('tenant_id')->nullable()->constrained('tenants')->cascadeOnDelete();
            $table->foreignId('state_id')->nullable()->constrained('states')->nullOnDelete();
            $table->string('name');
            $table->decimal('peak_sun_hours', 4, 2)->default(5.50);
            $table->json('monthly_ghi')->nullable();
            $table->boolean('is_default')->default(false);
            $table->timestamps();

            $table->index(['tenant_id', 'state_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('solar_profiles');
        Schema::dropIfExists('cost_templates');
        Schema::dropIfExists('appliances');
    }
};
