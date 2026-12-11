<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('geo_boundaries', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('tenant_id')->nullable()->constrained('tenants')->nullOnDelete();
            $table->string('level', 20); // country, state, lga, ward
            $table->foreignId('state_id')->nullable()->constrained('states')->cascadeOnDelete();
            $table->foreignId('lga_id')->nullable()->constrained('lgas')->cascadeOnDelete();
            $table->foreignId('ward_id')->nullable()->constrained('wards')->cascadeOnDelete();
            $table->string('name');
            $table->string('code', 40)->nullable();
            $table->json('geojson');
            $table->decimal('centroid_lat', 10, 7);
            $table->decimal('centroid_lng', 10, 7);
            $table->decimal('bbox_north', 10, 7)->nullable();
            $table->decimal('bbox_south', 10, 7)->nullable();
            $table->decimal('bbox_east', 10, 7)->nullable();
            $table->decimal('bbox_west', 10, 7)->nullable();
            $table->string('source', 32)->default('placeholder'); // gazette, osm, manual, placeholder
            $table->unsignedInteger('version')->default(1);
            $table->timestamps();

            $table->index(['level', 'state_id']);
            $table->index(['level', 'lga_id']);
            $table->index('code');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('geo_boundaries');
    }
};
