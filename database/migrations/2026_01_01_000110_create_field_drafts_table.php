<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('field_drafts', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('tenant_id')->nullable()->constrained('tenants')->nullOnDelete();
            $table->foreignId('state_id')->nullable()->constrained('states')->nullOnDelete();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->string('draft_key', 100);
            $table->json('payload');
            $table->foreignId('community_id')->nullable()->constrained('communities')->nullOnDelete();
            $table->foreignId('public_report_id')->nullable()->constrained('public_reports')->nullOnDelete();
            $table->timestamp('last_synced_at')->nullable();
            $table->string('sync_status', 32)->default('local');
            $table->json('conflict_data')->nullable();
            $table->timestamps();

            $table->unique(['user_id', 'draft_key']);
            $table->index('sync_status');
            $table->index(['tenant_id', 'user_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('field_drafts');
    }
};
