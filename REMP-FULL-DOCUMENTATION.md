# REMP v2.0 + SaaS — Full System Documentation & Improvement Audit

**Project:** National Rural Electrification Needs Assessment and Planning Platform (REMP v2.0 + SaaS)  
**Repository:** `c:/xampp/htdocs/NREMP`  
**Stack:** Laravel 13, PHP 8.4, MySQL (`nremp`), Tailwind CSS v4 + Vite, Blade + Livewire v4 + Alpine.js, Leaflet 1.9 + MarkerCluster, Chart.js, Dompdf (`barryvdh/laravel-dompdf`), Maatwebsite Excel, Spatie Permission (Teams) + Spatie Activity Log, Laravel Sanctum, Horizon, Paystack (`Http`).  
**Audit Method:** Direct static inspection of all migrations, models, services, actions, policies, middlewares, Livewire components, Blade views, route files, console commands, and Pest feature tests. Unimplemented items are explicitly marked **NOT FOUND IN CODE**.

---

## PART 1 — WHAT HAS BEEN DEVELOPED (IN DETAIL)

### 1.1 Architecture Overview

#### Folder Structure
- `app/Actions/` (12 classes): Single-purpose domain write/lookup actions (`CreateTenant`, `SeedTenantGeography`, `InviteTenantUser`, `CreatePublicReport`, `FindReportByTrackingCode`, `CreateFieldVisit`, `SubmitFieldVisit`, `SyncFieldDraft`, `VerifyPublicReport`, `RejectPublicReport`, `VerifyFieldVisit`, `GetMapData`).
- `app/Services/` (25 classes): Pure business logic, mathematical engines, aggregations, and external API integrations (`AssessmentService`, `BulkImportService`, `CostingService`, `DashboardService`, `FieldCollectionService`, `GeoBoundaryService`, `GeographyLookupService`, `GeographyService`, `GisService`, `InvestmentPlanService`, `NotificationService`, `OnboardingService`, `PartnerApiService`, `PaymentService`, `PermissionCatalog`, `PrioritisationService`, `PublicReportingService`, `RecommendationService`, `ReportService`, `SmsReportingService`, `SubscriptionService`, `SuperAdminService`, `TenantContext`, `TenantService`, `VerificationService`).
- `app/Livewire/` (53 components across 13 subfolders): UI state & form bindings only (`Api`, `Assessment`, `Auth`, `Billing`, `Dashboard`, `Field`, `Geography`, `Gis`, `Notifications`, `Onboarding`, `Planning`, `Platform`, `Public`, `Recommendation`, `SuperAdmin`, `Tenant`).
- `app/Policies/` (19 classes): Row-level and role/LGA-scoped authorization policies (`AppliancePolicy`, `AssessmentParameterPolicy`, `AssessmentPolicy`, `CommunityPolicy`, `CostEstimatePolicy`, `CostTemplatePolicy`, `FieldDraftPolicy`, `FieldVisitPolicy`, `InvestmentPlanPolicy`, `LgaPolicy`, `PrioritisationRunPolicy`, `PublicReportPolicy`, `RecommendationPolicy`, `ReportExportPolicy`, `SolarProfilePolicy`, `StatePolicy`, `TenantPolicy`, `UserPolicy`, `WardPolicy`).
- `app/Scopes/TenantScope.php` & `app/Traits/BelongsToTenant.php`: Automatic row-level tenancy global scope and `creating` auto-stamping.
- `app/Console/Commands/`: `RempBackupCommand`, `NotifyExpiringSubscriptionsCommand`, `ExpireSubscriptionsCommand`.
- `app/Notifications/`: `RempNotification` base class + 11 domain notification classes (`ShouldQueue`, database + preference-gated mail).
- `routes/`: `web.php` (public, auth, dashboards, billing, federal), `tenant.php` (subdomain `{slug}.remp.com.ng` + path `/{slug}/*`), `super-admin.php` (`/super-admin/*`), `api.php` (geography, SMS webhook, offline sync, GIS API, Paystack webhook, Partner API v1), `console.php` (scheduler).
- `resources/`: `css/app.css` (Tailwind v4 `@theme`), `js/` (`app.js`, `geography.js`, `field-drafts.js`, `charts.js`, `map/map.js`, `map/markers.js`, `map/boundaries.js`), `views/` (`layouts/`, `components/`, `livewire/`, `public/`, `reports/pdf/`, `errors/`, `onboarding/`, `tenant/`).

#### Multi-Tenancy Model (`Super Admin > Federal > State > LGA`)
- **Hierarchy:** `tenants.tenant_type` (`platform`, `federal`, `state`, `lga`, `partner`) and `tenants.parent_tenant_id` (`database/migrations/2026_01_01_000300_add_saas_fields_to_tenants_table.php`). Seeded in `database/seeders/TenantSeeder.php`: `platform` (`REMP Platform`) → `federal` (`Federal Ministry of Power / REA`) → `kogi` (`Kogi State Rural Electrification Agency`).
- **Resolution:** `app/Http/Middleware/ResolveTenant.php` resolves both `{slug}.remp.com.ng` and `/{slug}`, binds `TenantContext`, blocks cross-tenant access (`403`), and returns `errors.suspended` (`403`) if tenant is suspended/cancelled.
- **Isolation:** `app/Scopes/TenantScope.php` auto-filters every `BelongsToTenant` query when `TenantContext` is active. Super Admin services explicitly call `withoutGlobalScope(TenantScope::class)` only on `/super-admin/*` routes.

#### Authentication & Dynamic RBAC
- **Auth:** Customized Blade + Livewire login (`app/Livewire/Auth/Login.php`, `routes/web.php:129`) + Laravel Sanctum (`personal_access_tokens`) for offline sync, GIS API, and Partner API. Self-serve signup at `/register-tenant` (`OnboardingService`). Note: Standard Breeze `/register` and `/forgot-password` routes are **NOT FOUND IN CODE** (see Part 2 & Part 3).
- **RBAC:** Spatie Permission with Teams (`team_id = tenant_id`, `TenantContext::FEDERAL_TEAM_ID = 0`). `app/Services/PermissionCatalog.php` defines 70+ permissions across 19 modules (`Dashboard`, `Public Reports`, `Field Visits`, `Verification`, `GIS Map`, `Assessments`, `Appliances`, `Solar Profiles`, `Assessment Parameters`, `Recommendations`, `Cost Templates`, `Prioritisation`, `Investment Plans`, `Reports`, `Users`, `Tenants`, `Subscriptions`, `Payments`, `Settings`). Dynamic creation/editing via `app/Livewire/SuperAdmin/RoleBuilder.php` and assignment via `UserRoles.php`.

#### Design System
- Defined in `resources/css/app.css` using Tailwind CSS v4 `@theme` tokens (`night-950`..`700`, `power-900`..`50`, `sun-600`..`50`, `earth`, `sky`, `danger`, `success`, `warning`, `surface`, `card`, `border`, `ink`, `muted`).
- Fonts: `Sora` (`font-display`) for headings/KPIs/numbers, `Inter` (`font-sans`) for body/forms/tables.
- Reusable Blade components in `resources/views/components/`: `app-layout`, `public-layout`, `card`, `stat`, `table`, `badge`, `modal`, `input`, `select`, `textarea`, `button`, `empty-state`, `page-header`, `sidebar`, `info-tooltip`.
- Light mode first with Alpine.js dark mode toggle (`remp_theme` in `localStorage`). No emojis in UI; no raw hex in Blade (verified by `LandingRebuildTest`).

