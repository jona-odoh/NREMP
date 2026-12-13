<?php

use App\Enums\UserRole;
use App\Http\Controllers\PublicBlogController;
use App\Livewire\Api\ApiTokenManager;
use App\Livewire\Auth\Login;
use App\Livewire\Billing\BillingPage;
use App\Livewire\Blog\BlogForm;
use App\Livewire\Blog\BlogManager;
use App\Livewire\Dashboard\CollectorDashboard;
use App\Livewire\Dashboard\ComparisonView;
use App\Livewire\Dashboard\DeploymentChecklist;
use App\Livewire\Dashboard\FederalDashboard;
use App\Livewire\Dashboard\LgaDashboard;
use App\Livewire\Dashboard\StateDashboard;
use App\Livewire\Geography\GeographyExplorer;
use App\Livewire\Gis\MapPage;
use App\Livewire\Notifications\NotificationList;
use App\Livewire\Onboarding\TenantOnboarding;
use App\Livewire\Planning\CreateInvestmentPlan;
use App\Livewire\Planning\CreatePrioritisationRun;
use App\Livewire\Planning\InvestmentPlanDetail;
use App\Livewire\Planning\InvestmentPlanList;
use App\Livewire\Planning\PrioritisationDetail;
use App\Livewire\Planning\PrioritisationList;
use App\Livewire\Planning\ReportsHub;
use App\Livewire\Platform\CreateTenant;
use App\Livewire\Platform\Dashboard as PlatformDashboard;
use App\Livewire\Platform\TenantDetail;
use App\Livewire\Public\ReportForm;
use App\Livewire\Public\TrackReport;
use App\Livewire\Public\TrackResult;
use App\Mail\ContactFormSubmitted;
use App\Models\ReportExport;
use App\Models\State;
use App\Models\SubscriptionPlan;
use App\Models\User;
use App\Scopes\TenantScope;
use App\Services\BlogService;
use App\Services\DashboardService;
use App\Services\GeographyService;
use App\Services\OnboardingService;
use App\Services\PaymentService;
use App\Services\PublicReportingService;
use App\Services\TenantContext;
use App\Services\TenantService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Storage;

// Health Endpoint (No Auth — Monitoring)
Route::get('/health', function (): JsonResponse {
    $dbOk = false;
    try {
        DB::select('SELECT 1');
        $dbOk = true;
    } catch (Throwable) {
        $dbOk = false;
    }

    $cacheOk = false;
    try {
        Cache::put('remp:health', 'ok', 10);
        $cacheOk = Cache::get('remp:health') === 'ok';
    } catch (Throwable) {
        $cacheOk = false;
    }

    $queueOk = config('queue.default') !== '';
    $healthy = $dbOk && $cacheOk && $queueOk;

    return response()->json([
        'status' => $healthy ? 'ok' : 'degraded',
        'db' => $dbOk ? 'ok' : 'error',
        'cache' => $cacheOk ? 'ok' : 'error',
        'queue' => $queueOk ? 'ok' : 'error',
        'version' => 'v2.0',
    ], $healthy ? 200 : 503);
})->name('health');

// Public / Federal Landing (or Subdomain Tenant Landing if resolved)
Route::get('/', function (
    TenantContext $tenantContext,
    GeographyService $geographyService,
    TenantService $tenantService,
    PublicReportingService $reportingService,
    DashboardService $dashboardService,
    BlogService $blogService,
) {
    $tenant = $tenantContext->get();

    if ($tenant !== null) {
        return view('tenant.landing', [
            'tenant' => $tenant->load('state'),
            'metrics' => $tenantService->tenantMetrics($tenant),
            'reportStats' => $reportingService->publicStats($tenant),
        ]);
    }

    $plans = Cache::remember('public:landing:plans', now()->addMinutes(30), static function (): array {
        return SubscriptionPlan::query()
            ->where('is_active', true)
            ->orderBy('sort_order')
            ->get(['slug', 'name', 'price_ngn', 'max_users', 'max_communities', 'max_states'])
            ->map(static fn (SubscriptionPlan $p): array => [
                'slug' => $p->slug,
                'name' => $p->name,
                'price_ngn' => (float) $p->price_ngn,
                'max_users' => $p->max_users,
                'max_communities' => $p->max_communities,
                'max_states' => $p->max_states,
            ])
            ->keyBy('slug')
            ->all();
    });

    return view('public.landing', [
        'landingStats' => $dashboardService->getPublicLandingStats(),
        'plans' => $plans,
        'latestPosts' => $blogService->getLatestPublishedForLanding(3),
    ]);
})->name('home');

