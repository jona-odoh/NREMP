<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::disableForeignKeyConstraints();

        foreach (['field_visits', 'verification_logs', 'field_drafts', 'assessments'] as $tableName) {
            if (Schema::hasTable($tableName) && Schema::hasColumn($tableName, 'public_report_id')) {
                try {
                    Schema::table($tableName, function (Blueprint $table): void {
                        $table->dropForeign(['public_report_id']);
                    });
                } catch (Throwable) {
                    // SQLite or already dropped
                }
            }
        }

        Schema::dropIfExists('public_reports');
        Schema::dropIfExists('report_sequences');

        Schema::enableForeignKeyConstraints();
    }

    public function down(): void
    {
        // Public reporting portal intentionally removed.
    }
};
