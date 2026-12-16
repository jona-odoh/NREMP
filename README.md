# Rural Electrification Decision Support System (REDSS)

National multi-tenant rural electrification needs assessment, demand modelling, costing, and investment planning platform for Nigeria — scaling from the Kogi State pilot (Okene, Idah, Kabba/Bunu) to all 36 States + FCT and 774 LGAs.

## How It Works

1. **Collect** — Authorised field teams capture household counts, GPS coordinates, public facilities, terrain, security status, and grid distance offline or via Excel bulk import.
2. **Verify** — Assigned LGA officers and State administrators review and verify field visits with a full audit trail.
3. **Assess** — Energy analysts calculate household and institutional demand, daily kWh, and an auditable 0 to 100 FRD severity score using State solar profiles and coincidence factors.
4. **Decide** — Planners generate rule-based electrification recommendations, inflation-indexed Naira CAPEX estimates, weighted rankings, and budget-capped investment plans.

## Commercial Engagement

Pricing is negotiated per client (Federal, State, or Partner) under a separate agreement. Standard self-serve billing and Paystack checkout are disabled. Use `/contact` to request a demo or proposal.

## Stack

- Laravel 13, PHP 8.4, MySQL, Tailwind CSS v4 + Vite, Blade + Livewire v4 + Alpine.js
- Leaflet + MarkerCluster, Chart.js, Dompdf, Maatwebsite Excel
- Spatie Permission (Teams), Spatie Activity Log, Laravel Sanctum
- Pest, Laravel Pint, Larastan (Level 6)

## Setup

1. Copy `.env.example` to `.env` and configure MySQL (`DB_*`) and `APP_NAME="Rural Electrification Decision Support System"`.
2. Install dependencies: `composer install` and `npm install && npm run build`.
3. Run migrations and seeders: `php artisan migrate --seed`.
4. Verify `GET /health` returns HTTP 200 and review `/admin/deployment-checklist`.

## Public Design & Legal Compliance

- **Anti-Slop Public Design**: Clean white backgrounds (`bg-white`), mixed layouts, Sora + Inter typography, solid theme tokens, zero raw hex in Blade, zero emojis, zero fake testimonials, and zero unsupported claims.
- **Licensed Illustrative Photography**: Up to 5 licensed Unsplash/Pexels photos across public pages with descriptive `alt` text, explicit `width`/`height`, graceful HTML fallback, and `"Illustrative photo — not a project site"` captions.
- **No Third-Party Trackers in v2.0**: Zero Google Analytics, Facebook Pixel, Hotjar, or advertising scripts are loaded.
- **NDPA Privacy, Consent & Data Deletion**: Dedicated `/privacy`, `/terms`, `/cookies`, and `/refund-policy` pages, accessible `<x-cookie-banner />`, consent checkboxes on forms, and Super Admin data deletion anonymisation at `/super-admin/deletion-requests`. Data is collected by authorised field teams and government partners only (no public reporting portal).

## Blog / News CMS & Share Icons

- Multi-tenant Blog CMS at `/super-admin/blog` and `/{tenantSlug}/blog`, gated by `BlogPostPolicy`.
- Public routes: `/blog`, `/blog/{slug}`, `/blog/category/{slug}`, `/blog/tag/{slug}`, `/blog/search`, `/blog/feed.xml`, and `/sitemap.xml`.
- Privacy-respecting `<x-share-buttons />` with 6 monochrome links (X, LinkedIn, Facebook, WhatsApp, Email, Copy Link), `rel="noopener"`, `aria-label`, zero share counts, and zero UTM tracking params.

## Discord Error Monitoring

Application errors (`error`, `critical`, `alert`, `emergency`), unhandled exceptions, and failed queued jobs are mirrored to Discord in real-time and stored in `error_logs` viewable at `/super-admin/error-logs`.

1. Create a Discord server and private channel `#remp-errors`.
2. Channel Settings -> Integrations -> Webhooks -> New Webhook -> Name **"Decision Support System Errors"** -> Copy URL.
3. Paste into `.env` (`DISCORD_ERRORS_WEBHOOK_URL=`, `DISCORD_ENABLED=true`, `LOG_STACK=single,discord`).
4. Run `php artisan config:clear` and `php artisan remp:test-discord-error`.
5. Confirm the alert in Discord and `/super-admin/error-logs`.
6. Use separate webhook URLs for production vs local development.