#### Caching, Queue, Scheduler, Backup & Health
- **Caching:** Plain-array `Cache::remember` in `GeographyLookupService` (30m states/LGAs/wards, 15m communities), `map_cache` table (24h boundaries, 1h national GIS view), `dashboard_cache` table (1h federal, 30m state/LGA, 10m sidebar pending counts), and `public:landing:plans` (30m). Invalidated on writes by `GisService::clearCacheForTenant()` and `DashboardService::clearDashboardCache()`.
- **Queue & Horizon:** `QUEUE_CONNECTION=database` (Redis/Horizon supported in production). Notifications implement `ShouldQueue`; report generation uses `app/Jobs/GenerateReport.php`.
- **Scheduler (`routes/console.php`):** Daily `00:00` `remp:expire-subscriptions`, `02:00` `remp:backup`, `08:00` `remp:notify-expiring-subscriptions` (all `Africa/Lagos`).
- **Backup (`app/Console/Commands/RempBackupCommand.php`):** Writes `storage/backups/remp-backup-{timestamp}.zip` (DB manifest + SQLite if applicable + `storage/app/public`), prunes to last 7 archives, logs to Spatie Activity Log.
- **Health:** `GET /health` (`routes/web.php:51`) checks DB, Cache, Queue and returns JSON `{status, db, cache, queue, version: "v2.0"}`. `GET /api/v1/health` (`routes/api.php:23`) returns `{status: "ok", version: "v2.0"}`.

---

### 1.2 Database Schema (All 40 Migrations in Order)

