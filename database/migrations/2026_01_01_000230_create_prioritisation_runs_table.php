<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('prioritisation_runs', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('tenant_id')->nullable()->constrained('tenants')->nullOnDelete();
            $table->string('scope', 24)->default('state'); // state, national, lga
            $table->foreignId('state_id')->nullable()->constrained('states')->nullOnDelete();
            $table->foreignId('lga_id')->nullable()->constrained('lgas')->nullOnDelete();
            $table->string('name');
            $table->json('weights_snapshot');
            $table->boolean('equity_modifier_enabled')->default(false);
            $table->decimal('equity_boost_value', 4, 2)->default(0.00);
            $table->unsignedInteger('total_communities_ranked')->default(0);
            $table->decimal('total_capex', 16, 2)->default(0);
            $table->foreignId('created_by')->constrained('users')->cascadeOnDelete();
            $table->string('status', 24)->default('draft'); // draft, published, archived
            $table->timestamp('published_at')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->index(['tenant_id', 'scope']);
            $table->index('state_id');
            $table->index('status');
            $table->index('created_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('prioritisation_runs');
    }
};
