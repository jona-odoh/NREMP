<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('cost_items', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('cost_template_id')->constrained('cost_templates')->cascadeOnDelete();
            $table->string('component', 60);
            $table->string('unit', 40);
            $table->decimal('unit_price', 12, 2);
            $table->string('unit_description')->nullable();
            $table->decimal('min_qty', 10, 2)->default(0);
            $table->boolean('is_active')->default(true);
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();

            $table->index(['cost_template_id', 'component']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('cost_items');
    }
};
