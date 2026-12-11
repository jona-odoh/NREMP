<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('field_visits', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('tenant_id')->nullable()->constrained('tenants')->nullOnDelete();
            $table->foreignId('state_id')->constrained('states')->cascadeOnDelete();
            $table->foreignId('lga_id')->constrained('lgas')->cascadeOnDelete();
            $table->foreignId('ward_id')->nullable()->constrained('wards')->nullOnDelete();
            $table->foreignId('community_id')->constrained('communities')->cascadeOnDelete();
            $table->foreignId('public_report_id')->nullable()->constrained('public_reports')->nullOnDelete();
            $table->foreignId('collector_id')->constrained('users')->cascadeOnDelete();

            $table->date('visit_date');
            $table->string('visit_status', 32)->default('draft');

            $table->decimal('gps_latitude', 10, 7)->nullable();
            $table->decimal('gps_longitude', 10, 7)->nullable();
            $table->unsignedInteger('gps_accuracy_m')->nullable();

            $table->unsignedInteger('households_counted')->nullable();
            $table->boolean('has_school_verified')->nullable();
            $table->boolean('has_health_centre_verified')->nullable();
            $table->boolean('has_water_pump_verified')->nullable();
            $table->boolean('has_market_verified')->nullable();

            $table->boolean('has_grid_nearby')->default(false);
            $table->decimal('grid_distance_km', 8, 2)->nullable();
            $table->string('settlement_density', 32)->default('clustered');
            $table->string('terrain', 32)->default('flat');
            $table->string('security_status', 32)->default('safe');
            $table->text('security_note')->nullable();
            $table->string('access_road', 32)->default('seasonal');
            $table->text('notes')->nullable();
            $table->json('evidence_photos')->nullable();

            $table->timestamp('submitted_at')->nullable();
            $table->foreignId('verified_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('verified_at')->nullable();
            $table->text('verification_note')->nullable();
            $table->text('rejection_reason')->nullable();

            $table->timestamps();

            $table->index(['tenant_id', 'state_id']);
            $table->index('community_id');
            $table->index('collector_id');
            $table->index('visit_status');
            $table->index('visit_date');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('field_visits');
    }
};
