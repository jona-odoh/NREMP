# REMP v2.0 — National Rural Electrification Needs Assessment & Planning Platform

A national-scale, multi-tenant Laravel platform for assessing rural electrification needs, verifying community reports, mapping demand on GIS, sizing solar/grid solutions, estimating CAPEX, prioritising investments, and generating government & anonymised partner reports across Nigeria's **36 States + FCT, 774 LGAs, ~8,812 Wards, and 100,000+ communities**.

## Technology Stack
- **Backend:** Laravel 13, PHP 8.4, MySQL (SQLite in tests)
- **Frontend:** Blade, Livewire v4, Alpine.js, Tailwind CSS v4 + Vite
- **GIS & Charts:** Leaflet 1.9 + Leaflet.markercluster, Chart.js
- **Multi-Tenancy & Auth:** Row-level tenancy (`BelongsToTenant` + `TenantScope`), Spatie Permission (Teams: `team_id = tenant_id`), Laravel Sanctum, Spatie Activity Log
- **Reporting & Queues:** Dompdf (`barryvdh/laravel-dompdf`), Maatwebsite Excel, Laravel Queue + Horizon
- **Quality & Testing:** Pest v4, Laravel Pint, Larastan (PHPStan Level 6)

## Local Setup
```bash
composer install
npm install
cp .env.example .env
php artisan key:generate
php artisan storage:link
php artisan migrate --seed
npm run build
php artisan serve
```

### Default Seeded Demo Accounts (Password: `password`)
- **Federal Super Admin:** `admin@remp.gov.ng`
- **Kogi State Admin:** `admin@kogi.remp.gov.ng`
- **Kogi LGA Officers:** `officer.okene@kogi.remp.gov.ng`, `officer.idah@kogi.remp.gov.ng`, `officer.kabba-bunu@kogi.remp.gov.ng`
- **Kogi Field Collectors:** `collector1@kogi.remp.gov.ng`, `collector2@kogi.remp.gov.ng`
- **Kogi Energy Analyst:** `analyst@kogi.remp.gov.ng`
- **Kogi Stakeholder Viewer (Read-only):** `stakeholder@kogi.remp.gov.ng`

## Tenancy & Onboarding
- Supports both subdomain (`{slug}.remp.com.ng`) and path (`remp.com.ng/{slug}`) resolution.
- Federal Super Admins onboard new State tenants from `/platform/tenants/create`, which auto-seeds LGAs, Wards, default roles, appliance library copy, and invites the State Admin.

## Roles (Spatie Permission Teams)
- **Super Admin (Federal):** National scope, tenant onboarding, national prioritisation & reports, deployment checklist.
- **State Admin:** Single State tenant — manages LGAs, users, parameters, templates, approvals, and state plans.
- **LGA Officer:** Scoped strictly to `assigned_lga_ids` for report & visit verification.
- **Field Collector:** Offline-capable field visits and bulk Excel import within assigned LGAs/Wards.
- **Energy Analyst:** Assessments, recommendations, cost modelling, and prioritisation runs.
- **Stakeholder Viewer:** Read-only access to published runs, plans, and dashboards.

## Testing & Code Quality
```bash
php vendor/pestphp/pest/bin/pest
php vendor/laravel/pint/builds/pint --test
php vendor/phpstan/phpstan/phpstan analyse --memory-limit=512M
```

## Backups & Monitoring
- **Backup Command:** `php artisan remp:backup` (writes compressed archive to `storage/backups/remp-backup-{date}.zip`, retains last 7 backups, logs to activity log). Scheduled daily at `02:00` `Africa/Lagos` in `routes/console.php`.
- **Health Endpoint:** `GET /health` (unauthenticated JSON: `{status, db, cache, queue, version}`).
- **Deployment Checklist UI:** `GET /admin/deployment-checklist` (Federal Super Admin only).

## Public & Launch URLs
- **Landing:** `/` *(Layout inspired by Skilline structure; all copy, brand tokens, and HTML/SVG assets are 100% original REMP)*
- **Pricing:** `/pricing` (Monthly/Yearly toggle, 4 plans, comparison table, FAQ)
- **Self-Serve Onboarding:** `/register-tenant`
- **Legal:** `/terms`, `/privacy`, `/cookies`
- **Partner API Docs:** `/api-docs`
- **Health Endpoint:** `GET /health` and `GET /api/v1/health`

## Production Launch Checklist
1. Set `APP_ENV=production`, `APP_DEBUG=false`, `APP_URL=https://remp.com.ng`, `APP_TIMEZONE=Africa/Lagos`.
2. Configure `DB_*`, `MAIL_MAILER`, `MAIL_FROM_ADDRESS=hello@remp.com.ng`, `QUEUE_CONNECTION=database` (or Redis with Horizon), `SMS_WEBHOOK_TOKEN`.
3. Configure live Paystack keys: `PAYSTACK_PUBLIC_KEY`, `PAYSTACK_SECRET_KEY`, `PAYSTACK_WEBHOOK_SECRET` (point webhook to `POST /api/webhooks/paystack`).
4. Run `php artisan storage:link && php artisan migrate --force && php artisan optimize`.
5. Run `npm run build`.
6. Configure cron for `php artisan schedule:run` (`00:00` expire subscriptions, `02:00` backup, `08:00` expiring reminders) and Supervisor for `php artisan queue:work` / `php artisan horizon`.
7. Verify `GET /health` returns HTTP 200 and review `/admin/deployment-checklist`.
