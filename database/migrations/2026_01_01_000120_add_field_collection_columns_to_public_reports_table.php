<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('public_reports', function (Blueprint $table): void {
            $table->foreignId('field_visit_id')->nullable()->after('duplicate_of_id')->constrained('field_visits')->nullOnDelete();
            $table->foreignId('assigned_to')->nullable()->after('field_visit_id')->constrained('users')->nullOnDelete();

            $table->index('assigned_to');
        });
    }

    public function down(): void
    {
        Schema::table('public_reports', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('assigned_to');
            $table->dropConstrainedForeignId('field_visit_id');
        });
    }
};