// Public Reporting & Tracking Routes (Guest, Tenant-Aware, Rate-Limited)
Route::get('/report', ReportForm::class)->middleware('throttle:10,60')->name('public.report');
Route::get('/report/success/{tracking_code}', function (string $tracking_code) {
    $code = strtoupper(trim($tracking_code));

    return view('public.report-success', [
        'trackingCode' => $code,
        'trackUrl' => route('public.track.show', ['tracking_code' => $code]),
        'reportUrl' => route('public.report'),
    ]);
})->name('public.report.success');

Route::get('/track', TrackReport::class)->middleware('throttle:30,60')->name('public.track');
Route::get('/track/{tracking_code}', TrackResult::class)->middleware('throttle:30,60')->name('public.track.show');

// Self-Serve Tenant Onboarding, Terms & Public Partner API Docs (Step 10)
Route::get('/register-tenant', TenantOnboarding::class)->name('onboarding.register');
Route::get('/onboarding/success', function (Request $request) {
    return view('onboarding.success', [
        'tenantSlug' => $request->query('tenant'),
    ]);
})->name('onboarding.success');
Route::get('/onboarding/verify-email/{id}/{hash}', function (int $id, string $hash, OnboardingService $onboardingService) {
    $user = User::withoutGlobalScope(TenantScope::class)->findOrFail($id);
    abort_unless(hash_equals(sha1($user->email), $hash), 403);

    $onboardingService->verifyEmail($user);
    Auth::login($user);

    return redirect()->route('onboarding.register', ['step' => 4]);
})->middleware('signed')->name('onboarding.verify-email');
Route::view('/how-it-works', 'public.how-it-works')->name('how-it-works');
Route::view('/features', 'public.features')->name('features');
Route::get('/contact', function () {
    return view('public.contact', [
        'states' => State::query()->orderBy('name')->get(['id', 'name']),
    ]);
})->name('contact');
Route::post('/contact', function (Request $request) {
    // Honeypot check: silently succeed if bot filled hidden field
    if ($request->filled('website')) {
        return redirect()->route('contact')->with('contact_success', 'Thank you. Your message has been received.');
    }

    $validated = $request->validate([
        'name' => ['required', 'string', 'min:2', 'max:150'],
        'email' => ['required', 'email', 'max:160'],
        'organisation' => ['required', 'string', 'min:2', 'max:180'],
        'state' => ['nullable', 'string', 'max:80'],
        'message' => ['required', 'string', 'min:10', 'max:3000'],
        'consent' => ['accepted'],
    ], [
        'consent.accepted' => 'You must agree to the Terms and Privacy Policy before sending a message.',
    ]);

    $recipient = (string) config('mail.from.address', 'hello@remp.com.ng');
    Mail::to($recipient)->queue(new ContactFormSubmitted(
        $validated['name'],
        $validated['email'],
        $validated['organisation'],
        $validated['state'] ?? null,
        $validated['message'],
    ));

    return redirect()->route('contact')->with('contact_success', 'Thank you. Our team will respond within 2 business days.');
})->middleware('throttle:5,60')->name('contact.submit');

Route::get('/pricing', function () {
    return view('public.pricing', [
        'plans' => SubscriptionPlan::query()->where('is_active', true)->orderBy('sort_order')->get(),
    ]);
})->name('pricing');
Route::view('/terms', 'public.terms')->name('terms');
Route::view('/privacy', 'public.privacy')->name('privacy');
Route::view('/cookies', 'public.cookies')->name('cookies');
Route::view('/refund-policy', 'public.refund-policy')->name('refund-policy');
Route::view('/api-docs', 'public.api-docs')->name('api-docs');

