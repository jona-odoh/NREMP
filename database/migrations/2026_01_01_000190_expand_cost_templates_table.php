<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('cost_templates', function (Blueprint $table): void {
            $table->unsignedSmallInteger('price_year')->default(2026)->after('name');
            $table->decimal('inflation_index', 5, 3)->default(1.000)->after('price_year');
            $table->string('currency', 10)->default('NGN')->after('inflation_index');
            $table->boolean('is_active')->default(true)->after('is_default');
            $table->foreignId('changed_by')->nullable()->after('is_active')->constrained('users')->nullOnDelete();
            $table->text('change_reason')->nullable()->after('changed_by');

            $table->index('is_default');
            $table->index('price_year');
        });
    }

    public function down(): void
    {
        Schema::table('cost_templates', function (Blueprint $table): void {
            $table->dropIndex(['is_default']);
            $table->dropIndex(['price_year']);
            $table->dropConstrainedForeignId('changed_by');
            $table->dropColumn([
                'price_year',
                'inflation_index',
                'currency',
                'is_active',
                'change_reason',
            ]);
        });
    }
};
