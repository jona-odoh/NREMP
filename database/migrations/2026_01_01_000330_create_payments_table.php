<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('payments', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('tenant_id')->constrained('tenants')->cascadeOnDelete();
            $table->foreignId('tenant_subscription_id')->nullable()->constrained('tenant_subscriptions')->nullOnDelete();
            $table->string('reference', 120)->unique();
            $table->string('provider', 32)->default('paystack'); // paystack, flutterwave, bank_transfer, manual
            $table->decimal('amount_ngn', 12, 2);
            $table->string('currency', 8)->default('NGN');
            $table->string('status', 24)->default('pending'); // pending, success, failed, refunded
            $table->timestamp('paid_at')->nullable();
            $table->json('metadata')->nullable();
            $table->foreignId('verified_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index('tenant_id');
            $table->index('status');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('payments');
    }
};
