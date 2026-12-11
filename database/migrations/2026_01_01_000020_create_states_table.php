<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('states', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('tenant_id')->nullable()->constrained('tenants')->nullOnDelete();
            $table->string('name');
            $table->string('code', 10)->unique();
            $table->string('slug')->unique();
            $table->string('capital');
            $table->string('zone', 40);
            $table->unsignedBigInteger('population')->nullable();
            $table->decimal('electrification_rate', 5, 2)->nullable();
            $table->boolean('is_fct')->default(false);
            $table->timestamps();

            $table->index('code');
            $table->index('slug');
            $table->index('tenant_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('states');
    }
};
