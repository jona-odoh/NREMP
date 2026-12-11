<?php

use App\Livewire\Geography\GeographyExplorer;
use App\Livewire\Tenant\Dashboard as TenantDashboard;
use App\Livewire\Tenant\InviteUser;
use App\Services\TenantContext;
use App\Services\TenantService;
use Illuminate\Support\Facades\Route;

$baseDomain = (string) config('app.domain', 'remp.com.ng');

// Subdomain-based Tenancy: {slug}.remp.com.ng
Route::domain('{tenantSubdomain}.'.$baseDomain)
    ->where(['tenantSubdomain' => '^(?!www)[a-z0-9-]+$'])
    ->middleware(['tenant.resolve'])
    ->name('tenant.subdomain.')
    ->group(function (): void {
        Route::get('/dashboard', TenantDashboard::class)->middleware('auth')->name('dashboard');
        Route::get('/users/invite', InviteUser::class)->middleware('auth')->name('users.invite');
        Route::get('/geography', GeographyExplorer::class)->middleware('auth')->name('geography');
    });

// Path-based Tenancy: remp.com.ng/{slug}
Route::prefix('{tenantSlug}')
    ->where(['tenantSlug' => '^(?!login|logout|dashboard|platform|geography|up|api|livewire|horizon)[a-z0-9-]+$'])
    ->middleware(['tenant.resolve'])
    ->name('tenant.path.')
    ->group(function (): void {
        Route::get('/', function (TenantContext $tenantContext, TenantService $tenantService) {
            $tenant = $tenantContext->get();
            abort_if($tenant === null, 404);

            return view('tenant.landing', [
                'tenant' => $tenant->load('state'),
                'metrics' => $tenantService->tenantMetrics($tenant),
            ]);
        })->name('landing');

        Route::get('/dashboard', TenantDashboard::class)->middleware('auth')->name('dashboard');
        Route::get('/users/invite', InviteUser::class)->middleware('auth')->name('users.invite');
        Route::get('/geography', GeographyExplorer::class)->middleware('auth')->name('geography');
    });
