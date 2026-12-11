<?php

use App\Livewire\Geography\GeographyExplorer;
use App\Livewire\Public\ReportForm;
use App\Livewire\Public\TrackReport;
use App\Livewire\Public\TrackResult;
use App\Livewire\Tenant\Dashboard as TenantDashboard;
use App\Livewire\Tenant\InviteUser;
use App\Services\PublicReportingService;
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
    ->where(['tenantSlug' => '^(?!login|logout|dashboard|platform|geography|report|track|up|api|livewire|horizon)[a-z0-9-]+$'])
    ->middleware(['tenant.resolve'])
    ->name('tenant.path.')
    ->group(function (): void {
        Route::get('/', function (
            TenantContext $tenantContext,
            TenantService $tenantService,
            PublicReportingService $reportingService,
        ) {
            $tenant = $tenantContext->get();
            abort_if($tenant === null, 404);

            return view('tenant.landing', [
                'tenant' => $tenant->load('state'),
                'metrics' => $tenantService->tenantMetrics($tenant),
                'reportStats' => $reportingService->publicStats($tenant),
            ]);
        })->name('landing');

        Route::get('/report', ReportForm::class)->name('report');
        Route::get('/report/success/{tracking_code}', function (string $tenantSlug, string $tracking_code) {
            $code = strtoupper(trim($tracking_code));

            return view('public.report-success', [
                'trackingCode' => $code,
                'trackUrl' => route('tenant.path.track.show', ['tenantSlug' => $tenantSlug, 'tracking_code' => $code]),
                'reportUrl' => route('tenant.path.report', ['tenantSlug' => $tenantSlug]),
            ]);
        })->name('report.success');

        Route::get('/track', TrackReport::class)->name('track');
        Route::get('/track/{tracking_code}', TrackResult::class)->name('track.show');

        Route::get('/dashboard', TenantDashboard::class)->middleware('auth')->name('dashboard');
        Route::get('/users/invite', InviteUser::class)->middleware('auth')->name('users.invite');
        Route::get('/geography', GeographyExplorer::class)->middleware('auth')->name('geography');
    });