| # | Migration File | Table(s) | Purpose | Key Columns | Key Indexes / Uniques | Key Relationships |
| :- | :--- | :--- | :--- | :--- | :--- | :--- |
| 1 | `0001_01_01_000000_create_users_table.php` | `users`, `password_reset_tokens`, `sessions` | Core auth users, password resets, DB sessions | `id`, `name`, `email`, `password`, `email_verified_at` | `users.email` (unique), `sessions.user_id` | Expanded in migration `000060` & `000340` |
| 2 | `0001_01_01_000001_create_cache_table.php` | `cache`, `cache_locks` | Laravel DB cache store | `key`, `value`, `expiration` | `key` (PK) | — |
| 3 | `0001_01_01_000002_create_jobs_table.php` | `jobs`, `job_batches`, `failed_jobs` | Database queue worker tables | `queue`, `payload`, `attempts`, `exception` | `jobs.queue` | — |
| 4 | `2026_01_01_000010_create_tenants_table.php` | `tenants` | Multi-tenant workspaces (Platform, Federal, State, LGA, Partner) | `name`, `slug`, `state_id`, `domain`, `status`, `plan`, `contact_email`, `settings`, `created_by` | `slug` (unique), `state_id`, `status` | `belongsTo(State)`, `belongsTo(User, created_by)`, `hasMany(Lga, User, Subscription)` |
| 5 | `2026_01_01_000020_create_states_table.php` | `states` | 36 Nigerian States + FCT | `tenant_id`, `name`, `code`, `slug`, `capital`, `zone`, `population`, `electrification_rate`, `is_fct` | `code` (unique), `slug` | `hasMany(Lga, Community)` |
| 6 | `2026_01_01_000030_create_lgas_table.php` | `lgas` | 774 Local Government Areas | `tenant_id`, `state_id`, `name`, `slug`, `headquarters`, `population` | `state_id + slug` (unique), `state_id` | `belongsTo(Tenant, State)`, `hasMany(Ward, Community)` |
| 7 | `2026_01_01_000040_create_wards_table.php` | `wards` | Political/administrative wards | `tenant_id`, `state_id`, `lga_id`, `name`, `slug` | `lga_id + slug` (unique), `lga_id` | `belongsTo(Tenant, State, Lga)`, `hasMany(Community)` |
| 8 | `2026_01_01_000050_create_communities_table.php` | `communities` | Rural settlements | `tenant_id`, `state_id`, `lga_id`, `ward_id`, `name`, `slug`, `latitude`, `longitude`, `settlement_type`, `estimated_households`, `status` | `ward_id + slug` (unique), `tenant_id + state_id` | `belongsTo(Tenant, State, Lga, Ward)` |
| 9 | `2026_01_01_000060_add_tenancy_fields_to_users_table.php` | `users` (alter) | Adds tenancy & geography assignments | `tenant_id`, `state_id`, `lga_id`, `assigned_lga_ids` (json), `assigned_ward_ids` (json), `phone`, `avatar_path`, `status` | `tenant_id`, `state_id` | `belongsTo(Tenant, State, Lga)` |
| 10 | `2026_01_01_000070_create_stub_planning_tables.php` | `appliances`, `cost_templates`, `solar_profiles` | Initial planning stub tables (expanded in `000150` & `000190`) | `tenant_id`, `name`, `is_active` | `tenant_id` | `belongsTo(Tenant)` |
| 11 | `2026_01_01_000080_create_public_reports_table.php` | `public_reports` | Citizen/SMS power-need submissions | `tenant_id`, `state_id`, `lga_id`, `ward_id`, `community_id`, `tracking_code`, `reporter_name`, `reporter_phone`, `has_electricity`, `electricity_source`, `hours_per_day`, `outage_frequency`, `main_challenge`, `priority_need`, `status`, `source`, `duplicate_of_id` | `tracking_code` (unique), `tenant_id + state_id`, `community_id`, `status`, `created_at`, `source` | `belongsTo(Tenant, State, Lga, Ward, Community, User verified_by, PublicReport duplicate_of)` |
| 12 | `2026_01_01_000090_create_field_visits_table.php` | `field_visits` | Ground-truthing collector visits | `tenant_id`, `state_id`, `lga_id`, `ward_id`, `community_id`, `public_report_id`, `collector_id`, `visit_date`, `visit_status`, `households_counted`, `has_grid_nearby`, `grid_distance_km`, `settlement_density`, `terrain`, `security_status`, `access_road`, `evidence_photos` (json) | `tenant_id + state_id`, `community_id`, `collector_id`, `visit_status`, `visit_date` | `belongsTo(Tenant, Community, PublicReport, User collector/verifier)` |
| 13 | `2026_01_01_000100_create_verification_logs_table.php` | `verification_logs` | Audit trail of verify/reject/assign actions | `tenant_id`, `public_report_id`, `field_visit_id`, `actor_id`, `action`, `from_status`, `to_status`, `note` | `tenant_id`, `public_report_id`, `field_visit_id` | `belongsTo(PublicReport, FieldVisit, User actor)` |
| 14 | `2026_01_01_000110_create_field_drafts_table.php` | `field_drafts` | Offline collector drafts & sync conflicts | `tenant_id`, `state_id`, `user_id`, `draft_key`, `payload` (json), `community_id`, `sync_status`, `conflict_data` (json) | `user_id + draft_key` (unique), `sync_status` | `belongsTo(Tenant, User, Community, PublicReport)` |
| 15 | `2026_01_01_000120_add_field_collection_columns_to_public_reports_table.php` | `public_reports` (alter) | Links report to visit & assigned officer | `field_visit_id`, `assigned_to` | FK indexes | `belongsTo(FieldVisit, User assigned_to)` |
| 16 | `2026_01_01_000130_create_geo_boundaries_table.php` | `geo_boundaries` | GeoJSON polygons & centroids for GIS map | `tenant_id`, `level`, `state_id`, `lga_id`, `ward_id`, `name`, `code`, `geojson` (json), `centroid_lat`, `centroid_lng`, `bbox_*` | `level + state_id`, `level + lga_id`, `code` | `belongsTo(State, Lga, Ward)` |
| 17 | `2026_01_01_000140_create_map_cache_table.php` | `map_cache` | Cached GeoJSON & GIS aggregates | `cache_key`, `tenant_id`, `payload` (json), `expires_at` | `cache_key` (unique), `expires_at` | `belongsTo(Tenant)` |
| 18 | `2026_01_01_000150_expand_appliances_and_solar_profiles_tables.php` | `appliances`, `solar_profiles` (alter) | Full wattage/hours & PSH/derating fields | `category`, `wattage`, `typical_hours_per_day`, `is_essential`, `is_productive`; `state_id`, `peak_sun_hours`, `derating_factor`, `is_default` | `tenant_id + category`, `tenant_id + state_id` | `belongsTo(Tenant, State)` |
| 19 | `2026_01_01_000160_create_assessment_parameters_table.php` | `assessment_parameters` | Versioned per-State loss & coincidence factors | `tenant_id`, `state_id`, `distribution_loss_margin`, `coincidence_factor_dense/dispersed/clustered/default`, `system_voltage`, `days_per_year`, `changed_by`, `change_reason` | `tenant_id + state_id`, `is_active` | `belongsTo(Tenant, State, User changed_by)` |
| 20 | `2026_01_01_000170_create_assessments_table.php` | `assessments` | Calculated community energy demand & FRD | `tenant_id`, `state_id`, `lga_id`, `ward_id`, `community_id`, `field_visit_id`, `public_report_id`, `assessor_id`, `status`, `households`, `households_with_appliances` (json), `total_demand_kw`, `daily_energy_kwh`, `parameters_snapshot` (json), `frd_level`, `frd_score`, `superseded_by` | `tenant_id + state_id`, `community_id`, `status`, `frd_level`, `created_at` | `belongsTo(Community, FieldVisit, PublicReport, User)`, `hasMany(AssessmentInstitution)` |
| 21 | `2026_01_01_000180_create_assessment_institutions_table.php` | `assessment_institutions` | Institutional loads (school, health, water, market) | `assessment_id`, `institution_type`, `name`, `quantity`, `load_kw`, `daily_energy_kwh` | `assessment_id` | `belongsTo(Assessment)` |
| 22 | `2026_01_01_000190_expand_cost_templates_table.php` | `cost_templates` (alter) | Year, inflation index, currency & audit | `state_id`, `price_year`, `inflation_index`, `currency`, `is_default`, `changed_by`, `change_reason` | `tenant_id + state_id`, `price_year` | `belongsTo(Tenant, State)`, `hasMany(CostItem)` |
| 23 | `2026_01_01_000200_create_cost_items_table.php` | `cost_items` | 9 component unit prices per template | `cost_template_id`, `component`, `unit`, `unit_price`, `min_qty`, `sort_order` | `cost_template_id + component` | `belongsTo(CostTemplate)` |
| 24 | `2026_01_01_000210_create_recommendations_table.php` | `recommendations` | Electrification solution & technical sizing | `tenant_id`, `state_id`, `lga_id`, `ward_id`, `community_id`, `assessment_id`, `solution_type`, `confidence_score`, `feasibility_score`, `system_size_kw`, `battery_capacity_kwh`, `panel_count`, `estimated_beneficiaries`, `alternative_solution_type`, `superseded_by` | `tenant_id + state_id`, `community_id`, `assessment_id`, `solution_type`, `status` | `belongsTo(Assessment, Community, FieldVisit)`, `hasMany(CostEstimate)` |
| 25 | `2026_01_01_000220_create_cost_estimates_table.php` | `cost_estimates` | Immutable CAPEX estimate snapshots | `tenant_id`, `recommendation_id`, `cost_template_id`, `price_year_used`, `inflation_index_used`, `line_items` (json), `subtotal`, `logistics_total`, `contingency_total`, `grand_total`, `cost_per_household`, `cost_per_kw`, `cost_per_beneficiary` | `tenant_id`, `recommendation_id`, `status` | `belongsTo(Recommendation, CostTemplate)` |
| 26 | `2026_01_01_000230_create_prioritisation_runs_table.php` | `prioritisation_runs` | Multi-criteria ranking runs | `tenant_id`, `scope`, `state_id`, `lga_id`, `name`, `weights_snapshot` (json), `equity_modifier_enabled`, `equity_boost_value`, `total_communities_ranked`, `total_capex`, `status` | `tenant_id + scope`, `state_id`, `status`, `created_at` | `belongsTo(Tenant, State, User)`, `hasMany(PrioritisationEntry)` |
| 27 | `2026_01_01_000240_create_prioritisation_entries_table.php` | `prioritisation_entries` | Ranked community scores within a run | `prioritisation_run_id`, `community_id`, `rank`, `rank_within_state`, `score_need/population/institutions/cost_effectiveness/feasibility`, `equity_bonus`, `total_score`, `grand_total`, `cost_per_household` | `prioritisation_run_id + community_id` (unique), `prioritisation_run_id + rank` | `belongsTo(PrioritisationRun, Community, Assessment, Recommendation, CostEstimate)` |
| 28 | `2026_01_01_000250_create_investment_plans_table.php` | `investment_plans` | Budget-capped phased investment plans | `tenant_id`, `scope`, `state_id`, `name`, `plan_year`, `budget_cap`, `total_selected`, `total_capex`, `total_households`, `total_beneficiaries`, `total_demand_kw`, `status` | `tenant_id + scope`, `plan_year`, `status` | `belongsTo(Tenant, State, User)`, `hasMany(InvestmentPlanItem)` |
| 29 | `2026_01_01_000260_create_investment_plan_items_table.php` | `investment_plan_items` | Communities inside an investment plan | `investment_plan_id`, `prioritisation_entry_id`, `community_id`, `rank`, `phase`, `funding_source`, `status`, `planned_start_date`, `planned_end_date` | `investment_plan_id + rank`, `community_id`, `status` | `belongsTo(InvestmentPlan, Community, Assessment, Recommendation, CostEstimate)` |
| 30 | `2026_01_01_000270_create_report_exports_table.php` | `report_exports` | Generated PDF/XLSX/CSV export registry | `tenant_id`, `report_type`, `scope_id`, `scope_name`, `file_path`, `file_format`, `parameters_snapshot` (json), `generated_by`, `status`, `error_message` | `tenant_id + report_type`, `status`, `created_at` | `belongsTo(Tenant, User generated_by)` |
| 31 | `2026_01_01_000280_create_dashboard_cache_table.php` | `dashboard_cache` | Cached JSON dashboard rollups | `cache_key`, `tenant_id`, `scope`, `scope_id`, `payload` (json), `expires_at` | `cache_key` (unique), `scope + scope_id`, `expires_at` | `belongsTo(Tenant)` |
| 32 | `2026_01_01_000290_add_cached_stats_to_states_and_missing_indexes.php` | `states`, `field_visits`, `recommendations`, `cost_estimates` (alter) | Cached state counts + `created_at` indexes | `states.total_communities_cached`, `states.last_stats_at` | `created_at` indexes on 3 tables | — |
| 33 | `2026_01_01_000300_add_saas_fields_to_tenants_table.php` | `tenants` (alter) | SaaS hierarchy & trial columns | `tenant_type`, `parent_tenant_id`, `subscription_id`, `trial_ends_at` | `tenant_type`, `parent_tenant_id` | `belongsTo(Tenant, parent_tenant_id)` |
| 34 | `2026_01_01_000310_create_subscription_plans_table.php` | `subscription_plans` | SaaS pricing tiers & feature flags | `name`, `slug`, `price_ngn`, `billing_cycle`, `trial_days`, `max_users`, `max_communities`, `max_states`, `features` (json), `is_active` | `slug` (unique), `is_active + sort_order` | `hasMany(TenantSubscription)` |
| 35 | `2026_01_01_000320_create_tenant_subscriptions_table.php` | `tenant_subscriptions` | Tenant active/trial/expired subscriptions | `tenant_id`, `subscription_plan_id`, `status`, `starts_at`, `ends_at`, `trial_ends_at`, `auto_renew`, `cancelled_at`, `cancelled_reason` | `tenant_id + status`, `ends_at` | `belongsTo(Tenant, SubscriptionPlan)`, `hasMany(Payment)` |
| 36 | `2026_01_01_000330_create_payments_table.php` | `payments` | Paystack/manual billing transactions | `tenant_id`, `tenant_subscription_id`, `reference`, `provider`, `amount_ngn`, `currency`, `status`, `paid_at`, `metadata` (json), `verified_by` | `reference` (unique), `tenant_id`, `status` | `belongsTo(Tenant, TenantSubscription, User verified_by)` |
| 37 | `2026_01_01_000340_create_notifications_table_and_user_preferences.php` | `notifications`, `users` (alter) | Laravel DB notifications + per-user email prefs | `id` (uuid), `type`, `notifiable_*`, `data`, `read_at`; `users.notification_preferences` (json) | `notifiable_type + notifiable_id` | Polymorphic `User` |
| 38 | `2026_12_11_172307_create_permission_tables.php` | `permissions`, `roles`, `model_has_permissions`, `model_has_roles`, `role_has_permissions` | Spatie Permission v8 with Teams (`tenant_id`) | `tenant_id`, `name`, `guard_name` | Composite PKs with `tenant_id` | Polymorphic `User` |
| 39 | `2026_12_11_172309_create_activity_log_table.php` | `activity_log` | Spatie Activity Log v5 audit trail | `log_name`, `description`, `subject_*`, `causer_*`, `properties` (json) | `log_name`, `subject`, `causer` | Polymorphic |
| 40 | `2026_12_11_172313_create_personal_access_tokens_table.php` | `personal_access_tokens` | Sanctum API tokens & scopes | `tokenable_*`, `name`, `token`, `abilities`, `last_used_at` | `token` (unique) | Polymorphic `User` |

