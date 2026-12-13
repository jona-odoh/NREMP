<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('public_reports', 'consent_at')) {
            Schema::table('public_reports', function (Blueprint $table): void {
                $table->timestamp('consent_at')->nullable()->after('duplicate_of_id');
            });
        }

        if (! Schema::hasColumn('users', 'consent_at')) {
            Schema::table('users', function (Blueprint $table): void {
                $table->timestamp('consent_at')->nullable()->after('email_verified_at');
            });
        }

        if (! Schema::hasTable('deletion_requests')) {
            Schema::create('deletion_requests', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
                $table->foreignId('tenant_id')->nullable()->constrained('tenants')->nullOnDelete();
                $table->text('reason')->nullable();
                $table->string('status', 32)->default('pending');
                $table->timestamp('requested_at');
                $table->timestamp('completed_at')->nullable();
                $table->foreignId('processed_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamps();

                $table->index(['status', 'requested_at']);
                $table->index('user_id');
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('deletion_requests');

        if (Schema::hasColumn('users', 'consent_at')) {
            Schema::table('users', function (Blueprint $table): void {
                $table->dropColumn('consent_at');
            });
        }

        if (Schema::hasColumn('public_reports', 'consent_at')) {
            Schema::table('public_reports', function (Blueprint $table): void {
                $table->dropColumn('consent_at');
            });
        }
    }
};
