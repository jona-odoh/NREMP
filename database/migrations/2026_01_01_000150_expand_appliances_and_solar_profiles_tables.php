<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('appliances', function (Blueprint $table): void {
            $table->unsignedInteger('wattage')->default(0)->after('category');
            $table->decimal('typical_hours_per_day', 4, 2)->default(0)->after('wattage');
            $table->boolean('is_essential')->default(false)->after('typical_hours_per_day');
            $table->boolean('is_productive')->default(false)->after('is_essential');
            $table->unsignedInteger('sort_order')->default(0)->after('is_productive');
            $table->boolean('is_active')->default(true)->after('sort_order');

            $table->index(['tenant_id', 'category']);
            $table->index('is_active');
        });

        Schema::table('solar_profiles', function (Blueprint $table): void {
            $table->decimal('avg_temperature_c', 4, 1)->nullable()->after('peak_sun_hours');
            $table->decimal('derating_factor', 3, 2)->default(0.75)->after('avg_temperature_c');

            $table->index('is_default');
        });
    }

    public function down(): void
    {
        Schema::table('solar_profiles', function (Blueprint $table): void {
            $table->dropIndex(['is_default']);
            $table->dropColumn(['avg_temperature_c', 'derating_factor']);
        });

        Schema::table('appliances', function (Blueprint $table): void {
            $table->dropIndex(['tenant_id', 'category']);
            $table->dropIndex(['is_active']);
            $table->dropColumn([
                'wattage',
                'typical_hours_per_day',
                'is_essential',
                'is_productive',
                'sort_order',
                'is_active',
            ]);
        });
    }
};
