<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('states', function (Blueprint $table): void {
            if (! Schema::hasColumn('states', 'total_communities_cached')) {
                $table->unsignedInteger('total_communities_cached')->default(0)->after('electrification_rate');
            }
            if (! Schema::hasColumn('states', 'last_stats_at')) {
                $table->timestamp('last_stats_at')->nullable()->after('total_communities_cached');
            }
        });

        // Hardening: ensure created_at / tenant_id + state_id indexes exist for fast dashboard aggregations
        Schema::table('field_visits', function (Blueprint $table): void {
            $table->index('created_at', 'field_visits_created_at_index');
        });

        Schema::table('recommendations', function (Blueprint $table): void {
            $table->index('created_at', 'recommendations_created_at_index');
        });

        Schema::table('cost_estimates', function (Blueprint $table): void {
            $table->index('created_at', 'cost_estimates_created_at_index');
        });
    }

    public function down(): void
    {
        Schema::table('cost_estimates', function (Blueprint $table): void {
            $table->dropIndex('cost_estimates_created_at_index');
        });

        Schema::table('recommendations', function (Blueprint $table): void {
            $table->dropIndex('recommendations_created_at_index');
        });

        Schema::table('field_visits', function (Blueprint $table): void {
            $table->dropIndex('field_visits_created_at_index');
        });

        Schema::table('states', function (Blueprint $table): void {
            if (Schema::hasColumn('states', 'last_stats_at')) {
                $table->dropColumn('last_stats_at');
            }
            if (Schema::hasColumn('states', 'total_communities_cached')) {
                $table->dropColumn('total_communities_cached');
            }
        });
    }
};