---

### 1.3 Core Engines & Formulas (Verified Against Code)

1. **`AssessmentService` (`app/Services/AssessmentService.php`):**
   - **Household & Community Demand (lines 250–307):**
     - `household_connected_load_kw = sum(wattage * quantity_per_household) / 1000`
     - `total_connected_load_kw = (household_connected_load_kw * households) + institutional_load_kw`
     - `coincidence_factor`: `dense=0.75`, `dispersed=0.60`, `clustered=0.70`, `default=0.70` (overridable per State via `assessment_parameters`).
     - `diversified_demand_kw = total_connected_load_kw * coincidence_factor`
     - `distribution_loss_kw = diversified_demand_kw * distribution_loss_margin` (default `0.10`).
     - `total_demand_kw = diversified_demand_kw + distribution_loss_kw`
     - `daily_energy_kwh = sum((wattage * qty * hours / 1000) * households) + institutional_daily_kwh`; `monthly = daily * 30`, `yearly = daily * days_per_year (365)`.
   - **FRD Score 0–100 (lines 310–375):**
     - Base need: No electricity = `40`, `<4h/day` = `30`, `4–8h/day` = `20`, `>8h/day` = `10`.
     - Households: `min((households / 1000) * 20, 20)`.
     - Institutions: `+5` per core type (`school`, `health_centre`, `water_pump`, `market`), capped at `20`.
     - Demand: `min((total_demand_kw / 100) * 10, 10)`.
     - Outage: `daily=10`, `weekly=5`, `rarely=2`, `never=0`.
     - Total capped at `100`. Levels: `75–100 = critical`, `50–74.99 = high`, `25–49.99 = moderate`, `0–24.99 = low`.
   - **Immutability & Superseding (lines 552–561):** Snapshots `parameters_snapshot` + `households_with_appliances` JSON; new calculated/approved assessment supersedes prior active assessment (`status = superseded`, `superseded_by = new_id`). Drafts never supersede.

2. **`RecommendationService` (`app/Services/RecommendationService.php`):**
   - **8-Branch Decision Tree (lines 88–115, first match wins):**
     1. `grid_distance_km < 5` AND `demand >= 20 kW` AND `households >= 150` → `grid_extension_assessment`
     2. `households <= 30` OR `demand < 5 kW` → `solar_home_system`
     3. `settlement_density == dispersed` AND `households < 100` → `solar_home_system`
     4. `(has_health_centre OR has_school)` AND `households < 80` AND `demand < 15 kW` → `institutional_solar`
     5. `priority_need == water_pumping` AND `households < 150` → `solar_water_pumping`
     6. `demand >= 50 kW` AND `households >= 100` AND `density IN (clustered, dense)` → `solar_hybrid_mini_grid`
     7. `has_market / productive_use` → `productive_use_solar`
     8. Fallback: `households < 80` → `solar_home_system`; else `solar_hybrid_mini_grid`.
   - **Sizing:** `system_size_kw = round(demand * 1.25, 1)` (NULL for SHS, which uses `0.3 kW/HH`); `battery_kwh = round(daily_kwh * 1.5, 1)`; `panel_count = ceil(system_size_kw * 1000 / 550)`; `beneficiaries = round(households * 5.5)`.
   - **Feasibility (0–100):** Start `100`; deduct `security restricted (-25)`, `caution (-10)`, `terrain riverine/rocky (-10)`, `hilly (-5)`, `grid_distance > 50km (-10)`, `dispersed mini-grid (-15)`, `grid_extension without distance (-20)`. Clamped `0–100`.
   - **Confidence (0–100):** Start `50`; `+20` verified visit, `+10` approved assessment, `+10` grid distance known, `+10` counted households. Capped `100`.

3. **`CostingService` (`app/Services/CostingService.php`):**
   - **9 Components:** `solar_panels`, `batteries`, `inverter`, `mounting_structure`, `wiring_distribution` (`* 1.3` for dispersed mini-grid), `installation_labour`, `logistics_transport`, `community_training`, `monitoring_maintenance`.
   - **Logistics Multipliers (lines 85–111):** Terrain (`flat=1.0`, `hilly=1.15`, `forest=1.20`, `rocky=1.25`, `riverine=1.35`) × Distance (`>50km = 1.15`, `>100km = 1.30`) × Security (`restricted = 1.20`).
   - **Totals:** `line_total = unit_price * qty * inflation_index_used`; `contingency = subtotal * 0.05`; `grand_total = subtotal + contingency`. Snapshotted in `cost_estimates.line_items` (never recalculated on template edits).

4. **`PrioritisationService` (`app/Services/PrioritisationService.php`):**
   - **5 Criteria (lines 81–115, weights must sum to 100):** Need (`FRD * 0.30`), Population (`min(HH/1000*100, 100) * 0.25`), Institutions (`min(types * 100/6, 100) * 0.20`), Cost-Effectiveness (`max(0, 100 - cost_per_hh/5000) * 0.15`), Feasibility (`feasibility * 0.10`).
   - **Equity Modifier (lines 148–195):** National scope ONLY (forced OFF for state/LGA). Bottom 25% of States by `electrification_rate` receive `+equity_boost_value` (default `+5.0`, max `10.0`), total capped at `100`.
   - **Tie-Breaker Ranking (lines 124–141):** `total_score DESC → frd_score DESC → households DESC → cost_per_household ASC`. Assigns `rank` and `rank_within_state`.

5. **`InvestmentPlanService` (`app/Services/InvestmentPlanService.php`):**
   - Selects ranked entries until `budget_cap` or `top_n` exhausted.
   - Phasing: With `budget_cap`, Phase 1 ≤ 50% of cap, Phase 2 ≤ 80%, Phase 3 rest. Without cap, 34% / 67% / 100% by rank position.

6. **`SubscriptionService` & `PaymentService` (`app/Services/SubscriptionService.php`, `PaymentService.php`):**
   - 4 seeded plans (`Free Trial ₦0/14d`, `State Basic ₦250k/mo`, `State Pro ₦500k/mo`, `Federal Enterprise ₦2.5M/mo`).
   - `checkAccess(Tenant)`: Platform always allowed; active/valid-trial/7-day past-due grace allowed; otherwise `CheckSubscription` redirects to `/billing`.
   - Paystack via `Http::withHeaders`: `/transaction/initialize`, `/transaction/verify/{ref}`, and `POST /api/webhooks/paystack` with HMAC SHA-512 signature verification (`hash_equals`).

7. **`OnboardingService` (`app/Services/OnboardingService.php`):**
   - 4-step self-serve signup; unique kebab slug (`-2`, `-3` on collision); blocks duplicate email, duplicate Federal tenant, and double-booked State; creates 14-day trial + 24h signed verification email.

