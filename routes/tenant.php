<?php

use App\Livewire\Assessment\ApplianceLibrary;
use App\Livewire\Assessment\AssessmentDetail;
use App\Livewire\Assessment\AssessmentForm;
use App\Livewire\Assessment\AssessmentList;
use App\Livewire\Assessment\AssessmentParameters;
use App\Livewire\Assessment\SolarProfiles;
use App\Livewire\Billing\BillingPage;
use App\Livewire\Blog\BlogForm;
use App\Livewire\Blog\BlogManager;
use App\Livewire\Dashboard\CollectorDashboard;
use App\Livewire\Dashboard\ComparisonView;
use App\Livewire\Dashboard\LgaDashboard;
use App\Livewire\Dashboard\StateDashboard;
use App\Livewire\Field\BulkImport;
use App\Livewire\Field\FieldVisitForm;
use App\Livewire\Field\MyVisits;
use App\Livewire\Field\VerificationQueue;
use App\Livewire\Field\VisitDetail;
use App\Livewire\Geography\GeographyExplorer;
use App\Livewire\Gis\MapPage;
use App\Livewire\Planning\CreateInvestmentPlan;
use App\Livewire\Planning\CreatePrioritisationRun;
use App\Livewire\Planning\InvestmentPlanDetail;
use App\Livewire\Planning\InvestmentPlanList;
use App\Livewire\Planning\PrioritisationDetail;
use App\Livewire\Planning\PrioritisationList;
use App\Livewire\Planning\ReportsHub;
use App\Livewire\Recommendation\CostTemplates;
use App\Livewire\Recommendation\GenerateRecommendation;
use App\Livewire\Recommendation\RecommendationDetail;
use App\Livewire\Recommendation\RecommendationList;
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
        Route::middleware(['auth', 'subscription.active'])->group(function (): void {
            Route::get('/dashboard', TenantDashboard::class)->name('dashboard');
            Route::get('/users/invite', InviteUser::class)->name('users.invite');
            Route::get('/geography', GeographyExplorer::class)->name('geography');

            // Field Collection & Verification (Step 3)
            Route::get('/field/queue', VerificationQueue::class)->name('field.queue');
            Route::get('/field/visits', MyVisits::class)->name('field.visits');
            Route::get('/field/visits/create', FieldVisitForm::class)->name('field.visits.create');
            Route::get('/field/visits/{visit}', VisitDetail::class)->name('field.visits.show');
            Route::get('/field/visits/{visit}/edit', FieldVisitForm::class)->name('field.visits.edit');
            Route::get('/field/import', BulkImport::class)->name('field.import');

            // GIS Map (Step 4)
            Route::get('/map', MapPage::class)->name('map');

            // Energy Needs Assessment & Settings (Step 5)
            Route::get('/assessments', AssessmentList::class)->name('assessments.index');
            Route::get('/assessments/create', AssessmentForm::class)->name('assessments.create');
            Route::get('/assessments/{assessment}', AssessmentDetail::class)->name('assessments.show');
            Route::get('/assessments/{assessment}/edit', AssessmentForm::class)->name('assessments.edit');
            Route::get('/settings/assessment-parameters', AssessmentParameters::class)->name('settings.parameters');
            Route::get('/settings/appliances', ApplianceLibrary::class)->name('settings.appliances');
            Route::get('/settings/solar-profiles', SolarProfiles::class)->name('settings.solar');

            // Recommendations & Costing (Step 6)
            Route::get('/recommendations', RecommendationList::class)->name('recommendations.index');
            Route::get('/recommendations/generate', GenerateRecommendation::class)->name('recommendations.generate');
            Route::get('/recommendations/{recommendation}', RecommendationDetail::class)->name('recommendations.show');
            Route::get('/settings/cost-templates', CostTemplates::class)->name('settings.cost-templates');

            // Prioritisation, Investment Planning & Reporting (Step 7)
            Route::get('/prioritisation', PrioritisationList::class)->name('prioritisation.index');
            Route::get('/prioritisation/create', CreatePrioritisationRun::class)->name('prioritisation.create');
            Route::get('/prioritisation/{run}', PrioritisationDetail::class)->name('prioritisation.show');
            Route::get('/plans', InvestmentPlanList::class)->name('plans.index');
            Route::get('/plans/create', CreateInvestmentPlan::class)->name('plans.create');
            Route::get('/plans/{plan}', InvestmentPlanDetail::class)->name('plans.show');
            Route::get('/reports', ReportsHub::class)->name('reports.index');

            // Role Dashboards & Comparison (Step 8)
            Route::get('/dashboard/state/{stateId}', StateDashboard::class)->name('dashboard.state');
            Route::get('/dashboard/lga/{lgaId}', LgaDashboard::class)->name('dashboard.lga');
            Route::get('/dashboard/collector', CollectorDashboard::class)->name('dashboard.collector');
            Route::get('/compare', ComparisonView::class)->name('compare');

            // Tenant Subscription & Billing (Step 9 — exempt from paywall redirect)
            Route::get('/billing', BillingPage::class)->name('billing');

            // Tenant Blog CMS (Step 14)
            Route::get('/blog', BlogManager::class)->name('blog.index');
            Route::get('/blog/create', BlogForm::class)->name('blog.create');
            Route::get('/blog/{post}/edit', BlogForm::class)->name('blog.edit');
        });
    });

