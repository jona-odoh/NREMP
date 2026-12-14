<?php

use App\Http\Middleware\CheckSubscription;
use App\Http\Middleware\EnsureSuperAdmin;
use App\Http\Middleware\ResolveTenant;
use App\Services\ErrorLogService;
use App\Services\TenantContext;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Support\Facades\Route;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
        then: function (): void {
            Route::middleware('web')
                ->group(base_path('routes/super-admin.php'));
            Route::middleware('web')
                ->group(base_path('routes/tenant.php'));
        },
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->alias([
            'tenant.resolve' => ResolveTenant::class,
            'superadmin' => EnsureSuperAdmin::class,
            'subscription.active' => CheckSubscription::class,
        ]);

        $middleware->web(append: [
            ResolveTenant::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->reportable(static function (Throwable $e): void {
            try {
                $errorLogService = app(ErrorLogService::class);
                $errorLogService->logError([
                    'level' => 'error',
                    'message' => $e->getMessage() !== '' ? $e->getMessage() : $e::class,
                    'file' => $e->getFile(),
                    'line' => $e->getLine(),
                    'stack_trace' => $e->getTraceAsString(),
                    'url' => ! app()->runningInConsole() && app()->bound('request') ? request()->fullUrl() : null,
                    'method' => ! app()->runningInConsole() && app()->bound('request') ? request()->method() : null,
                    'ip' => ! app()->runningInConsole() && app()->bound('request') ? request()->ip() : null,
                    'user_agent' => ! app()->runningInConsole() && app()->bound('request') ? request()->userAgent() : null,
                    'user_id' => auth()->check() ? auth()->id() : null,
                    'tenant_id' => app()->bound(TenantContext::class) ? app(TenantContext::class)->id() : null,
                ]);
                $errorLogService->markExceptionRecorded($e);
            } catch (Throwable) {
                // Never break exception reporting
            }
        });
    })->create();
