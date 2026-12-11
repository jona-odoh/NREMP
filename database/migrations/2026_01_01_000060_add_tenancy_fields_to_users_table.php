<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            $table->foreignId('tenant_id')->nullable()->after('id')->constrained('tenants')->nullOnDelete();
            $table->foreignId('state_id')->nullable()->after('tenant_id')->constrained('states')->nullOnDelete();
            $table->foreignId('lga_id')->nullable()->after('state_id')->constrained('lgas')->nullOnDelete();
            $table->json('assigned_lga_ids')->nullable()->after('lga_id');
            $table->json('assigned_ward_ids')->nullable()->after('assigned_lga_ids');
            $table->string('phone', 40)->nullable()->after('email');
            $table->string('avatar_path')->nullable()->after('phone');
            $table->string('status', 32)->default('active')->after('avatar_path');

            $table->index('tenant_id');
            $table->index('state_id');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('lga_id');
            $table->dropConstrainedForeignId('state_id');
            $table->dropConstrainedForeignId('tenant_id');
            $table->dropColumn([
                'assigned_lga_ids',
                'assigned_ward_ids',
                'phone',
                'avatar_path',
                'status',
            ]);
        });
    }
};
