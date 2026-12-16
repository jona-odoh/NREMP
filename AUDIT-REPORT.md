# REMP Full Codebase Audit Report

- **Audit Date:** 2026-12-14
- **Workspace Audited:** `C:\xampp\htdocs\NREMP` (Read-only audit — no code modified)
- **Framework / Runtime:** Laravel `13.46.0`, PHP `8.4.27` (ZTS x64), MySQL (`nremp`), Tailwind CSS v4 + Vite 7, Blade + Livewire `4.4` + Alpine.js
- **Codebase Size (`app/` + `resources/`):** **337** PHP/Blade files, **30,664** lines of code
- **Totals:** **206** registered routes (`185+` app routes excluding framework internals), **35** Eloquent Models, **43** migrations (all `[Ran]`), **28** Services, **12** Actions, **20** Policies, **57** Livewire Components, **85** Pest test files (**111** tests total)

---

## Executive Summary

REMP v2.0 + SaaS is a substantially built, domain-organized Laravel 13 monolith covering national rural electrification reporting, field verification, GIS mapping, energy demand calculation, rule-based recommendations, Naira CAPEX estimation, weighted prioritisation, phased investment plans, multi-tenant SaaS subscriptions (Paystack), dynamic RBAC, a Blog/News CMS, and Discord error monitoring. All 43 migrations are applied, Larastan Level 6 reports zero errors, Laravel Pint passes, Vite builds cleanly, and 111 Pest tests pass. **Is it launch-ready today? No — not until 2 high-impact runtime bugs uncovered by this audit are patched:** `assessment-form.blade.php:43` (`$st->id`) and `field-visit-form.blade.php:78,85,92,99` (`$state->id`, `$lga->id`, `$ward->id`, `$community->id`) still use object-property access on plain arrays returned by `GeographyLookupService` (the exact same class of bug that just crashed `/map` in production). In addition, `.env.example` is missing `PAYSTACK_*` keys, password reset / self-service user registration views are omitted beyond `/register-tenant`, and local Windows PHP requires a `curl.cainfo` CA bundle for live Discord TLS delivery.

---

## 1. Project Overview

- **Purpose:** National Rural Electrification Needs Assessment and Planning Platform (REMP v2.0) for Nigeria — scaling from the Kogi pilot (Okene, Idah, Kabba/Bunu) to all 36 States + FCT, 774 LGAs, Wards, and 100,000+ communities.
- **Users:** Public citizens (anonymous reporting & tracking), Super Admin (SaaS platform owner), Federal Planners (Ministry of Power / REA), State Admins, Energy Analysts, LGA Officers, Field Collectors, Stakeholder Viewers, and API Partners (NGOs/developers).
- **Verified Stack (`composer.json`):**
  - `laravel/framework: ^13.0`, `livewire/livewire: ^4.4`, `laravel/sanctum: ^4.5`, `laravel/horizon: ^5.52`
  - `spatie/laravel-permission: ^8.6` (Teams enabled), `spatie/laravel-activitylog: ^5.1`
  - `barryvdh/laravel-dompdf: ^3.1`, `maatwebsite/excel: ^4.0`
  - Dev tooling: `pestphp/pest: ^4.7`, `larastan/larastan: ^3.16` (Level 6), `laravel/pint: ^1.27`
  - Frontend: Tailwind CSS v4, Vite 7, Alpine.js, Leaflet + MarkerCluster, Chart.js (no Filament, no Inertia/Vue/React).

---

## 2. Architecture

- **Tenancy Model:** Single MySQL database with row-level isolation via `App\Traits\BelongsToTenant` and `App\Scopes\TenantScope` (`app/Scopes/TenantScope.php`). Hierarchy: `Platform` (Super Admin) > `Federal` > `State` / `LGA` / `Partner` via `tenants.tenant_type` and `tenants.parent_tenant_id`. Dual tenant resolution in `App\Http\Middleware\ResolveTenant` supports both `{slug}.remp.com.ng` subdomains and `/{tenantSlug}/*` path prefixes.
- **RBAC:** Spatie Permission v8 with `teams => true` (`team_id = tenant_id`, Federal/Super Admin team = `0`). Dynamic Role Builder (`App\Livewire\SuperAdmin\RoleBuilder`) backed by `App\Services\PermissionCatalog`.
- **Service Layer Rule:** Business logic lives in `app/Services/` (28 classes) and `app/Actions/` (12 classes). Livewire components handle UI state and validation only.
- **Request Flow:** `ResolveTenant` (global `web` middleware) → `auth` → `subscription.active` (`CheckSubscription` paywall) / `superadmin` (`EnsureSuperAdmin`) → Livewire component / Controller → Policy (`Gate`) → Service → Eloquent (`TenantScope`).

---

## 3. Module-by-Module Audit (Steps 1–15)

### Step 1: Scaffold + Tenancy + Geography
- **Files:** `app/Models/{Tenant,State,Lga,Ward,Community,User}.php`, `app/Scopes/TenantScope.php`, `app/Traits/BelongsToTenant.php`, `app/Services/{TenantService,TenantContext,GeographyService,GeographyLookupService}.php`, `app/Actions/{CreateTenant,SeedTenantGeography,InviteTenantUser}.php`, `app/Livewire/Geography/GeographyExplorer.php`, `app/Livewire/Platform/{Dashboard,CreateTenant,TenantDetail}.php`, `app/Livewire/Tenant/{Dashboard,InviteUser}.php`, `database/seeders/{StateSeeder,LgaSeeder,WardSeeder,CommunitySeeder,TenantSeeder,Data/NigeriaGazette}.php`.
- **Routes:** `/geography`, `/{tenantSlug}/geography`, `/platform/*`, `/api/geography/{states,lgas,wards,communities}`.
- **Tables:** `tenants`, `states`, `lgas`, `wards`, `communities`, `users`.
- **Status:** **Complete**.
- **Gaps / Bugs:** `GeographyLookupService` returns plain arrays (fixed in Step 9), but 2 downstream Blade views (`assessment-form.blade.php`, `field-visit-form.blade.php`) still use `->id` object access (see Section 10).

