<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('communities', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('tenant_id')->nullable()->constrained('tenants')->nullOnDelete();
            $table->foreignId('state_id')->constrained('states')->cascadeOnDelete();
            $table->foreignId('lga_id')->constrained('lgas')->cascadeOnDelete();
            $table->foreignId('ward_id')->constrained('wards')->cascadeOnDelete();
            $table->string('name');
            $table->string('slug');
            $table->decimal('latitude', 10, 7)->nullable();
            $table->decimal('longitude', 10, 7)->nullable();
            $table->string('settlement_type', 40)->default('clustered');
            $table->unsignedInteger('estimated_households')->nullable();
            $table->string('status', 32)->default('active');
            $table->timestamps();

            $table->index('ward_id');
            $table->index(['tenant_id', 'state_id']);
            $table->unique(['ward_id', 'slug']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('communities');
    }
};
