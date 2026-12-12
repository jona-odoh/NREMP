<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('tenants', function (Blueprint $table): void {
            if (! Schema::hasColumn('tenants', 'tenant_type')) {
                $table->string('tenant_type', 24)->default('state')->after('slug');
            }
            if (! Schema::hasColumn('tenants', 'parent_tenant_id')) {
                $table->foreignId('parent_tenant_id')->nullable()->after('tenant_type')->constrained('tenants')->nullOnDelete();
            }
            if (! Schema::hasColumn('tenants', 'subscription_id')) {
                $table->unsignedBigInteger('subscription_id')->nullable()->after('parent_tenant_id');
            }
            if (! Schema::hasColumn('tenants', 'trial_ends_at')) {
                $table->timestamp('trial_ends_at')->nullable()->after('status');
            }

            $table->index('tenant_type');
            $table->index('parent_tenant_id');
        });
    }

    public function down(): void
    {
        Schema::table('tenants', function (Blueprint $table): void {
            $table->dropIndex(['tenant_type']);
            $table->dropIndex(['parent_tenant_id']);
            if (Schema::hasColumn('tenants', 'trial_ends_at')) {
                $table->dropColumn('trial_ends_at');
            }
            if (Schema::hasColumn('tenants', 'subscription_id')) {
                $table->dropColumn('subscription_id');
            }
            if (Schema::hasColumn('tenants', 'parent_tenant_id')) {
                $table->dropConstrainedForeignId('parent_tenant_id');
            }
            if (Schema::hasColumn('tenants', 'tenant_type')) {
                $table->dropColumn('tenant_type');
            }
        });
    }
};
