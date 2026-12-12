<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('report_exports', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('tenant_id')->nullable()->constrained('tenants')->nullOnDelete();
            $table->string('report_type', 48);
            $table->unsignedBigInteger('scope_id')->nullable();
            $table->string('scope_name');
            $table->string('file_path')->nullable();
            $table->string('file_format', 10)->default('pdf');
            $table->json('parameters_snapshot')->nullable();
            $table->foreignId('generated_by')->constrained('users')->cascadeOnDelete();
            $table->string('status', 24)->default('queued');
            $table->text('error_message')->nullable();
            $table->timestamps();

            $table->index(['tenant_id', 'report_type']);
            $table->index('status');
            $table->index('created_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('report_exports');
    }
};
