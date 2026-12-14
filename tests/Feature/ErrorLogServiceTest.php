<?php

use App\Enums\UserStatus;
use App\Models\ErrorLog;
use App\Models\User;
use App\Scopes\TenantScope;
use App\Services\ErrorLogService;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('ErrorLogService deduplicates identical error within 1 hour, creates separate row for different error, and resolves log', function () {
    $service = app(ErrorLogService::class);

    $first = $service->logError([
        'level' => 'error',
        'message' => 'Division by zero in solar sizing',
        'file' => 'app/Services/AssessmentService.php',
        'line' => 112,
        'url' => 'https://remp.com.ng/assessments/create',
    ]);

    $second = $service->logError([
        'level' => 'error',
        'message' => 'Division by zero in solar sizing',
        'file' => 'app/Services/AssessmentService.php',
        'line' => 112,
        'url' => 'https://remp.com.ng/assessments/create',
    ]);

    expect($first)->not->toBeNull();
    expect($second)->not->toBeNull();
    expect($second->id)->toBe($first->id);
    expect($second->occurrence_count)->toBe(2);
    expect(ErrorLog::withoutGlobalScope(TenantScope::class)->count())->toBe(1);

    // Different error creates a 2nd row
    $different = $service->logError([
        'level' => 'critical',
        'message' => 'Paystack webhook signature invalid',
        'file' => 'app/Services/PaymentService.php',
        'line' => 204,
        'url' => 'https://remp.com.ng/api/v1/webhooks/paystack',
    ]);

    expect($different->id)->not->toBe($first->id);
    expect(ErrorLog::withoutGlobalScope(TenantScope::class)->count())->toBe(2);

    // resolveLog marks resolved
    $admin = User::withoutGlobalScope(TenantScope::class)->create([
        'tenant_id' => null,
        'name' => 'Super Admin',
        'email' => 'super@remp.com.ng',
        'password' => bcrypt('password'),
        'status' => UserStatus::Active,
    ]);

    $resolved = $service->resolveLog($first->id, $admin);
    expect($resolved->is_resolved)->toBeTrue();
    expect($resolved->resolved_by)->toBe($admin->id);
    expect($resolved->resolved_at)->not->toBeNull();
});