// Path-based Tenancy: remp.com.ng/{slug}
Route::prefix('{tenantSlug}')
    ->where(['tenantSlug' => '^(?!login|logout|dashboard|platform|super-admin|billing|register-tenant|onboarding|how-it-works|features|blog|sitemap\.xml|contact|terms|privacy|cookies|refund-policy|api-docs|notifications|api-tokens|geography|field|map|assessments|recommendations|prioritisation|plans|reports|compare|admin|health|settings|up|api|livewire|horizon)[a-z0-9-]+$'])
    ->middleware(['tenant.resolve'])
    ->name('tenant.path.')
    ->group(function (): void {
        Route::get('/', function (
            TenantContext $tenantContext,
            TenantService $tenantService,
        ) {
            $tenant = $tenantContext->get();
            abort_if($tenant === null, 404);

            return view('tenant.landing', [
                'tenant' => $tenant->load('state'),
                'metrics' => $tenantService->tenantMetrics($tenant),
            ]);
        })->name('landing');

        Route::middleware(['auth', 'subscription.active'])->group(function (): void {
            Route::get('/dashboard', TenantDashboard::class)->name('dashboard');
            Route::get('/users/invite', InviteUser::class)->name('users.invite');
            Route::get('/geography', GeographyExplorer::class)->name('geography');

            // Field Collection & Verification (Step 3)
            Route::get('/field/queue', VerificationQueue::class)->name('field.queue');
            Route::get('/field/visits', MyVisits::class)->name('field.visits');
            Route::get('/field/visits/create', FieldVisitForm::class)->name('field.visits.create');
            Route::get('/field/visits/{visit}', VisitDetail::class)->name('field.visits.show');
            Route::get('/field/visits/{visit}/edit', FieldVisitForm::class)->name('field.visits.edit');
            Route::get('/field/import', BulkImport::class)->name('field.import');

            // GIS Map (Step 4)
            Route::get('/map', MapPage::class)->name('map');

            // Energy Needs Assessment & Settings (Step 5)
            Route::get('/assessments', AssessmentList::class)->name('assessments.index');
            Route::get('/assessments/create', AssessmentForm::class)->name('assessments.create');
            Route::get('/assessments/{assessment}', AssessmentDetail::class)->name('assessments.show');
            Route::get('/assessments/{assessment}/edit', AssessmentForm::class)->name('assessments.edit');
            Route::get('/settings/assessment-parameters', AssessmentParameters::class)->name('settings.parameters');
            Route::get('/settings/appliances', ApplianceLibrary::class)->name('settings.appliances');
            Route::get('/settings/solar-profiles', SolarProfiles::class)->name('settings.solar');

            // Recommendations & Costing (Step 6)
            Route::get('/recommendations', RecommendationList::class)->name('recommendations.index');
            Route::get('/recommendations/generate', GenerateRecommendation::class)->name('recommendations.generate');
            Route::get('/recommendations/{recommendation}', RecommendationDetail::class)->name('recommendations.show');
            Route::get('/settings/cost-templates', CostTemplates::class)->name('settings.cost-templates');

            // Prioritisation, Investment Planning & Reporting (Step 7)
            Route::get('/prioritisation', PrioritisationList::class)->name('prioritisation.index');
            Route::get('/prioritisation/create', CreatePrioritisationRun::class)->name('prioritisation.create');
            Route::get('/prioritisation/{run}', PrioritisationDetail::class)->name('prioritisation.show');
            Route::get('/plans', InvestmentPlanList::class)->name('plans.index');
            Route::get('/plans/create', CreateInvestmentPlan::class)->name('plans.create');
            Route::get('/plans/{plan}', InvestmentPlanDetail::class)->name('plans.show');
            Route::get('/reports', ReportsHub::class)->name('reports.index');

            // Role Dashboards & Comparison (Step 8)
            Route::get('/dashboard/state/{stateId}', StateDashboard::class)->name('dashboard.state');
            Route::get('/dashboard/lga/{lgaId}', LgaDashboard::class)->name('dashboard.lga');
            Route::get('/dashboard/collector', CollectorDashboard::class)->name('dashboard.collector');
            Route::get('/compare', ComparisonView::class)->name('compare');

            // Tenant Subscription & Billing (Step 9 — exempt from paywall redirect)
            Route::get('/billing', BillingPage::class)->name('billing');

            // Tenant Blog CMS (Step 14)
            Route::get('/blog', BlogManager::class)->name('blog.index');
            Route::get('/blog/create', BlogForm::class)->name('blog.create');
            Route::get('/blog/{post}/edit', BlogForm::class)->name('blog.edit');
        });
    });
