<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('cost_estimates', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('tenant_id')->nullable()->constrained('tenants')->nullOnDelete();
            $table->foreignId('recommendation_id')->constrained('recommendations')->cascadeOnDelete();
            $table->foreignId('cost_template_id')->constrained('cost_templates')->cascadeOnDelete();
            $table->unsignedSmallInteger('price_year_used');
            $table->decimal('inflation_index_used', 5, 3)->default(1.000);
            $table->string('currency', 10)->default('NGN');
            $table->string('status', 32)->default('generated');

            $table->json('line_items');
            $table->decimal('subtotal', 14, 2)->default(0);
            $table->decimal('logistics_total', 14, 2)->default(0);
            $table->decimal('contingency_total', 14, 2)->default(0);
            $table->decimal('grand_total', 14, 2)->default(0);
            $table->decimal('cost_per_household', 12, 2)->default(0);
            $table->decimal('cost_per_kw', 12, 2)->nullable();
            $table->decimal('cost_per_beneficiary', 12, 2)->nullable();
            $table->text('notes')->nullable();

            $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('approved_at')->nullable();
            $table->foreignId('superseded_by')->nullable()->constrained('cost_estimates')->nullOnDelete();

            $table->timestamps();

            $table->index('tenant_id');
            $table->index('recommendation_id');
            $table->index('status');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('cost_estimates');
    }
};