8. **`DashboardService` (`app/Services/DashboardService.php`):**
   - Single-pass `selectRaw`/`groupBy` aggregates for Federal (`<20` queries cold, `1` query warm), State, LGA, Collector, Comparison (2–4 States + auto insight), and Public Landing (`<5` queries warm).

9. **`PartnerApiService` (`app/Services/PartnerApiService.php`):**
   - Strictly read-only, Sanctum scoped (`read:communities`, `read:assessments`, `read:recommendations`, `read:prioritisation`, `read:reports-anonymised`), `throttle:60,1`, published-only prioritisation (draft returns `403`), Partner tokens round `latitude`/`longitude` to 2 decimals and exclude all personal fields, 10%/error sampled activity logging.

---

### 1.4 Tests & Code Quality

- **Pest Test Suite:** **70 Feature test files** (`tests/Feature/*.php`) + 1 Unit test file = **84 tests (596 assertions)** passing at last verification. Covers: Tenancy & Isolation (`TenantScopeTest`, `TenantResolutionTest`, `TenantIsolationTest`, `MapTenantIsolationTest`), Public Reporting (`PublicReportCreationTest`, `CascadingGeographyTest`, `DuplicateDetectionTest`, `TrackingTest`, `GpsValidationTest`, `SmsStubTest`), Field & Verification (`FieldVisitTest`, `VerificationQueueTest`, `VerifyReportTest`, `RejectReportTest`, `OfflineSyncTest`, `BulkImportTest`), GIS (`GeoBoundaryTest`, `MapApiTest`, `MapFilterTest`, `MapPerformanceTest`, `GisIntegrationTest`, `FrdPlaceholderTest`), Assessment (`AssessmentCalculationTest`, `CoincidenceFactorTest`, `FrdCalculationTest`, `ParameterOverrideTest`, `SnapshotTest`, `SupersedeTest`, `PermissionTest`), Recommendations & Costing (`RecommendationRuleTest`, `SizingTest`, `FeasibilityTest`, `LogisticsMultiplierTest`, `CostingTest`, `CostSnapshotTest`, `RecommendationSupersedeTest`, `RecommendationPermissionTest`), Prioritisation & Reports (`PrioritisationScoringTest`, `WeightValidationTest`, `EquityModifierTest`, `RankingTest`, `InvestmentPlanTest`, `ReportGenerationTest`, `PlanningPermissionTest`), Dashboards & Hardening (`DashboardTest`, `ComparisonTest`, `TimeFilterTest`, `PerformanceTest`, `SecurityTest`, `HealthEndpointTest`, `BackupCommandTest`, `SeederIdempotencyTest`, `FullFlowTest`), SaaS & Audit (`AuditFixesTest`, `SuperAdminSaasTest`, `RoleBuilderTest`, `SubscriptionTest`), Onboarding, Notifications & API (`SelfServeOnboardingTest`, `NotificationTest`, `ApiTest`, `SubscriptionSchedulerTest`), and Launch Pages (`PricingTest`, `LegalPagesTest`, `ApiDocsTest`, `PublicLinksTest`, `LandingRebuildTest`).
- **Static Analysis & Formatting:** Laravel Pint (`vendor/laravel/pint`) and Larastan PHPStan Level 6 (`phpstan.neon`) are configured and passing with 0 errors.

---

## PART 2 — EVERY PAGE & ROUTE INVENTORY

