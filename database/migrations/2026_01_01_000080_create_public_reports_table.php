<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('report_sequences', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('tenant_id')->default(0);
            $table->unsignedSmallInteger('year');
            $table->unsignedInteger('last_sequence')->default(0);
            $table->timestamps();

            $table->unique(['tenant_id', 'year']);
        });

        Schema::create('public_reports', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('tenant_id')->nullable()->constrained('tenants')->nullOnDelete();
            $table->foreignId('state_id')->constrained('states')->cascadeOnDelete();
            $table->foreignId('lga_id')->constrained('lgas')->cascadeOnDelete();
            $table->foreignId('ward_id')->nullable()->constrained('wards')->nullOnDelete();
            $table->foreignId('community_id')->nullable()->constrained('communities')->nullOnDelete();
            $table->string('community_name')->nullable();

            $table->string('tracking_code', 40)->unique();
            $table->string('reporter_name');
            $table->string('reporter_phone', 40)->nullable();
            $table->string('reporter_email')->nullable();
            $table->string('reporter_type', 40)->default('resident');

            $table->boolean('has_electricity')->default(false);
            $table->string('electricity_source', 40)->default('none');
            $table->unsignedTinyInteger('hours_per_day')->nullable();
            $table->string('outage_frequency', 20)->default('daily');
            $table->text('main_challenge');
            $table->string('priority_need', 40)->default('lighting');

            $table->unsignedInteger('households_affected')->nullable();
            $table->boolean('has_school')->default(false);
            $table->boolean('has_health_centre')->default(false);
            $table->boolean('has_water_pump')->default(false);
            $table->boolean('has_market')->default(false);

            $table->decimal('latitude', 10, 7)->nullable();
            $table->decimal('longitude', 10, 7)->nullable();
            $table->unsignedInteger('location_accuracy_m')->nullable();
            $table->string('photo_path')->nullable();

            $table->string('status', 32)->default('pending');
            $table->string('source', 32)->default('web');
            $table->string('submitted_ip', 45)->nullable();
            $table->text('user_agent')->nullable();

            $table->foreignId('verified_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('verified_at')->nullable();
            $table->text('verification_note')->nullable();
            $table->foreignId('duplicate_of_id')->nullable()->constrained('public_reports')->nullOnDelete();

            $table->timestamps();

            $table->index(['tenant_id', 'state_id']);
            $table->index('community_id');
            $table->index('tracking_code');
            $table->index('status');
            $table->index('created_at');
            $table->index('source');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('public_reports');
        Schema::dropIfExists('report_sequences');
    }
};