// Public Blog, RSS & Sitemap (Step 14)
Route::get('/sitemap.xml', [PublicBlogController::class, 'sitemap'])->name('sitemap');
Route::get('/blog', [PublicBlogController::class, 'index'])->name('blog.index');
Route::get('/blog/feed.xml', [PublicBlogController::class, 'feed'])->name('blog.feed');
Route::get('/blog/search', [PublicBlogController::class, 'search'])->name('blog.search');
Route::get('/blog/category/{slug}', [PublicBlogController::class, 'category'])->name('blog.category');
Route::get('/blog/tag/{slug}', [PublicBlogController::class, 'tag'])->name('blog.tag');
Route::middleware('auth')->group(function (): void {
    Route::get('/blog/manage', BlogManager::class)->name('blog.manage.index');
    Route::get('/blog/create', BlogForm::class)->name('blog.manage.create');
    Route::get('/blog/{post}/edit', BlogForm::class)->name('blog.manage.edit');
});
Route::get('/blog/{slug}', [PublicBlogController::class, 'show'])->name('blog.show');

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

// Smart Authenticated Role Dashboard Router
Route::get('/dashboard', function () {
    /** @var User $user */
    $user = Auth::user();

    if ($user->isSuperAdmin()) {
        return redirect()->route('super-admin.dashboard');
    }

    if ($user->hasRoleInTenant(UserRole::FieldCollector)) {
        return redirect()->route('dashboard.collector');
    }

    if ($user->hasRoleInTenant(UserRole::LgaOfficer)) {
        $assigned = is_array($user->assigned_lga_ids) ? $user->assigned_lga_ids : [];
        $firstLga = $user->lga_id ?? ($assigned[0] ?? null);
        if ($firstLga !== null) {
            return redirect()->route('dashboard.lga', ['lgaId' => (int) $firstLga]);
        }
    }

    if ($user->state_id !== null) {
        return redirect()->route('dashboard.state', ['stateId' => $user->state_id]);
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

// National Geography Explorer, GIS Map, Dashboards & Federal Planning (Authenticated)
Route::middleware('auth')->group(function (): void {
    Route::get('/dashboard/federal', FederalDashboard::class)->name('dashboard.federal');
    Route::get('/dashboard/state/{stateId}', StateDashboard::class)->name('dashboard.state');
    Route::get('/dashboard/lga/{lgaId}', LgaDashboard::class)->name('dashboard.lga');
    Route::get('/dashboard/collector', CollectorDashboard::class)->name('dashboard.collector');
    Route::get('/compare', ComparisonView::class)->name('compare');
    Route::get('/admin/deployment-checklist', DeploymentChecklist::class)->name('admin.deployment-checklist');
    Route::get('/notifications', NotificationList::class)->name('notifications.index');
    Route::get('/api-tokens', ApiTokenManager::class)->name('api-tokens.index');

    // Tenant Billing & Paystack Callback (Step 9)
    Route::get('/billing', BillingPage::class)->name('billing.index');
    Route::get('/billing/callback', function (Request $request, PaymentService $paymentService) {
        $reference = (string) $request->query('reference', '');
        /** @var User $user */
        $user = Auth::user();
        $result = $paymentService->verifyPaystack($reference, $user);

        return redirect()->route('billing.index')
            ->with($result['success'] ? 'status' : 'error', $result['message']);
    })->name('billing.callback');

    Route::get('/geography', GeographyExplorer::class)->name('geography.index');
    Route::get('/map', MapPage::class)->name('map.index');

    Route::get('/prioritisation', PrioritisationList::class)->name('prioritisation.index');
    Route::get('/prioritisation/create', CreatePrioritisationRun::class)->name('prioritisation.create');
    Route::get('/prioritisation/{run}', PrioritisationDetail::class)->name('prioritisation.show');
    Route::get('/plans', InvestmentPlanList::class)->name('plans.index');
    Route::get('/plans/create', CreateInvestmentPlan::class)->name('plans.create');
    Route::get('/plans/{plan}', InvestmentPlanDetail::class)->name('plans.show');
    Route::get('/reports', ReportsHub::class)->name('reports.index');

    Route::get('/reports/exports/{export}/download', function (int $export) {
        /** @var User $user */
        $user = Auth::user();
        $reportExport = ReportExport::withoutGlobalScope(TenantScope::class)->findOrFail($export);
        abort_unless(Gate::forUser($user)->allows('view', $reportExport), 403);
        abort_if($reportExport->file_path === null || ! Storage::disk('public')->exists($reportExport->file_path), 404);

        return Storage::disk('public')->download($reportExport->file_path);
    })->middleware('signed')->name('reports.exports.download');
});
