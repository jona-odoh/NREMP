<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('assessment_institutions', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('assessment_id')->constrained('assessments')->cascadeOnDelete();
            $table->string('institution_type', 40);
            $table->string('name')->nullable();
            $table->unsignedInteger('quantity')->default(1);
            $table->decimal('load_kw', 8, 3)->default(0);
            $table->decimal('daily_energy_kwh', 8, 2)->default(0);
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->index('assessment_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('assessment_institutions');
    }
};
