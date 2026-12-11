<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('verification_logs', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('tenant_id')->nullable()->constrained('tenants')->nullOnDelete();
            $table->foreignId('public_report_id')->nullable()->constrained('public_reports')->cascadeOnDelete();
            $table->foreignId('field_visit_id')->nullable()->constrained('field_visits')->cascadeOnDelete();
            $table->foreignId('actor_id')->constrained('users')->cascadeOnDelete();
            $table->string('action', 40);
            $table->string('from_status', 40);
            $table->string('to_status', 40);
            $table->text('note')->nullable();
            $table->timestamps();

            $table->index(['tenant_id', 'created_at']);
            $table->index('public_report_id');
            $table->index('field_visit_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('verification_logs');
    }
};