| # | Page Name | URL / Route | Who Can Access | What It Does | Key Features / Actions | Data It Shows | Empty State / Edge Cases |
| :- | :--- | :--- | :--- | :--- | :--- | :--- | :--- |
| **A. PUBLIC** | | | | | | | |
| 1 | Public Landing | `GET /` (`home`) | Guest / All | Marketing & live stats landing | CTAs to `/register-tenant`, `/pricing`, `/report`, `/login`; Alpine FAQ & mobile menu | Cached `DashboardService` live stats, static dashboard mock, 3-plan pricing teaser | Shows `0` if DB empty; `<5` queries warm |
| 2 | Pricing | `GET /pricing` (`pricing`) | Guest / All | SaaS plan comparison | Alpine Monthly/Yearly (10% off) toggle, 4 plans, comparison table, 6-Q FAQ | `subscription_plans` (with fallback defaults) | Falls back to default prices if table empty |
| 3 | Terms of Service | `GET /terms` (`terms`) | Guest / All | Legal terms | Sticky TOC, 12 Nigerian-context sections | Static Blade | Static |
| 4 | Privacy Policy | `GET /privacy` (`privacy`) | Guest / All | NDPA privacy policy | Sticky TOC, anonymisation guarantee | Static Blade | Static |
| 5 | Cookie Policy | `GET /cookies` (`cookies`) | Guest / All | Cookie disclosures | Essential + preference storage list | Static Blade | Static |
| 6 | Partner API Docs | `GET /api-docs` (`api-docs`) | Guest / All | REST API reference | Sticky sidebar, copy-cURL buttons, scopes, error codes | Static Blade (`api-docs.blade.php`) | No interactive try-it in v2.0 |
| 7 | Public Report Form | `GET /report`, `/{slug}/report` | Guest (`throttle:10,60`) | 3-step citizen report | Cascading State→LGA→Ward→Community, GPS capture, photo upload, consent | Cached `GeographyLookupService` arrays | 24h duplicate check returns original code |
| 8 | Report Success | `GET /report/success/{code}` | Guest | Submission receipt | Copy code, WhatsApp/SMS share links | Tracking code | Normalises case/whitespace |
| 9 | Track Report | `GET /track`, `GET /track/{code}` | Guest (`throttle:30,60`) | Public status tracker | Lookup `NG-...` & legacy `KOGI-...` codes | Report status timeline, original link if duplicate | Friendly not-found empty state |
| 10 | Self-Serve Onboarding | `GET /register-tenant` | Guest (Steps 1–3), Auth (Step 4) | 4-step tenant signup | Org/type, State & plan (`?plan=`), email verify, logo + 3 team invites | Available States, active `subscription_plans` | Blocks taken State, duplicate email/Federal; slug `-2` |
| 11 | Onboarding Success | `GET /onboarding/success` | Guest / Auth | Post-signup confirmation | Link to `/login` | Tenant slug | Handles missing slug gracefully |
| 12 | Login | `GET /login` (`login`) | Guest | Customized Breeze login | Email + password + remember me | Auth session | Redirects to smart `/dashboard` router |
| 13 | Public Register / Forgot Password | `/register`, `/forgot-password` | — | **NOT FOUND IN CODE** | Replaced by `/register-tenant` for org signup; self-service password reset UI not built | — | Flagged in Part 3 |
| **B. SUPER ADMIN** | | | | | | | |
| 14 | Super Admin Dashboard | `GET /super-admin/dashboard` | `Super Admin` | Platform SaaS overview | Quick links to tenants, roles, plans | MRR, Revenue, Tenants, Active/Trial/Suspended, Users, Communities, Recent tables | Empty table rows if no payments |
| 15 | Tenant Management | `GET /super-admin/tenants` | `Super Admin` | Manage all SaaS tenants | Filter/search, Edit, Switch (impersonate + log), Suspend, Activate, Cancel | Paginated `tenants` + subscriptions | Cannot suspend/switch `platform` tenant |
| 16 | Create / Edit Tenant | `GET /super-admin/tenants/create`, `/{tenant}/edit` | `Super Admin` | Provision/update tenant | Type, parent, State, status, plan, trial days | `states`, parent tenants, `subscription_plans` | Unique slug validation |
| 17 | Role Builder | `GET /super-admin/roles` | `Super Admin` | Dynamic RBAC matrix | Create/Edit role, 19-module × action checkboxes, Delete | `roles`, `PermissionCatalog::modules()` | Delete blocked if users assigned |
| 18 | User Role Assignments | `GET /super-admin/user-roles` | `Super Admin` | Assign roles across tenants | Filter by tenant, multi-role checkboxes, Deactivate user | Paginated `users`, tenant roles | Scoped to selected team ID |
| 19 | Subscription Plans | `GET /super-admin/plans`, `/create`, `/{plan}/edit` | `Super Admin` | CRUD SaaS plans | Price, cycle, limits, feature toggles, enable/disable | `subscription_plans` + subscriber counts | Unique slug validation |
| 20 | Platform Payments | `GET /super-admin/payments` | `Super Admin` | View all tenant payments | Filter by tenant, status, provider | Paginated `payments` (all tenants) | Empty state row |
| 21 | Deployment Checklist | `GET /admin/deployment-checklist` | `Super Admin` | Live launch readiness | Read-only 14-point infra/route/config probe | DB, Cache, Queue, Mail, Storage, Horizon, Backup, Routes, Favicon, 404, Debug, URL | Shows PASS / ACTION NEEDED badges |
| **C. DASHBOARDS** | | | | | | | |
| 22 | Smart Dashboard Router | `GET /dashboard` | Auth | Role-based redirector | Redirects: Super Admin→`/super-admin/dashboard`, Collector→`/dashboard/collector`, LGA Officer→`/dashboard/lga/{id}`, State roles→`/dashboard/state/{id}` | — | Falls back to tenant dashboard or `/` |
| 23 | Federal Dashboard | `GET /dashboard/federal` | `Super Admin` | National KPIs & charts | Period filter, Top 10 / All 37 toggle, Chart.js CAPEX & 12-mo trends | Cached `DashboardService::getFederalDashboard()` | Empty state if no national runs |
| 24 | State Dashboard | `GET /dashboard/state/{stateId}`, `/{slug}/dashboard/state/{stateId}` | State Admin, Analyst, Stakeholder (read-only), Super Admin | State analytics | Period filter, LGA drill-down, FRD donut & Solution bar charts | Cached `DashboardService::getStateDashboard()` | Empty state when 0 assessments |
| 25 | LGA Dashboard | `GET /dashboard/lga/{lgaId}`, `/{slug}/dashboard/lga/{lgaId}` | Assigned LGA Officer, State Admin, Analyst, Super Admin | LGA & Ward overview | Period filter, Ward table, Pending queue Verify links | Cached `DashboardService::getLgaDashboard()` | Empty states for queue/reports |
| 26 | Collector Dashboard | `GET /dashboard/collector`, `/{slug}/dashboard/collector` | Field Collector | Collector workspace | Quick links to New Visit & Bulk Import, own visits & drafts | `DashboardService::getCollectorDashboard()` | Empty state if no assigned LGAs |
| 27 | State Comparison | `GET /compare`, `/{slug}/compare` | Super Admin, State Admin, Analyst | Compare 2–4 States | Toggle 2–4 states, 3 Chart.js bars, auto insight, Export Excel | `DashboardService::getComparisonData()` | Minimum 2 states enforced |
| **D. DATA & FIELD** | | | | | | | |
| 28 | GIS Map | `GET /map`, `/{slug}/map` | Auth (scoped) | Interactive Leaflet map | Viewport fetch (max 500), MarkerCluster, FRD/status/search filters, side panel | `/api/v1/map/*`, `map_cache` | Zoom < 7 shows State centroids only |
| 29 | Geography Explorer | `GET /geography`, `/{slug}/geography` | Auth (scoped) | Browse States/LGAs/Wards/Communities | Cascading filter & counts | `states`, `lgas`, `wards`, `communities` | Tenant-scoped |
| 30 | Verification Queue & Report Detail | `GET /{slug}/field/queue`, `/{slug}/field/reports/{report}` | LGA Officer (assigned), State Admin, Super Admin | Verify/reject/assign public reports | Filters, bulk assign, Excel export, Verify/Reject/Reopen modals | `public_reports`, `verification_logs` | Empty state if LGA Officer has no assigned LGAs |
| 31 | Field Visits & Form & Detail | `GET /{slug}/field/visits`, `/create`, `/{visit}`, `/{visit}/edit` | Field Collector (assigned), LGA Officer, State Admin | Create/edit/submit/verify visits | 2-step form, GPS, photos (max 5), offline `localStorage` drafts | `field_visits`, `field_drafts` | 403 if outside assigned LGAs/Wards |
| 32 | Bulk Excel Import | `GET /{slug}/field/import` | Field Collector, State Admin | Bulk upload field visits | Download template, upload `.xlsx` (5MB), preview + error highlight, confirm | `BulkImportService` | Skips duplicates, rejects future dates |
| 33 | Assessments & Settings | `GET /{slug}/assessments`, `/create`, `/{assessment}`, `/{assessment}/edit`; `/settings/assessment-parameters`, `/appliances`, `/solar-profiles` | Analyst, State Admin, Super Admin (view for others) | Energy demand & FRD engine | Multi-step form, recalculate (supersede), parameter audit history (change reason required) | `assessments`, `assessment_parameters`, `appliances`, `solar_profiles` | Calculated/approved cannot be edited, only recalculated |
| 34 | Recommendations & Cost Templates | `GET /{slug}/recommendations`, `/generate`, `/{recommendation}`; `/settings/cost-templates` | Analyst, State Admin, Super Admin | Solution sizing & CAPEX costing | Generate, analyst override (reason required), approve, regenerate, template pricing | `recommendations`, `cost_estimates`, `cost_templates`, `cost_items` | Old cost estimates never mutated |
| **E. PLANNING & REPORTS** | | | | | | | |
| 35 | Prioritisation Runs | `GET /prioritisation`, `/create`, `/{run}` (+ `/{slug}/...`) | Admin, Analyst, Stakeholder (published only) | Multi-criteria ranking | 5 weight sliders (sum=100), national equity toggle, publish, export PDF/XLSX | `prioritisation_runs`, `prioritisation_entries` | Stakeholder cannot view drafts |
| 36 | Investment Plans | `GET /plans`, `/create`, `/{plan}` (+ `/{slug}/...`) | Admin, Analyst, Stakeholder (published only) | Phased investment plans | Optional budget cap live preview, Phase 1–3 cards, inline item edits, approve/publish | `investment_plans`, `investment_plan_items` | Read-only for Stakeholder Viewer |
| 37 | Reports Hub | `GET /reports`, `/{slug}/reports` | Auth (policy-gated per report type) | Generate & download reports | 5 report cards, mandatory anonymisation checkbox for Partner Pipeline, 1h signed downloads | `report_exports` | Partner Pipeline blocks PDF (XLSX/CSV only) |
| **F. BILLING, NOTIFICATIONS & API** | | | | | | | |
| 38 | Tenant Billing & Callback | `GET /billing`, `/{slug}/billing`, `GET /billing/callback` | Tenant Admin / Auth (exempt from paywall) | Manage subscription | Current plan card, Paystack checkout, payment history, cancel subscription | `tenant_subscriptions`, `subscription_plans`, `payments` | Paywall redirects expired tenants here |
| 39 | API Token Manager | `GET /api-tokens` | Super Admin, State Admin, Partner tenant | Manage Sanctum tokens | Create scoped token (shown once), revoke token | `personal_access_tokens` | 403 for non-admin/non-partner |
| 40 | Notifications & Bell | `GET /notifications` + Topbar Bell | Auth | In-app alerts & email prefs | Filter All/Unread, mark read, toggle email preferences per event | `notifications`, `users.notification_preferences` | Unread count cached 2m |
| **G. ERRORS** | | | | | | | |
| 41 | Error Pages | `404`, `403`, `500`, `errors.suspended` | All | Branded error pages | Go Home + Go to Dashboard / Sign Out | Static Blade | Zero stack traces in production |
| **H. PARTNER API (`routes/api.php`)** | | | | | | | |
| 42 | `GET /api/v1/health` | Public | Monitoring health | — | `{status: "ok", version: "v2.0"}` | — |
| 43 | `GET /api/v1/communities` & `/{id}` | `auth:sanctum`, `throttle:60,1`, `read:communities` | Paginated communities + detail | `state_id`, `lga_id`, `frd_level`, `per_page` (max 50) | `{data, meta}` | Partner token rounds lat/lng to 2 decimals; 0 personal data |
| 44 | `GET /api/v1/assessments` | `auth:sanctum`, `throttle:60,1`, `read:assessments` | Calculated/approved assessments | `community_id`, `per_page` | `{data, meta}` | Tenant-scoped for State tokens |
| 45 | `GET /api/v1/recommendations` | `auth:sanctum`, `throttle:60,1`, `read:recommendations` | Recommendations + CAPEX | `community_id`, `per_page` | `{data, meta}` | Tenant-scoped for State tokens |
| 46 | `GET /api/v1/prioritisation` | `auth:sanctum`, `throttle:60,1`, `read:prioritisation` | Published rankings only | `run_id`, `per_page` | `{data, meta}` | Draft run returns `403` |
| 47 | `GET /api/v1/states` | `auth:sanctum`, `throttle:60,1`, `read:reports-anonymised` | All 37 States | — | `{data, meta}` | Includes `electrification_rate` |

