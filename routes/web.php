<?php

use App\Livewire\Auth\Login;
use App\Livewire\Geography\GeographyExplorer;
use App\Livewire\Platform\CreateTenant;
use App\Livewire\Platform\Dashboard as PlatformDashboard;
use App\Livewire\Platform\TenantDetail;
use App\Models\User;
use App\Services\GeographyService;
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
) {
    $tenant = $tenantContext->get();

    if ($tenant !== null) {
        return view('tenant.landing', [
            'tenant' => $tenant->load('state'),
            'metrics' => $tenantService->tenantMetrics($tenant),
        ]);
    }

    return view('public.landing', [
        'summary' => $geographyService->nationalSummary(),
        'tenants' => $tenantService->listTenants(),
    ]);
})->name('home');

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

// National Geography Explorer (Authenticated)
Route::middleware('auth')->group(function (): void {
    Route::get('/geography', GeographyExplorer::class)->name('geography.index');
});