### Step 2: Public Reporting Portal
- **Files:** `app/Models/PublicReport.php` (194 lines), `app/Services/{PublicReportingService,SmsReportingService}.php`, `app/Actions/{CreatePublicReport,FindReportByTrackingCode}.php`, `app/Livewire/Public/{ReportForm,TrackReport,TrackResult}.php`, `app/Jobs/DispatchPublicReportConfirmation.php`, `resources/views/livewire/public/*.blade.php`, `resources/js/geography.js`.
- **Routes:** `GET /report`, `GET /report/success/{tracking_code}`, `GET /track`, `GET /track/{tracking_code}`, `POST /api/v1/sms/inbound`, plus `/{tenantSlug}/report*` and `/{tenantSlug}/track*`.
- **Tables:** `public_reports`, `report_sequences`.
- **Status:** **Complete**.
- **Gaps / Bugs:** SMS outbound confirmation (`DispatchPublicReportConfirmation`) is intentionally a log-only stub (no Termii/Africa's Talking gateway wired).

### Step 3: Field Collection + Verification
- **Files:** `app/Models/{FieldVisit,VerificationLog,FieldDraft}.php`, `app/Services/{FieldCollectionService,VerificationService,BulkImportService}.php`, `app/Actions/{CreateFieldVisit,SubmitFieldVisit,SyncFieldDraft,VerifyFieldVisit,VerifyPublicReport,RejectPublicReport}.php`, `app/Livewire/Field/{VerificationQueue,ReportDetail,MyVisits,FieldVisitForm,VisitDetail,BulkImport}.php`, `resources/js/field-drafts.js`.
- **Routes:** `/{tenantSlug}/field/{queue,reports/{report},visits,visits/create,visits/{visit},visits/{visit}/edit,import}`, `GET /api/v1/field/drafts`, `POST /api/v1/field/drafts/sync`.
- **Tables:** `field_visits`, `verification_logs`, `field_drafts`.
- **Status:** **Partial (1 active Blade bug)**.
- **Gaps / Bugs:** **BUG** in `resources/views/livewire/field/field-visit-form.blade.php:78,85,92,99` — accesses `$state->id`, `$lga->id`, `$ward->id`, `$community->id` while `FieldVisitForm.php:392` passes arrays from `GeographyLookupService::getStates()`.

### Step 4: GIS Map
- **Files:** `app/Models/{GeoBoundary,MapCache}.php`, `app/Services/{GisService,GeoBoundaryService}.php`, `app/Actions/GetMapData.php`, `app/Livewire/Gis/MapPage.php` (146 lines), `resources/views/livewire/gis/map-page.blade.php` (199 lines), `resources/js/map/{map,markers,boundaries}.js`, `database/seeders/GeoBoundarySeeder.php`.
- **Routes:** `GET /map`, `GET /{tenantSlug}/map`, `GET /api/v1/map/{national,state/{state_id},lga/{lga_id},communities,community/{community_id},boundaries}`.
- **Tables:** `geo_boundaries`, `map_cache`.
- **Status:** **Complete** (after `/map` hotfix).
- **Gaps / Bugs:** `GeoBoundarySeeder` stores simplified bounding-box rectangle GeoJSON placeholders rather than real OSM administrative boundary polygons.

### Step 5: Needs Assessment Engine
- **Files:** `app/Models/{Appliance,SolarProfile,AssessmentParameter,Assessment,AssessmentInstitution}.php`, `app/Services/AssessmentService.php` (715 lines), `app/Livewire/Assessment/{AssessmentList,AssessmentForm,AssessmentDetail,AssessmentParameters,ApplianceLibrary,SolarProfiles}.php`, `database/seeders/{ApplianceSeeder,SolarProfileSeeder}.php`.
- **Routes:** `/{tenantSlug}/assessments*`, `/{tenantSlug}/settings/{assessment-parameters,appliances,solar-profiles}`.
- **Tables:** `appliances`, `solar_profiles`, `assessment_parameters`, `assessments`, `assessment_institutions`.
- **Status:** **Partial (1 active Blade bug)**.
- **Gaps / Bugs:** **BUG** in `resources/views/livewire/assessment/assessment-form.blade.php:43` — accesses `$st->id` and `$st->name` on plain arrays from `GeographyLookupService::getStates()`. Note: the engine class is named `AssessmentService.php` (not `NeedsAssessmentService`).

### Step 6: Recommendation + Cost Estimation + Prioritisation + Investment Plans
- **Files:** `app/Models/{CostTemplate,CostItem,Recommendation,CostEstimate,PrioritisationRun,PrioritisationEntry,InvestmentPlan,InvestmentPlanItem,ReportExport}.php`, `app/Services/{RecommendationService,CostingService,PrioritisationService,InvestmentPlanService,ReportService}.php`, `app/Livewire/Recommendation/*`, `app/Livewire/Planning/*`, `app/Jobs/GenerateReport.php`, `resources/views/reports/pdf/*.blade.php`.
- **Routes:** `/{tenantSlug}/recommendations*`, `/{tenantSlug}/settings/cost-templates`, `/prioritisation*`, `/plans*`, `/reports`, `/reports/exports/{export}/download` (+ tenant-prefixed equivalents).
- **Tables:** `cost_templates`, `cost_items`, `recommendations`, `cost_estimates`, `prioritisation_runs`, `prioritisation_entries`, `investment_plans`, `investment_plan_items`, `report_exports`.
- **Status:** **Complete**.
- **Gaps / Bugs:** PDF templates in `resources/views/reports/pdf/` use inline hex colors (expected and required for Dompdf, which does not parse Tailwind CSS v4 variables).

### Step 7: Roles & Permissions
- **Files:** `app/Services/PermissionCatalog.php` (113 lines), `app/Enums/UserRole.php`, `app/Policies/*` (20 policy files), `app/Livewire/SuperAdmin/{RoleBuilder,UserRoles}.php`, `database/seeders/RoleSeeder.php`.
- **Routes:** `GET /super-admin/roles`, `GET /super-admin/user-roles`.
- **Tables:** `roles`, `permissions`, `model_has_roles`, `model_has_permissions`, `role_has_permissions`.
- **Status:** **Complete**.
- **Gaps / Bugs:** No dedicated Policy class for `ErrorLog` or `DeletionRequest` (both are gated directly via `superadmin` middleware + `abort_unless($user->isSuperAdmin(), 403)`).

### Step 8: Dashboards & Comparison
- **Files:** `app/Services/DashboardService.php` (813 lines), `app/Models/DashboardCache.php`, `app/Livewire/Dashboard/{FederalDashboard,StateDashboard,LgaDashboard,CollectorDashboard,ComparisonView,DeploymentChecklist}.php`, `resources/js/charts.js`, `app/Console/Commands/RempBackupCommand.php`.
- **Routes:** `GET /dashboard` (smart role router), `GET /dashboard/{federal,state/{stateId},lga/{lgaId},collector}`, `GET /compare`, `GET /admin/deployment-checklist`, `GET /health`.
- **Tables:** `dashboard_cache`.
- **Status:** **Complete**.
- **Gaps / Bugs:** None detected in tests (`PerformanceTest` verifies `<20` queries on Federal dashboard).

### Step 9: Audit Fixes & SaaS Restructure
- **Found Fixes:**
  1. `GeographyLookupService` refactored to cache plain arrays instead of Eloquent Collections (tested in `AuditFixesTest.php`).
  2. Livewire `mount()` model-binding signatures aligned across detail views (`InvestmentPlanDetail`, `PrioritisationDetail`, `AssessmentDetail`, `RecommendationDetail`, `StateDashboard`, `LgaDashboard`).
  3. `/map` hotfix (`MapPage.php` + `map-page.blade.php` + `MapPageTest.php`) fixed `Attempt to read property "id" on array`.
  4. Step 15 verification fixes (`ErrorLogService` `WeakMap` dedupe, short `sk_live_` regex, `SendDiscordErrorWebhook` URL redaction + `CURLSSLOPT_NATIVE_CA`).

### Step 10: Payments / Billing / Onboarding / Notifications / Partner API
- **Files:** `app/Models/{SubscriptionPlan,TenantSubscription,Payment}.php`, `app/Services/{SubscriptionService,PaymentService,OnboardingService,NotificationService,PartnerApiService}.php`, `app/Livewire/Billing/BillingPage.php`, `app/Livewire/Onboarding/TenantOnboarding.php`, `app/Livewire/Notifications/{NotificationBell,NotificationList}.php`, `app/Livewire/Api/ApiTokenManager.php`, `app/Console/Commands/{ExpireSubscriptionsCommand,NotifyExpiringSubscriptionsCommand}.php`.
- **Routes:** `/billing`, `/billing/callback`, `POST /api/webhooks/paystack`, `/register-tenant`, `/onboarding/success`, `/onboarding/verify-email/{id}/{hash}`, `/notifications`, `/api-tokens`, `/api/v1/{health,communities,communities/{id},assessments,recommendations,prioritisation,states}`.
- **Tables:** `subscription_plans`, `tenant_subscriptions`, `payments`, `notifications`, `personal_access_tokens`.
- **Status:** **Partial**.
- **Gaps / Bugs:**
  - `.env.example` is missing `PAYSTACK_PUBLIC_KEY`, `PAYSTACK_SECRET_KEY`, `PAYSTACK_PAYMENT_URL`, and `PAYSTACK_WEBHOOK_SECRET` (referenced in `config/services.php` / `PaymentService.php`).
  - No dedicated downloadable PDF **invoice** generator for completed Paystack payments (payment history table exists, no invoice PDF).
  - Refund requests on `/billing` log an activity entry only — there is no dedicated `refund_requests` table or Super Admin refund approval UI.

### Step 11: Super Admin Console
- **Files:** `app/Services/{SuperAdminService,DeletionService,ErrorLogService}.php`, `app/Models/{DeletionRequest,ErrorLog}.php`, `app/Livewire/SuperAdmin/{SuperAdminDashboard,SuperAdminTenantList,TenantForm,RoleBuilder,UserRoles,PlanList,PlanForm,PaymentList,DeletionRequestList,ErrorLogList}.php`.
- **Routes:** `GET /super-admin/{dashboard,tenants,tenants/create,tenants/{tenant}/edit,roles,user-roles,plans,plans/create,plans/{plan}/edit,payments,deletion-requests,blog,blog/create,blog/{post}/edit,error-logs}`.
- **Tables:** `deletion_requests`, `error_logs`, `tenants`, `subscription_plans`, `payments`.
- **Status:** **Complete**.
- **Gaps / Bugs:** User management is scoped to role assignment (`UserRoles.php`) and tenant user invitations (`InviteUser.php`); there is no standalone Super Admin "Create/Edit/Suspend arbitrary user" CRUD screen.

### Steps 12 & 13 / 13b: Public Pages, Anti-Slop, Images & Legal Compliance
- **Files:** `resources/views/layouts/public.blade.php` (188 lines), `resources/views/public/{landing,how-it-works,features,pricing,contact,api-docs,terms,privacy,cookies,refund-policy,report-success,sitemap}.blade.php`, `resources/views/components/{cookie-banner,plan-comparison}.blade.php`, `app/Mail/ContactFormSubmitted.php`, `resources/js/public.js`.
- **Routes:** `/`, `/how-it-works`, `/features`, `/pricing`, `/api-docs`, `/contact` (GET + POST `throttle:5,60`), `/terms`, `/privacy`, `/cookies`, `/refund-policy`.
- **Tables:** `public_reports.consent_at`, `users.consent_at`, `deletion_requests`.
- **Status:** **Complete**.
- **Gaps / Bugs:** Unused stock Laravel `resources/views/welcome.blade.php` still exists in the repo (not routed, contains raw hex). No `/forgot-password` or `/reset-password` routes/views (only `/login`, `/logout`, and `/register-tenant`).

### Step 14: Blog / News CMS + Share Icons
- **Files:** `app/Models/{BlogCategory,BlogPost,BlogPostTag}.php`, `app/Policies/BlogPostPolicy.php`, `app/Services/BlogService.php` (367 lines), `app/Http/Controllers/PublicBlogController.php` (173 lines), `app/Livewire/Blog/{BlogManager,BlogForm}.php`, `resources/views/public/blog/{index,show,category,tag,search,feed}.blade.php`, `resources/views/components/share-buttons.blade.php`, `database/seeders/BlogSeeder.php`.
- **Routes:** `/blog`, `/blog/feed.xml`, `/blog/search`, `/blog/category/{slug}`, `/blog/tag/{slug}`, `/blog/{slug}`, `/sitemap.xml`, `/blog/manage`, `/blog/create`, `/blog/{post}/edit`, `/super-admin/blog*`, `/{tenantSlug}/blog*`.
- **Tables:** `blog_categories`, `blog_posts`, `blog_post_tags`, `blog_post_blog_post_tag`.
- **Status:** **Complete**.
- **Gaps / Bugs:** No factories exist for `BlogPost` / `BlogCategory` / `BlogPostTag` (tests use `BlogSeeder` and `BlogService`).

### Step 15: Discord Error Logging + Viewer
- **Files:** `app/Logging/{DiscordLogger,CreateDiscordLogger}.php`, `app/Jobs/SendDiscordErrorWebhook.php`, `app/Services/ErrorLogService.php`, `app/Models/ErrorLog.php`, `app/Console/Commands/TestDiscordErrorCommand.php`, `app/Livewire/SuperAdmin/ErrorLogList.php`, `config/logging.php`, `bootstrap/app.php`, `app/Providers/AppServiceProvider.php`.
- **Routes:** `GET /super-admin/error-logs`.
- **Tables:** `error_logs`.
- **Status:** **Complete (code) / Blocked locally on Windows TLS**.
- **Gaps / Bugs:** Code passes all 9 unit/feature tests, but live outbound HTTPS from local Windows XAMPP fails with `cURL error 60` (`SEC_E_UNTRUSTED_ROOT`) until `C:\xampp\php\php.ini` sets `curl.cainfo` to a trusted CA bundle.

---

## 4. Master Inventory Tables

### A. Master Route Table (Grouped Summary — 206 Total Registered Routes)

| Method | URI | Name | Middleware | Controller / Livewire | Access |
| --- | --- | --- | --- | --- | --- |
| GET | `/` | `home` | `web` | Closure (`public.landing` / `tenant.landing`) | Public |
| GET | `/how-it-works`, `/features`, `/pricing`, `/api-docs` | `how-it-works`, `features`, `pricing`, `api-docs` | `web` | View / Closure | Public |
| GET, POST | `/contact` | `contact`, `contact.submit` | `web`, `throttle:5,60` (POST) | Closure (`ContactFormSubmitted`) | Public |
| GET | `/terms`, `/privacy`, `/cookies`, `/refund-policy` | `terms`, `privacy`, `cookies`, `refund-policy` | `web` | ViewController | Public |
| GET | `/report`, `/report/success/{tracking_code}`, `/track`, `/track/{tracking_code}` | `public.report*`, `public.track*` | `web`, `throttle` | `ReportForm`, `TrackReport`, `TrackResult` | Public |
| GET | `/register-tenant`, `/onboarding/success`, `/onboarding/verify-email/{id}/{hash}` | `onboarding.*` | `web`, `signed` (verify) | `TenantOnboarding`, Closure | Public |
| GET | `/blog`, `/blog/{slug}`, `/blog/category/{slug}`, `/blog/tag/{slug}`, `/blog/search`, `/blog/feed.xml`, `/sitemap.xml` | `blog.*`, `sitemap` | `web` | `PublicBlogController` | Public |
| GET | `/health`, `/up` | `health` | `web` | Closure | Public |
| GET, POST | `/login`, `/logout` | `login`, `logout` | `web`, `guest` / `auth` | `Login`, Closure | Auth |
| GET | `/dashboard`, `/dashboard/{federal,state/{stateId},lga/{lgaId},collector}`, `/compare` | `dashboard*`, `compare` | `web`, `auth` | Role Router, Dashboard Livewire | Auth |
| GET | `/geography`, `/map`, `/prioritisation*`, `/plans*`, `/reports*`, `/billing*`, `/notifications`, `/api-tokens`, `/blog/{manage,create,{post}/edit}`, `/admin/deployment-checklist` | Various | `web`, `auth` | Livewire Components | Auth |
| GET | `/platform`, `/platform/tenants/create`, `/platform/tenants/{tenant}` | `platform.*` | `web`, `auth`, `superadmin` | `Platform\Dashboard`, `CreateTenant`, `TenantDetail` | Super Admin |
| GET | `/super-admin/{dashboard,tenants*,roles,user-roles,plans*,payments,deletion-requests,blog*,error-logs}` | `super-admin.*` | `web`, `auth`, `superadmin` | SuperAdmin & Blog Livewire | Super Admin |
| GET | `/{tenantSlug}/*` & `{tenantSubdomain}.remp.com.ng/*` (33 routes each = 66 tenant routes) | `tenant.path.*`, `tenant.subdomain.*` | `web`, `tenant.resolve`, `auth`, `subscription.active` | All Tenant Livewire Modules | Tenant Auth |
| GET, POST | `/api/geography/*`, `/api/v1/sms/inbound`, `/api/webhooks/paystack`, `/api/v1/health` | `api.*` | `api` (+ `throttle`) | Closures | API Public/Webhook |
| GET, POST | `/api/v1/{communities*,assessments,recommendations,prioritisation,states,field/drafts*,map/*}` | `api.v1.*` | `api`, `auth:sanctum` | Closures | API Sanctum |

### B. Master Model Table (35 Models)

| Model | Table | Key Fields | Key Relationships | Scopes | Policy |
| --- | --- | --- | --- | --- | --- |
| `Tenant` | `tenants` | `slug`, `tenant_type`, `parent_tenant_id`, `state_id`, `status` | `state`, `parent`, `children`, `users`, `subscriptions` | — | `TenantPolicy` |
| `State` | `states` | `name`, `slug`, `code`, `capital`, `zone`, `electrification_rate` | `lgas`, `communities`, `tenant` | — | `StatePolicy` |
| `Lga` | `lgas` | `state_id`, `name`, `slug`, `population` | `state`, `wards`, `communities` | `TenantScope` | `LgaPolicy` |
| `Ward` | `wards` | `lga_id`, `name`, `slug` | `lga`, `communities` | `TenantScope` | `WardPolicy` |
| `Community` | `communities` | `tenant_id`, `state_id`, `lga_id`, `ward_id`, `latitude`, `longitude`, `estimated_households` | `state`, `lga`, `ward`, `reports`, `visits`, `assessments` | `TenantScope` | `CommunityPolicy` |
| `User` | `users` | `tenant_id`, `state_id`, `lga_id`, `assigned_lga_ids`, `status`, `consent_at` | `tenant`, `state`, `lga`, `roles` | `TenantScope` | `UserPolicy` |
| `PublicReport` | `public_reports` | `tracking_code`, `status`, `source`, `priority_need`, `duplicate_of_id`, `consent_at` | `community`, `state`, `lga`, `verifier`, `fieldVisit` | `TenantScope` | `PublicReportPolicy` |
| `FieldVisit` | `field_visits` | `visit_status`, `collector_id`, `households_counted`, `grid_distance_km`, `terrain`, `security_status` | `community`, `collector`, `verifier`, `publicReport` | `TenantScope` | `FieldVisitPolicy` |
| `VerificationLog` | `verification_logs` | `actor_id`, `action`, `from_status`, `to_status`, `note` | `publicReport`, `fieldVisit`, `actor` | `TenantScope` | — |
| `FieldDraft` | `field_drafts` | `user_id`, `draft_key`, `payload`, `sync_status` | `user`, `community` | `TenantScope` | `FieldDraftPolicy` |
| `GeoBoundary` | `geo_boundaries` | `level`, `state_id`, `lga_id`, `geojson`, `centroid_lat`, `centroid_lng` | `state`, `lga`, `ward` | `TenantScope` | — |
| `MapCache` | `map_cache` | `cache_key`, `payload`, `expires_at` | `tenant` | — | — |
| `Appliance` | `appliances` | `tenant_id`, `name`, `category`, `wattage`, `typical_hours_per_day` | `tenant` | — | `AppliancePolicy` |
| `SolarProfile` | `solar_profiles` | `tenant_id`, `state_id`, `peak_sun_hours`, `derating_factor`, `is_default` | `tenant`, `state` | — | `SolarProfilePolicy` |
| `AssessmentParameter` | `assessment_parameters` | `distribution_loss_margin`, `coincidence_factor_*`, `change_reason` | `tenant`, `state`, `changer` | `TenantScope` | `AssessmentParameterPolicy` |
| `Assessment` | `assessments` | `status`, `total_demand_kw`, `daily_energy_kwh`, `frd_level`, `frd_score`, `parameters_snapshot` | `community`, `assessor`, `institutions`, `recommendations` | `TenantScope` | `AssessmentPolicy` |
| `AssessmentInstitution` | `assessment_institutions` | `assessment_id`, `institution_type`, `quantity`, `load_kw`, `daily_energy_kwh` | `assessment` | — | — |
| `CostTemplate` | `cost_templates` | `price_year`, `inflation_index`, `currency`, `is_default` | `items`, `tenant`, `state` | — | `CostTemplatePolicy` |
| `CostItem` | `cost_items` | `cost_template_id`, `component`, `unit`, `unit_price` | `template` | — | — |
| `Recommendation` | `recommendations` | `solution_type`, `system_size_kw`, `battery_capacity_kwh`, `confidence_score`, `feasibility_score` | `community`, `assessment`, `costEstimates` | `TenantScope` | `RecommendationPolicy` |
| `CostEstimate` | `cost_estimates` | `recommendation_id`, `line_items`, `subtotal`, `contingency_total`, `grand_total` | `recommendation`, `template` | `TenantScope` | `CostEstimatePolicy` |
| `PrioritisationRun` | `prioritisation_runs` | `scope`, `weights_snapshot`, `equity_modifier_enabled`, `total_capex`, `status` | `entries`, `creator`, `state` | `TenantScope` | `PrioritisationRunPolicy` |
| `PrioritisationEntry` | `prioritisation_entries` | `prioritisation_run_id`, `rank`, `total_score`, `frd_score`, `grand_total` | `run`, `community`, `assessment`, `recommendation`, `costEstimate` | — | — |
| `InvestmentPlan` | `investment_plans` | `scope`, `plan_year`, `budget_cap`, `total_selected`, `total_capex`, `status` | `items`, `creator`, `approver` | `TenantScope` | `InvestmentPlanPolicy` |
| `InvestmentPlanItem` | `investment_plan_items` | `investment_plan_id`, `rank`, `phase`, `funding_source`, `status` | `plan`, `community`, `costEstimate` | — | — |
| `ReportExport` | `report_exports` | `report_type`, `file_path`, `file_format`, `status` | `generator`, `tenant` | `TenantScope` | `ReportExportPolicy` |
| `DashboardCache` | `dashboard_cache` | `cache_key`, `scope`, `scope_id`, `payload`, `expires_at` | `tenant` | — | — |
| `SubscriptionPlan` | `subscription_plans` | `slug`, `name`, `price_ngn`, `max_users`, `max_communities`, `max_states` | `subscriptions` | — | — |
| `TenantSubscription` | `tenant_subscriptions` | `tenant_id`, `subscription_plan_id`, `status`, `starts_at`, `ends_at` | `tenant`, `plan`, `payments` | — | — |
| `Payment` | `payments` | `tenant_id`, `reference`, `provider`, `amount_ngn`, `status`, `paid_at` | `tenant`, `subscription` | — | — |
| `DeletionRequest` | `deletion_requests` | `user_id`, `tenant_id`, `reason`, `status`, `requested_at`, `completed_at` | `user`, `tenant`, `processor` | — | — |
| `BlogCategory` | `blog_categories` | `name`, `slug`, `sort_order`, `is_active` | `posts` | — | — |
| `BlogPost` | `blog_posts` | `tenant_id`, `author_id`, `category_id`, `slug`, `status`, `published_at`, `is_featured`, `views_count` | `category`, `author`, `tags`, `tenant` | `TenantScope`, `scopePublished` | `BlogPostPolicy` |
| `BlogPostTag` | `blog_post_tags` | `name`, `slug` | `posts` | — | — |
| `ErrorLog` | `error_logs` | `level`, `fingerprint`, `message`, `file`, `line`, `occurrence_count`, `is_resolved` | `user`, `tenant`, `resolver` | `TenantScope`, `scopeUnresolved`, `scopeForTenant` | — |

### C. Master Migration Table (43 Migrations — All Applied `[Ran]` in MySQL `nremp`)

All 43 files in `database/migrations/` ran cleanly across Batches 1–6:
- **Core Laravel (3):** `0001_01_01_000000_create_users_table`, `000001_create_cache_table`, `000002_create_jobs_table`
- **Tenancy & Geography (6):** `000010_create_tenants_table`, `000020_create_states_table`, `000030_create_lgas_table`, `000040_create_wards_table`, `000050_create_communities_table`, `000060_add_tenancy_fields_to_users_table`
- **Reporting & Field (6):** `000070_create_stub_planning_tables`, `000080_create_public_reports_table`, `000090_create_field_visits_table`, `000100_create_verification_logs_table`, `000110_create_field_drafts_table`, `000120_add_field_collection_columns_to_public_reports_table`
- **GIS (2):** `000130_create_geo_boundaries_table`, `000140_create_map_cache_table`
- **Assessment & Costing (8):** `000150_expand_appliances_and_solar_profiles_tables`, `000160_create_assessment_parameters_table`, `000170_create_assessments_table`, `000180_create_assessment_institutions_table`, `000190_expand_cost_templates_table`, `000200_create_cost_items_table`, `000210_create_recommendations_table`, `000220_create_cost_estimates_table`
- **Planning & Dashboards (7):** `000230_create_prioritisation_runs_table`, `000240_create_prioritisation_entries_table`, `000250_create_investment_plans_table`, `000260_create_investment_plan_items_table`, `000270_create_report_exports_table`, `000280_create_dashboard_cache_table`, `000290_add_cached_stats_to_states_and_missing_indexes`
- **SaaS, Packages, Compliance, Blog, Errors (11):** `000300_add_saas_fields_to_tenants_table`, `000310_create_subscription_plans_table`, `000320_create_tenant_subscriptions_table`, `000330_create_payments_table`, `000340_create_notifications_table_and_user_preferences`, `172307_create_permission_tables`, `172309_create_activity_log_table`, `172313_create_personal_access_tokens_table`, `200000_add_compliance_consent_and_deletion_requests`, `220000_create_blog_tables`, `060000_create_error_logs_table`.

### D. Master Livewire Table (57 Components)

| Namespace | Components | Access |
| --- | --- | --- |
| `Api` (1) | `ApiTokenManager` | Authenticated (Partner/Federal/State Admin) |
| `Assessment` (6) | `ApplianceLibrary`, `AssessmentDetail`, `AssessmentForm`, `AssessmentList`, `AssessmentParameters`, `SolarProfiles` | Tenant Auth (`AssessmentPolicy`) |
| `Auth` (1) | `Login` | Guest |
| `Billing` (1) | `BillingPage` | Authenticated Tenant Admin |
| `Blog` (2) | `BlogManager`, `BlogForm` | Super Admin / Federal / State Admin / Analyst (draft) |
| `Dashboard` (6) | `FederalDashboard`, `StateDashboard`, `LgaDashboard`, `CollectorDashboard`, `ComparisonView`, `DeploymentChecklist` | Role-scoped Auth |
| `Field` (6) | `VerificationQueue`, `ReportDetail`, `MyVisits`, `FieldVisitForm`, `VisitDetail`, `BulkImport` | Tenant Auth (LGA Officer / Collector / Admin) |
| `Geography` (1) | `GeographyExplorer` | Auth |
| `Gis` (1) | `MapPage` | Auth / Tenant Auth |
| `Notifications` (2) | `NotificationBell`, `NotificationList` | Auth |
| `Onboarding` (1) | `TenantOnboarding` | Public (Steps 1–3) / Auth (Step 4) |
| `Planning` (7) | `PrioritisationList`, `CreatePrioritisationRun`, `PrioritisationDetail`, `InvestmentPlanList`, `CreateInvestmentPlan`, `InvestmentPlanDetail`, `ReportsHub` | Auth / Tenant Auth |
| `Platform` (3) | `Dashboard`, `CreateTenant`, `TenantDetail` | Super Admin |
| `Public` (3) | `ReportForm`, `TrackReport`, `TrackResult` | Public |
| `Recommendation` (4) | `RecommendationList`, `GenerateRecommendation`, `RecommendationDetail`, `CostTemplates` | Tenant Auth |
| `SuperAdmin` (10) | `SuperAdminDashboard`, `SuperAdminTenantList`, `TenantForm`, `RoleBuilder`, `UserRoles`, `PlanList`, `PlanForm`, `PaymentList`, `DeletionRequestList`, `ErrorLogList` | Super Admin Only (`superadmin` middleware) |
| `Tenant` (2) | `Dashboard`, `InviteUser` | Tenant Auth |

### E. Master Service Table (28 Services)

| Service | Lines | Core Responsibilities |
| --- | --- | --- |
| `AssessmentService` | 715 | Household/institutional demand math, coincidence factors, loss margins, 0–100 FRD scoring, snapshots, supersede |
| `DashboardService` | 813 | Cached Federal/State/LGA/Collector/Landing KPIs, side-by-side comparison, cache invalidation |
| `GisService` | 512 | National/State/LGA map views, viewport-capped (500) community markers, real FRD integration |
| `ReportService` | 472 | Dompdf PDFs (Community Dossier, LGA, State, National) + Maatwebsite Excel/CSV (anonymised Partner Pipeline) |
| `VerificationService` | 459 | Strict status transitions, LGA assignment enforcement, audit trail (`verification_logs`), notifications |
| `FieldCollectionService` | 423 | Field visit lifecycle (`draft`/`submitted`/`verified`/`rejected`), offline draft sync + conflict detection |
| `BlogService` | 367 | CRUD, Markdown rendering, reading time, collision-safe slugs, cached views + hourly sync, scheduled publishing |
| `RecommendationService` | 340 | 8-rule engineering decision tree, 6 solution types, system/battery/panel sizing, confidence & feasibility |
| `PartnerApiService` | 334 | Sanctum scopes, strict PII stripping, 2-decimal coordinate rounding for partners |
| `PrioritisationService` | 322 | 5-criteria weighted ranking, National Equity Modifier (+5 lowest quartile), deterministic tie-breakers |
| `CostingService` | 315 | 9 CAPEX components, terrain/distance/security multipliers, inflation index, 5% contingency, snapshots |
| `ErrorLogService` | 255 | 1-hour md5 deduplication, secret/PII redaction, `WeakMap` throwable guard, stats cache, 90-day cleanup |
| `BulkImportService` | 240 | Excel field-visit bulk import with duplicate detection and row error reporting |
| `InvestmentPlanService` | 228 | Budget-cap community selection, Phase 1–3 allocation, CAPEX/beneficiary totals |
| `SubscriptionService` | 225 | Plan seeding, 14-day trials, activation, cancellation, expiry checks |
| `OnboardingService` | 212 | 4-step self-serve signup, slug collision handling, State double-booking block, email verification |
| `PaymentService` | 173 | Paystack initialize, verify, HMAC webhook verification |
| `PublicReportingService` | 159 | Atomic per-tenant/year `NG-XX-YYYY-NNNNNN` sequence, 24h deduplication, Nigeria GPS bounds |
| `SuperAdminService` | 150 | Cross-tenant platform KPIs, MRR, tenant status management |
| `GeoBoundaryService` | 140 | GeoJSON boundary retrieval + `map_cache` caching |
| `GeographyLookupService` | 139 | Plain-array cached cascading lookups (`states` → `lgas` → `wards` → `communities`) |
| `SmsReportingService` | 130 | Inbound SMS parser + token check |
| `PermissionCatalog` | 113 | Module-grouped permission definitions for dynamic Role Builder |
| `TenantService` | 106 | Tenant metrics, appliance library copy on provisioning |
| `DeletionService` | 85 | User deletion request submission + transactional anonymisation |
| `GeographyService` | 85 | Core geography queries |
| `NotificationService` | 85 | Event-driven database + queued mail notification dispatcher |
| `TenantContext` | 45 | Request-scoped active tenant holder (`FEDERAL_TEAM_ID = 0`) |

### F. Master Test Table (85 Test Files, 111 Tests — 100% Passing)

- **Last Full Run (`php -d memory_limit=512M vendor/pestphp/pest/bin/pest`):** `110 passed (1,034 assertions), 0 failed` + newly added `MapPageTest` (`1 passed, 34 assertions` with GIS group) = **111 tests total, 0 failures**.
- **Step 15 Tests:** `DiscordLoggerTest` (6 tests), `ErrorLogServiceTest` (1), `ErrorLogListTest` (1), `RateLimitTest` (1) — all passing.
- **Step 14 Tests:** `BlogTest` (1), `BlogCmsTest` (1), `ShareButtonsTest` (1) — all passing.
- **Step 13 / 13b Tests:** `PublicPagesStep13Test` (5), `PublicLinksTest` (1), `PublicImagesTest` (1), `AntiSlopTest` (1), `LegalComplianceTest` (3), `AccessibilityTest` (2), `ContactFormTest` (2) — all passing.
- **Steps 1–12 Tests (71 files):** All passing (including `FullFlowTest`, `TenantIsolationTest`, `MapPerformanceTest`, `PerformanceTest`, `SeederIdempotencyTest`, `SubscriptionTest`, `ApiTest`, `ReportGenerationTest`).

---

## 5. Public Pages Inventory (18 Public Blade Views)

| Page | URL | Blade File | Status |
| --- | --- | --- | --- |
| Home / Landing | `/` | `resources/views/public/landing.blade.php` | Working (cached stats + latest news) |
| How It Works | `/how-it-works` | `resources/views/public/how-it-works.blade.php` | Working |
| Features | `/features` | `resources/views/public/features.blade.php` | Working (mixed alternating layout) |
| Pricing | `/pricing` | `resources/views/public/pricing.blade.php` | Working (monthly/yearly toggle + comparison) |
| Contact | `/contact` | `resources/views/public/contact.blade.php` | Working (honeypot + throttle + consent) |
| Partner API Docs | `/api-docs` | `resources/views/public/api-docs.blade.php` | Working |
| Terms | `/terms` | `resources/views/public/terms.blade.php` | Working |
| Privacy Policy | `/privacy` | `resources/views/public/privacy.blade.php` | Working |
| Cookie Policy | `/cookies` | `resources/views/public/cookies.blade.php` | Working |
| Refund Policy | `/refund-policy` | `resources/views/public/refund-policy.blade.php` | Working |
| Public Report Form | `/report` | `resources/views/livewire/public/report-form.blade.php` | Working (uses `$state['id']`) |
| Report Success | `/report/success/{code}` | `resources/views/public/report-success.blade.php` | Working |
| Track Report | `/track`, `/track/{code}` | `resources/views/livewire/public/track-*.blade.php` | Working |
| Tenant Onboarding | `/register-tenant` | `resources/views/livewire/onboarding/tenant-onboarding.blade.php` | Working |
| Blog Index / Show / Category / Tag / Search | `/blog*` | `resources/views/public/blog/*.blade.php` | Working |
| RSS & Sitemap | `/blog/feed.xml`, `/sitemap.xml` | `resources/views/public/blog/feed.blade.php`, `sitemap.blade.php` | Working |

---

## 6. Admin / Tenant Pages Inventory

- **Super Admin (`/super-admin/*`):** Dashboard, Tenants (list/create/edit), Role Builder, User Roles, Subscription Plans (list/create/edit), Payments, Deletion Requests, Blog CMS (list/create/edit), Error Logs & Discord Monitor, plus `/platform/*` and `/admin/deployment-checklist`.
- **Authenticated Dashboards:** `/dashboard` (smart router), `/dashboard/federal`, `/dashboard/state/{stateId}`, `/dashboard/lga/{lgaId}`, `/dashboard/collector`, `/compare`.
- **Tenant Operational Portals (`/{tenantSlug}/*` and `{slug}.remp.com.ng/*`):** Dashboard, User Invite, Geography Explorer, Verification Queue, Report Detail, My Visits, Field Visit Form (**array bug**), Visit Detail, Bulk Excel Import, GIS Map (fixed), Assessments List/Form (**array bug**)/Detail, Assessment Parameters, Appliance Library, Solar Profiles, Recommendations List/Generate/Detail, Cost Templates, Prioritisation List/Create/Detail, Investment Plans List/Create/Detail, Reports Hub, Billing & Plan, Blog CMS.

---

## 7. Database Schema (Relationships Overview)

```text
tenants (self-referencing parent_tenant_id: Platform -> Federal -> State/LGA/Partner)
 ├── states -> lgas -> wards -> communities
 ├── users (Spatie roles/permissions scoped by team_id = tenant_id)
 ├── public_reports (optional community_id, duplicate_of_id, field_visit_id, consent_at)
 │    └── verification_logs
 ├── field_visits (collector_id, verifier) & field_drafts (offline sync)
 ├── appliances, solar_profiles, assessment_parameters
 ├── assessments -> assessment_institutions
 │    └── recommendations -> cost_estimates (linked to cost_templates -> cost_items)
 ├── prioritisation_runs -> prioritisation_entries
 ├── investment_plans -> investment_plan_items
 ├── report_exports, dashboard_cache, geo_boundaries, map_cache
 ├── tenant_subscriptions (subscription_plans) -> payments
 ├── deletion_requests, notifications, activity_log, personal_access_tokens
 ├── blog_categories -> blog_posts <-> blog_post_tags
 └── error_logs
```

---

## 8. Security & Compliance Audit

- **Secrets Scan:** Zero hardcoded `sk_live_`, `pk_live_`, or `password=` literals in `app/`, `config/`, or `routes/`.
- **Third-Party Trackers:** Zero Google Analytics, Facebook Pixel, or Hotjar scripts in public or authenticated layouts.
- **Consent & Privacy:** Cookie consent banner (`<x-cookie-banner />`) active on public layout; consent checkboxes enforced on `/report`, `/register-tenant`, `/contact`, and `/billing`; `consent_at` stored on `public_reports` and `users`; `DeletionService` anonymises users and reporter PII on Super Admin approval.
- **Discord Redaction:** `ErrorLogService::redactString()` + `redactArray()` strip passwords, tokens, `Bearer` headers, `sk_live_`/`pk_live_` keys, card numbers, BVN, NIN, and `.env` secrets before Discord dispatch and DB storage.
- **Accessibility:** `AccessibilityTest` verifies `lang="en"`, skip link, `<header>`, `<main>`, `<footer>`, `<nav aria-label>`, single `<h1>`, and labelled `/contact` inputs across public pages.

---

## 9. Tests & Quality Gate Results

| Tool | Command | Result |
| --- | --- | --- |
| **Pest** | `php -d memory_limit=512M vendor/pestphp/pest/bin/pest` | **PASS** — 110 passed (1,034 assertions) + `MapPageTest` (111 total, 0 failed) |
| **Laravel Pint** | `php vendor/laravel/pint/builds/pint --test` | **PASS** — `{"tool":"pint","result":"passed"}` |
| **Larastan** | `php vendor/phpstan/phpstan/phpstan analyse --memory-limit=512M` | **PASS** — Level 6, `[OK] No errors` |
| **Vite Build** | `npm run build` | **PASS** — `app-DUwn6vBV.css` (90.24 kB), `app-CfmQShUv.js` (437.63 kB) |
| **Hygiene Scans** | `TODO`/`FIXME`, `dd`/`dump`, `console.log`, Fake data | **PASS** — 0 matches across `app/`, `resources/`, `routes/` |

---

## 10. Known Bugs / TODOs / Gaps (Evidence-Backed)

1. **[HIGH — RUNTIME BUG] `resources/views/livewire/field/field-visit-form.blade.php:78,85,92,99`:** Uses `$state->id`, `$lga->id`, `$ward->id`, `$community->id` while `app/Livewire/Field/FieldVisitForm.php:392` loads `$states` from `GeographyLookupService::getStates()` (which returns plain arrays). Will throw `Attempt to read property "id" on array` when rendering `/field/visits/create` with seeded states.
2. **[HIGH — RUNTIME BUG] `resources/views/livewire/assessment/assessment-form.blade.php:43`:** Uses `$st->id` and `$st->name` on `$states` returned as plain arrays by `app/Livewire/Assessment/AssessmentForm.php:339` (`$lookupService->getStates($tenant)`). Will throw `Attempt to read property "id" on array` when rendering `/assessments/create`.
3. **[MEDIUM — CONFIG GAP] `.env.example`:** Missing `PAYSTACK_PUBLIC_KEY=`, `PAYSTACK_SECRET_KEY=`, `PAYSTACK_PAYMENT_URL=`, and `PAYSTACK_WEBHOOK_SECRET=`.
4. **[MEDIUM — LOCAL ENV BLOCKER] Live Discord TLS on Windows XAMPP:** Local PHP/curl fails with `cURL error 60` (`SEC_E_UNTRUSTED_ROOT`) against `discord.com` until `curl.cainfo` is configured in `C:\xampp\php\php.ini`.
5. **[LOW — CLEANUP] Unused stock view:** `resources/views/welcome.blade.php` (unused Laravel default with raw hex colors) is still present.

---

## 11. What Is NOT Built Yet (Honest Comparison vs Steps 1–15)

- **Password Reset Flow:** No `/forgot-password` or `/reset-password` routes/views (only `/login` and `/register-tenant`).
- **Real OSM Administrative Polygons:** `geo_boundaries` uses simplified bounding-box rectangle polygons as placeholders.
- **Live SMS Gateway:** `DispatchPublicReportConfirmation` logs SMS confirmations instead of calling Termii/Africa's Talking.
- **Paystack PDF Invoices & Refund Queue UI:** Billing shows payment history and logs refund requests to `activity_log`, without downloadable invoice PDFs or a dedicated Super Admin refund queue table.
- **Super Admin Direct User CRUD:** Super Admin can manage roles (`UserRoles`) and invite tenant users, but has no standalone user create/edit/suspend CRUD screen.

---

## 12. Recommendations — Next 5 Priorities

1. **Fix `field-visit-form.blade.php` and `assessment-form.blade.php` array access + add HTTP render tests** — Effort: **Small** (prevents production 500s identical to the `/map` bug).
2. **Add missing `PAYSTACK_*` keys to `.env.example` and configure `curl.cainfo` in local XAMPP `php.ini`** — Effort: **Small** (unblocks live Discord verification and production deployment parity).
3. **Implement Password Reset (`/forgot-password` + `/reset-password`)** — Effort: **Small** (essential for real government users).
4. **Replace placeholder bounding-box GeoJSON with real Nigeria State & LGA OSM polygons** — Effort: **Medium** (major visual upgrade for `/map` and Federal Dashboard).
5. **Add Paystack PDF receipt/invoice downloads and a Super Admin Refund Requests queue** — Effort: **Medium** (completes SaaS billing operations).

---

## Appendix: File Tree (Top 3 Levels)

```text
app/
├── Actions/          (12 files: CreatePublicReport, CreateTenant, CreateFieldVisit, ...)
├── Console/Commands/ (4 files: ExpireSubscriptions, NotifyExpiringSubscriptions, RempBackup, TestDiscordError)
├── Enums/            (15+ files: TenantStatus, TenantType, UserRole, FrdLevel, SolutionType, ...)
├── Exports/          (Maatwebsite Excel export classes)
├── Http/
│   ├── Controllers/  (Controller.php, PublicBlogController.php)
│   └── Middleware/   (ResolveTenant.php, EnsureSuperAdmin.php, CheckSubscription.php)
├── Jobs/             (4 files: DispatchPublicReportConfirmation, DispatchVerificationNotification, GenerateReport, SendDiscordErrorWebhook)
├── Livewire/         (57 files across 17 domain folders)
├── Logging/          (CreateDiscordLogger.php, DiscordLogger.php)
├── Mail/             (ContactFormSubmitted.php)
├── Models/           (35 Eloquent models)
├── Notifications/    (Queued mail + database notification classes)
├── Policies/         (20 Policy classes)
├── Providers/        (AppServiceProvider.php)
├── Scopes/           (TenantScope.php)
├── Services/         (28 domain service classes)
├── Support/          (Money.php)
└── Traits/           (BelongsToTenant.php)

routes/
├── api.php           (Geography, SMS webhook, Paystack webhook, Field sync, GIS Map API, Partner API v1)
├── console.php       (Backup, subscription reminders/expiry, hourly blog maintenance, daily error-log cleanup)
├── super-admin.php   (/super-admin/* — 15 routes)
├── tenant.php        (Subdomain + /{tenantSlug}/* — 66 routes)
└── web.php           (Public pages, onboarding, blog, auth, dashboards, national planning)

resources/views/
├── components/       (19 reusable Blade components including cookie-banner, share-buttons, plan-comparison)
├── layouts/          (app.blade.php, public.blade.php)
├── livewire/         (Blade views for all 57 Livewire components)
├── mail/             (contact-form-submitted.blade.php)
├── onboarding/       (success.blade.php)
├── public/           (18 public pages including blog/* and sitemap.blade.php)
├── reports/pdf/      (Dompdf A4 PDF templates)
└── tenant/           (landing.blade.php)
```