*Additional internal routes verified:* `/platform` (legacy Federal platform dashboard/create/detail — still active for backward compatibility alongside `/super-admin/*`), `/{slug}/users/invite`, `POST /api/v1/sms/inbound` (`throttle:100,60`), `POST /api/webhooks/paystack` (HMAC SHA-512), `GET /api/geography/*`, `GET/POST /api/v1/field/drafts/*`, `GET /api/v1/map/*`. **Zero routes without UI found.**

---

## PART 3 — RECOMMENDATIONS: IMPROVE, MODIFY, ADD

### A. IMPROVE (Polish Existing Code — No New Features)

1. **Performance — `DashboardService::buildMonthlyTrends()` Loads Raw Rows Into PHP Memory**
   - **Problem:** `app/Services/DashboardService.php:764–790` fetches all `PublicReport` and `Assessment` rows from the past 12 months (`->get(['created_at', 'status'])`) and loops in PHP. At 100,000+ reports, this will consume excessive memory and time on cache miss.
   - **Impact:** High | **Effort:** Small
   - **Recommended Fix:** Replace with a single `GROUP BY DATE_FORMAT(created_at, '%Y-%m')` (MySQL) / `strftime('%Y-%m', created_at)` (SQLite) SQL aggregate query.

2. **Performance — Synchronous PDF/Excel Generation in Livewire Actions**
   - **Problem:** `app/Livewire/Planning/ReportsHub.php:40–116` and `PrioritisationDetail.php:95` pass `$sync = true` to `ReportService::queueExport()`, blocking the HTTP worker during Dompdf rendering of large 100-row State/National PDFs.
   - **Impact:** High | **Effort:** Small
   - **Recommended Fix:** Default `$sync = false` in production so `GenerateReport` runs asynchronously via queue/Horizon, and poll `recentExports` in `ReportsHub` with `wire:poll.5s` while any row has `status = queued`.

3. **Security — Hardcoded Role Checks Still Present Alongside Dynamic Permissions**
   - **Problem:** While `PermissionCatalog` and `RoleBuilder` exist, several Livewire `mount()` methods (e.g., `StateDashboard.php:25`, `LgaDashboard.php:29`, `ComparisonView.php:29`, `ApiTokenManager.php:26`) still check `$user->hasRoleInTenant(UserRole::StateAdmin)` instead of `$user->can('dashboard.view')` / `$user->can('assessments.view')`. Custom roles created in `RoleBuilder` (e.g., `"Regional Analyst"`) would get `403` on those pages.
   - **Impact:** High | **Effort:** Medium
   - **Recommended Fix:** Replace hardcoded `hasRoleInTenant()` checks in Livewire `mount()` and `sidebar.blade.php` with `$user->can('<module>.<action>')` permission checks.

4. **Security — Missing Password Reset Flow (`/forgot-password`)**
   - **Problem:** `password_reset_tokens` table exists (`0001_01_01_000000_create_users_table.php`), and `app/Livewire/Auth/Login.php` exists, but `/forgot-password` and `/reset-password/{token}` routes/UI are **NOT FOUND IN CODE**. Locked-out State Admins cannot self-recover passwords.
   - **Impact:** High | **Effort:** Small
   - **Recommended Fix:** Add `ForgotPassword` and `ResetPassword` Livewire components using Laravel's `Password::sendResetLink()` and `Password::reset()`.

5. **Security — `RempBackupCommand` Does Not Dump MySQL Table Data**
   - **Problem:** `app/Console/Commands/RempBackupCommand.php:47–55` zips `database/database.sqlite` when using SQLite, but on MySQL it only writes `database/manifest.json` (row counts) without running `mysqldump` or streaming SQL dumps.
   - **Impact:** High | **Effort:** Medium
   - **Recommended Fix:** Add a `mysqldump` execution step (with `Symfony\Component\Process\Process` using `--single-transaction --quick` and a `.my.cnf` temp credentials file) when `config('database.default') === 'mysql'`, verifying non-zero dump size before zipping.

6. **Security — Paystack Webhook Idempotency & Amount Verification**
   - **Problem:** `app/Services/PaymentService.php:123–145` verifies `data.status === 'success'` from Paystack, but does not assert that `data.amount` (in kobo) matches `(int) round($payment->amount_ngn * 100)` or `data.currency === 'NGN'`.
   - **Impact:** High | **Effort:** Small
   - **Recommended Fix:** Assert `((int) $response->json('data.amount')) === (int) round((float) $payment->amount_ngn * 100)` and `strtoupper((string) $response->json('data.currency')) === 'NGN'` before activating the subscription.

7. **UX & Reliability — Missing Plan Limit Enforcement (Max Users / Max Communities)**
   - **Problem:** `subscription_plans` stores `max_users` and `max_communities` (`2026_01_01_000310_create_subscription_plans_table.php`), and displays them on `/pricing` and `/billing`, but `InviteTenantUser` and `Community` creation do not enforce these quotas.
   - **Impact:** Medium | **Effort:** Small
   - **Recommended Fix:** Add `SubscriptionService::canAddUser(Tenant)` and `canAddCommunity(Tenant)` checks in `InviteTenantUser` and `BulkImportService` / community creation.

8. **UX — Missing Tooltips on Recommendation Detail & Cost Templates**
   - **Problem:** `x-info-tooltip` was added to `create-prioritisation-run.blade.php`, `assessment-parameters.blade.php`, and `solar-profiles.blade.php`, but `recommendation-detail.blade.php` (`Feasibility Score`, `Confidence Score`, `Cost per Household`) and `cost-templates.blade.php` (`Inflation Index`) do not yet render `<x-info-tooltip>`.
   - **Impact:** Low | **Effort:** Small
   - **Recommended Fix:** Add `<x-info-tooltip>` to those 4 labels.

---

### B. MODIFY (Behavioural & Policy Trade-Offs)

1. **Prioritisation Cost-Effectiveness Formula Penalises Remote/Riverine Communities**
   - **Problem:** `PrioritisationService::scoreCommunity()` (`app/Services/PrioritisationService.php:98`) uses `100 - (cost_per_hh / 5000)`. At 2026 Nigerian mini-grid CAPEX (₦130,000–₦500,000+/HH, plus riverine/remote logistics multipliers up to `1.35 * 1.30 = 1.75x`), many legitimate remote rural communities score near `0` on Cost-Effectiveness, systematically favouring peri-urban villages.
   - **Impact:** High | **Effort:** Small
   - **Recommended Fix:** Normalise `cost_per_household` relative to the run's median or 90th-percentile cost (min-max percentile scaling) or raise the denominator from `5000` to `15000`, and allow configurable equity boost up to `+15` points for remote/riverine terrain.

