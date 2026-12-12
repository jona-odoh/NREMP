<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('subscription_plans', function (Blueprint $table): void {
            $table->id();
            $table->string('name', 120);
            $table->string('slug', 120)->unique();
            $table->decimal('price_ngn', 12, 2)->default(0);
            $table->string('billing_cycle', 24)->default('monthly');
            $table->unsignedInteger('trial_days')->default(0);
            $table->unsignedInteger('max_users')->default(20);
            $table->unsignedInteger('max_communities')->default(0); // 0 = unlimited
            $table->unsignedInteger('max_states')->default(1);
            $table->json('features')->nullable();
            $table->boolean('is_active')->default(true);
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();

            $table->index(['is_active', 'sort_order']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('subscription_plans');
    }
};
