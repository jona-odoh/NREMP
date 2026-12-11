<?php

use App\Livewire\Auth\Login;
use App\Livewire\Geography\GeographyExplorer;
use App\Livewire\Gis\MapPage;
use App\Livewire\Platform\CreateTenant;
use App\Livewire\Platform\Dashboard as PlatformDashboard;
use App\Livewire\Platform\TenantDetail;
use App\Livewire\Public\ReportForm;
use App\Livewire\Public\TrackReport;
use App\Livewire\Public\TrackResult;
use App\Models\User;
use App\Services\GeographyService;
use App\Services\PublicReportingService;
use App\Services\TenantContext;
use App\Services\TenantService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;

// Public / Federal Landing (or Subdomain Tenant Landing if resolved)
Route::get('/', function (
    TenantContext $tenantContext,
    GeographyService $geographyService,
    TenantService $tenantService,
    PublicReportingService $reportingService,
) {
    $tenant = $tenantContext->get();

    if ($tenant !== null) {
        return view('tenant.landing', [
            'tenant' => $tenant->load('state'),
            'metrics' => $tenantService->tenantMetrics($tenant),
            'reportStats' => $reportingService->publicStats($tenant),
        ]);
    }

    return view('public.landing', [
        'summary' => $geographyService->nationalSummary(),
        'tenants' => $tenantService->listTenants(),
        'reportStats' => $reportingService->publicStats(),
    ]);
})->name('home');

// Public Reporting & Tracking Routes (Guest, Tenant-Aware via ResolveTenant)
Route::get('/report', ReportForm::class)->name('public.report');
Route::get('/report/success/{tracking_code}', function (string $tracking_code) {
    $code = strtoupper(trim($tracking_code));

    return view('public.report-success', [
        'trackingCode' => $code,
        'trackUrl' => route('public.track.show', ['tracking_code' => $code]),
        'reportUrl' => route('public.report'),
    ]);
})->name('public.report.success');

Route::get('/track', TrackReport::class)->name('public.track');
Route::get('/track/{tracking_code}', TrackResult::class)->name('public.track.show');

// Customized Breeze (Blade + Livewire) Auth Routes
Route::middleware('guest')->group(function (): void {
    Route::get('/login', Login::class)->name('login');
});

Route::post('/logout', function (Request $request) {
    Auth::guard('web')->logout();
    $request->session()->invalidate();
    $request->session()->regenerateToken();

    return redirect()->route('home');
})->middleware('auth')->name('logout');

// Authenticated Redirect Dashboard
Route::get('/dashboard', function () {
    /** @var User $user */
    $user = Auth::user();

    if ($user->isSuperAdmin()) {
        return redirect()->route('platform.dashboard');
    }

    if ($user->tenant) {
        return redirect()->route('tenant.path.dashboard', ['tenantSlug' => $user->tenant->slug]);
    }

    return redirect()->route('home');
})->middleware('auth')->name('dashboard');

// Federal Platform Routes (Super Admin only)
Route::prefix('platform')
    ->name('platform.')
    ->middleware(['auth', 'superadmin'])
    ->group(function (): void {
        Route::get('/', PlatformDashboard::class)->name('dashboard');
        Route::get('/tenants/create', CreateTenant::class)->name('tenants.create');
        Route::get('/tenants/{tenant}', TenantDetail::class)->name('tenants.show');
    });

// National Geography Explorer & GIS Map (Authenticated)
Route::middleware('auth')->group(function (): void {
    Route::get('/geography', GeographyExplorer::class)->name('geography.index');
    Route::get('/map', MapPage::class)->name('map.index');
});