2. **Equity Modifier Only Uses State-Level `electrification_rate`**
   - **Problem:** `PrioritisationService::lowestElectrificationQuartileStateIds()` (`app/Services/PrioritisationService.php:148`) relies on `states.electrification_rate`, which is nullable and not seeded for all 37 States in `StateSeeder.php`. If `electrification_rate` is null for all states, `lowestElectrificationQuartileStateIds()` returns `[]` and applies `+0` bonus silently.
   - **Impact:** High | **Effort:** Small
   - **Recommended Fix:** Seed real World Bank / NBS / REA baseline electrification rates for all 37 States in `StateSeeder`, and warn in `CreatePrioritisationRun` if fewer than 4 states have rates populated.

3. **Onboarding Email Verification Blocks Immediate Exploration**
   - **Problem:** `TenantOnboarding` Step 3 (`app/Livewire/Onboarding/TenantOnboarding.php:120`) requires clicking an email verification link before Step 4 / Dashboard. In low-connectivity government offices or where corporate spam filters delay mail, this adds drop-off friction.
   - **Impact:** Medium | **Effort:** Small
   - **Recommended Fix:** Allow immediate login into the 14-day Trial workspace with a persistent topbar banner ("Verify your email within 48 hours to unlock exports and team invites") while gating external emails/invites until verified.

4. **Pricing Limits for `State Basic` (5,000 Communities vs Real State Counts)**
   - **Problem:** Large northern States (e.g., Kano, Kaduna, Katsina) can exceed 5,000 settlements across 23–44 LGAs, while smaller States have fewer than 1,500.
   - **Impact:** Low | **Effort:** Small
   - **Recommended Fix:** Document clearly that `State Basic` is for initial LGA pilots (5–10 LGAs) and `State Pro` is for state-wide rollout, or tie limits to LGAs rather than raw community rows.

---

### C. ADD (Missing Capabilities for Real National Launch)

#### P0 — Must Have Before Production Launch
1. **Two-Factor Authentication (TOTP 2FA) for Super Admin & State Admins:** Protects national multi-tenant governance and Paystack billing controls.
2. **Real MySQL Dump + Automated Restore Verification Drill:** Upgrade `remp:backup` to run `mysqldump` and add a weekly restore verification script.
3. **Activity Log / Audit Viewer UI (`/super-admin/audit-logs` & `/{slug}/audit-logs`):** `activity_log` records every action, but there is currently no UI to search, filter, or export audit logs for government compliance.
4. **Live SMS / USSD Gateway Integration (Termii / Africa's Talking):** `SmsReportingService` and `POST /api/v1/sms/inbound` are currently a webhook stub; rural citizens without smartphones need live inbound SMS/USSD shortcode connectivity and outbound SMS tracking receipts.
5. **NDPA Data Subject Export & Deletion Tool:** Required to operationalise the Privacy Policy commitment ("request access, correction, or deletion of personal contact fields").

#### P1 — Should Have Within 1–2 Months Post-Launch
6. **WhatsApp Bot Reporting & Verification Updates:** High penetration in rural Nigeria; reuses `PublicReportingService` and `CreatePublicReport`.
7. **Multilingual Public Portal (English, Hausa, Yoruba, Igbo, Pidgin):** Essential for inclusive citizen reporting on `/report` and `/track`.
8. **Real OSM/INEC Ward & LGA GeoJSON Polygons:** `GeoBoundarySeeder` currently stores simplified bounding-box rectangles (`TODO` placeholder from Step 4); replace with official administrative polygons.
9. **PWA / Offline Tile Caching for Field Collectors:** Collectors already have offline `localStorage` drafts, but Leaflet OSM tiles require connectivity without a Service Worker tile cache.
10. **Dedicated Funder / Donor Portal (Read-Only Pipeline View):** Lets World Bank, AfDB, REA, and mini-grid developers browse anonymised investment-ready projects interactively in addition to Excel/API.

#### P2 — Nice to Have (Roadmap)
11. **Public Anonymised National Transparency Map:** Citizen-facing read-only map of national electrification progress (no personal data).
12. **Satellite / Nighttime-Lights Demand Cross-Check & AI Forecasting:** Validate reported household counts and project 5-year load growth.
13. **Direct NERC / REA Mini-Grid Permit & Tariff Export Integration:** Export REMP dossiers in REA NEP/DARES submission templates.

---

## PART 4 — LAUNCH READINESS CHECKLIST (GO / NO-GO)

| Category | Item | Current Status | Action Required Before Go-Live |
| :--- | :--- | :--- | :--- |
| **Code** | Pest Test Suite (Steps 1–12: 84 passed, 596 assertions) | **PASS** | Re-run on production staging DB before release |
| **Code** | Laravel Pint (`--test`) | **PASS** | Keep in CI pre-merge |
| **Code** | Larastan PHPStan Level 6 (`0 errors`) | **PASS** | Keep in CI pre-merge |
| **Code** | Vite Production Build (`npm run build`) | **PASS** | Run in CI/CD deploy step |
| **Security** | Role & Tenant Isolation (`TenantScope`, Spatie Teams) | **PASS** | Migrate remaining `hasRoleInTenant()` checks to `->can()` |
| **Security** | Subscription Paywall & Suspended 403 Guard | **PASS** | Enforce `max_users` / `max_communities` quotas |
| **Security** | Partner API Scopes, 2-Decimal Rounding & 60/min Rate Limit | **PASS** | Verify reverse proxy forwards real client IP (`TrustProxies`) |
| **Security** | Paystack HMAC SHA-512 Webhook Signature | **PASS** | Add amount/currency verification in `PaymentService::verifyPaystack()` |
| **Security** | Password Reset (`/forgot-password`) & Super Admin 2FA | **NOT FOUND** | Implement before public production launch |
| **Data** | Idempotent `DatabaseSeeder` (37 States, 774 LGAs, Kogi Pilot) | **PASS** | Seed real baseline `states.electrification_rate` for all 37 States |
| **Data** | Full National Gazette Wards (non-pilot States) | **NEEDS CHECK** | Replace 5-ward placeholders for the other 36 States |
| **Infra** | MySQL Database Migrated & Seeded (`nremp`) | **PASS** | Provision managed MySQL with automated snapshots |
| **Infra** | Queue Worker / Horizon & Cron Scheduler (`schedule:run`) | **NEEDS CHECK** | Configure Supervisor + system cron on production server |
| **Infra** | `remp:backup` Full MySQL Dump + Restore Test | **NEEDS CHECK** | Add `mysqldump` execution for MySQL connection |
| **Infra** | `GET /health` & `/admin/deployment-checklist` | **PASS** | Wire external uptime monitor to `GET /health` |
| **Infra** | Production `.env` (`APP_DEBUG=false`, `APP_URL`, live Mail & Paystack keys) | **NEEDS CHECK** | Local `.env` currently has `APP_DEBUG=true`, `MAIL_MAILER=log`, no Paystack keys |
| **Legal** | `/pricing`, `/terms`, `/privacy`, `/cookies`, `/api-docs` | **PASS** | Have legal counsel review Terms & NDPA Privacy Policy |
| **Demo** | End-to-End `FullFlowTest` + Manual Browser Walkthrough per Role | **PASS** (automated) / **NEEDS CHECK** (manual browser) | Complete manual QA across all 7 roles on staging |

### Overall Go / No-Go Verdict
- **Pilot / Staging / Investor Demo:** **GO** — All 12 steps are complete, verified by 84 passing Pest tests (596 assertions), Larastan Level 6 clean, Pint clean, and seeded on MySQL.
- **Public Production Launch:** **CONDITIONAL GO (Fix 4 P0 items first)** — (1) Add `mysqldump` to `remp:backup`, (2) add `/forgot-password` + Super Admin 2FA, (3) verify Paystack amount/currency in `PaymentService`, and (4) configure production `.env` (live Paystack, SMTP mail, `APP_DEBUG=false`, Supervisor/Horizon, cron).
