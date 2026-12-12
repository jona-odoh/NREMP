<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('dashboard_cache', function (Blueprint $table): void {
            $table->id();
            $table->string('cache_key')->unique();
            $table->foreignId('tenant_id')->nullable()->constrained('tenants')->nullOnDelete();
            $table->string('scope', 32); // federal, state, lga, user
            $table->unsignedBigInteger('scope_id')->nullable();
            $table->json('payload');
            $table->timestamp('expires_at');
            $table->timestamps();

            $table->index(['scope', 'scope_id']);
            $table->index('expires_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('dashboard_cache');
    }
};
