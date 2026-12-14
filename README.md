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


## Public Design & Legal Compliance (Step 13b)

- **Anti-Slop Public Design**: Clean white backgrounds (`bg-white`), mixed layouts (plain stats row, vertical workflow list, alternating feature splits, pricing table teaser, and pricing cards only on `/pricing`), Sora + Inter typography, solid REMP theme tokens, zero raw hex in Blade, zero emojis, zero fake testimonials, and zero unsupported claims.
- **Licensed Illustrative Photography**: Up to 5 licensed Unsplash/Pexels photos across public pages with descriptive `alt` text, explicit `width`/`height`, graceful HTML fallback on load failure, and explicit `"Illustrative photo — not a REMP project site"` captions.
- **Subtle Accessible Motion**: Once-only `translate-y-2` fade-up on Hero and CTA banners via `resources/js/public.js` with full `@media (prefers-reduced-motion: reduce)` support.
- **No Third-Party Trackers in v2.0**: Zero Google Analytics, Facebook Pixel, Hotjar, or advertising scripts are loaded on public or authenticated pages.
- **NDPA Privacy, Consent & Data Deletion**:
  - Dedicated legal pages at `/privacy`, `/terms`, `/cookies`, and `/refund-policy`.
  - Accessible Alpine cookie consent banner (`<x-cookie-banner />`) on public pages.
  - Explicit consent checkboxes on `/report`, `/register-tenant`, `/contact`, and `/billing`, storing `consent_at` timestamps on `public_reports` and `users`.
  - User-initiated data deletion requests (`deletion_requests` table) reviewed by Super Admin at `/super-admin/deletion-requests` and executed via `DeletionService::approveAndAnonymise()`.


## Blog / News CMS & Share Icons (Step 14)

- **Multi-Tenant Blog CMS**: Managed at `/super-admin/blog` (Super Admin — global + all tenants) and `/{tenantSlug}/blog` (State/Federal Admins — own tenant only). Enforced via `BlogPostPolicy` (LGA Officers, Field Collectors, and Stakeholder Viewers receive `403`).
- **Markdown Editor & Scheduling**: Plain Markdown editor with Alpine Write/Preview toggle (powered by Laravel's built-in `Str::markdown()`), automatic reading time calculation, collision-safe slugs (`-2`, `-3`), required alt text for featured images, cached view counting (`BlogService::incrementViews()` + hourly sync), and scheduled publishing via `routes/console.php`.
- **Public Blog, RSS & Sitemap**: `/blog`, `/blog/{slug}`, `/blog/category/{slug}`, `/blog/tag/{slug}`, `/blog/search?q=`, `/blog/feed.xml`, and `/sitemap.xml`.
- **Privacy-Respecting Share Buttons**: `<x-share-buttons />` provides 6 monochrome REMP-themed share links (X, LinkedIn, Facebook, WhatsApp, Email, Copy Link) with `rel="noopener"`, `aria-label`, zero fake share counts, and zero UTM tracking parameters.


## Discord Error Monitoring (Step 15)

REMP v2.0 mirrors all application errors (`error`, `critical`, `alert`, `emergency`), unhandled exceptions, failed queued jobs, and webhook errors to a private Discord channel in real-time, while storing redacted copies in `error_logs` viewable at `/super-admin/error-logs`.

### Setup Steps
1. Create a Discord server and a private channel named `#remp-errors`.
2. Open **Channel Settings -> Integrations -> Webhooks -> New Webhook**, name it **REMP Errors**, and click **Copy Webhook URL**.
3. Paste the URL into your local or production `.env` (never commit real webhook URLs):
   ```env
   LOG_STACK=single,discord
   DISCORD_ERRORS_WEBHOOK_URL=https://discord.com/api/webhooks/...
   DISCORD_ENABLED=true
   DISCORD_MENTION_ROLE_ID=
   ```
4. Clear config cache and run the test command:
   ```bash
   php artisan config:clear
   php artisan remp:test-discord-error
   ```
5. Confirm the test alert appears in `#remp-errors` and in `/super-admin/error-logs` (Super Admin only).
6. Use a separate Discord webhook URL for production vs local development so test errors never mix with production alerts.
