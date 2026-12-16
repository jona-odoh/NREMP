@php
    $baseUrl = rtrim(url('/api/v1'), '/');
    $endpoints = [
        [
            'id' => 'health',
            'name' => 'Health Check',
            'method' => 'GET',
            'path' => '/api/v1/health',
            'scope' => 'None (Public)',
            'desc' => 'Returns service health and API version for partner uptime monitoring.',
            'params' => [],
            'curl' => "curl -H \"Accept: application/json\" \"{$baseUrl}/health\"",
            'response' => "{\n  \"status\": \"ok\",\n  \"version\": \"v2.0\"\n}",
        ],
        [
            'id' => 'communities',
            'name' => 'List Communities',
            'method' => 'GET',
            'path' => '/api/v1/communities',
            'scope' => 'read:communities',
            'desc' => 'Paginated list of communities (max 50/page) with latest FRD score and level. No reporter contact data.',
            'params' => [
                ['state_id', 'integer', 'No', 'Filter by State ID'],
                ['lga_id', 'integer', 'No', 'Filter by LGA ID'],
                ['frd_level', 'string', 'No', 'critical, high, moderate, low, unassessed'],
                ['per_page', 'integer', 'No', 'Results per page (1â€“50, default 20)'],
            ],
            'curl' => "curl -H \"Authorization: Bearer YOUR_TOKEN\" -H \"Accept: application/json\" \"{$baseUrl}/communities?per_page=20\"",
            'response' => "{\n  \"data\": [\n    {\n      \"id\": 1,\n      \"name\": \"Obehira\",\n      \"state\": \"Kogi\",\n      \"lga\": \"Okene\",\n      \"ward\": \"Bariki\",\n      \"latitude\": 7.55,\n      \"longitude\": 6.23,\n      \"households\": 350,\n      \"electrification_status\": \"active\",\n      \"frd_score\": 82.0,\n      \"frd_level\": \"critical\"\n    }\n  ],\n  \"meta\": { \"current_page\": 1, \"per_page\": 20, \"total\": 10 }\n}",
        ],
        [
            'id' => 'community-detail',
            'name' => 'Community Detail',
            'method' => 'GET',
            'path' => '/api/v1/communities/{id}',
            'scope' => 'read:communities',
            'desc' => 'Single community profile with latest calculated assessment, recommendation, and CAPEX summary.',
            'params' => [
                ['id', 'integer (path)', 'Yes', 'Community ID'],
            ],
            'curl' => "curl -H \"Authorization: Bearer YOUR_TOKEN\" -H \"Accept: application/json\" \"{$baseUrl}/communities/1\"",
            'response' => "{\n  \"data\": {\n    \"id\": 1,\n    \"name\": \"Obehira\",\n    \"assessment\": { \"demand_kw\": 70.0, \"frd_score\": 82.0, \"frd_level\": \"critical\" },\n    \"recommendation\": { \"solution_type\": \"solar_hybrid_mini_grid\", \"grand_total_ngn\": 45500000 }\n  }\n}",
        ],
        [
            'id' => 'assessments',
            'name' => 'List Assessments',
            'method' => 'GET',
            'path' => '/api/v1/assessments',
            'scope' => 'read:assessments',
            'desc' => 'Calculated and approved community energy demand assessments.',
            'params' => [
                ['community_id', 'integer', 'No', 'Filter by Community ID'],
                ['per_page', 'integer', 'No', 'Results per page (1â€“50)'],
            ],
            'curl' => "curl -H \"Authorization: Bearer YOUR_TOKEN\" -H \"Accept: application/json\" \"{$baseUrl}/assessments\"",
            'response' => "{\n  \"data\": [\n    { \"id\": 5, \"community_id\": 1, \"community\": \"Obehira\", \"demand_kw\": 70.0, \"energy_kwh\": 420.0, \"frd_score\": 82.0, \"frd_level\": \"critical\", \"date\": \"2026-12-12\" }\n  ],\n  \"meta\": { \"current_page\": 1, \"per_page\": 20, \"total\": 5 }\n}",
        ],
        [
            'id' => 'recommendations',
            'name' => 'List Recommendations',
            'method' => 'GET',
            'path' => '/api/v1/recommendations',
            'scope' => 'read:recommendations',
            'desc' => 'Technical electrification solution sizing and CAPEX cost estimates.',
            'params' => [
                ['community_id', 'integer', 'No', 'Filter by Community ID'],
                ['per_page', 'integer', 'No', 'Results per page (1â€“50)'],
            ],
            'curl' => "curl -H \"Authorization: Bearer YOUR_TOKEN\" -H \"Accept: application/json\" \"{$baseUrl}/recommendations\"",
            'response' => "{\n  \"data\": [\n    { \"id\": 5, \"community\": \"Obehira\", \"solution\": \"solar_hybrid_mini_grid\", \"system_size_kw\": 87.5, \"battery_kwh\": 630.0, \"grand_total\": 45500000, \"cost_per_household\": 130000, \"feasibility\": 88.0, \"confidence\": 90.0 }\n  ],\n  \"meta\": { \"current_page\": 1, \"per_page\": 20, \"total\": 5 }\n}",
        ],
        [
            'id' => 'prioritisation',
            'name' => 'Published Prioritisation',
            'method' => 'GET',
            'path' => '/api/v1/prioritisation',
            'scope' => 'read:prioritisation',
            'desc' => 'Ranked priority list from published runs only. Requesting a draft run returns HTTP 403.',
            'params' => [
                ['run_id', 'integer', 'No', 'Published Prioritisation Run ID (defaults to latest published)'],
                ['per_page', 'integer', 'No', 'Results per page (1â€“50)'],
            ],
            'curl' => "curl -H \"Authorization: Bearer YOUR_TOKEN\" -H \"Accept: application/json\" \"{$baseUrl}/prioritisation\"",
            'response' => "{\n  \"data\": [\n    { \"rank\": 1, \"community\": \"Obehira\", \"state\": \"Kogi\", \"lga\": \"Okene\", \"frd_score\": 82.0, \"total_score\": 78.4, \"grand_total\": 45500000 }\n  ],\n  \"meta\": { \"current_page\": 1, \"per_page\": 20, \"total\": 5 }\n}",
        ],
        [
            'id' => 'states',
            'name' => 'List States',
            'method' => 'GET',
            'path' => '/api/v1/states',
            'scope' => 'read:reports-anonymised',
            'desc' => 'All 36 Nigerian States + FCT with electrification rates and cached community totals.',
            'params' => [],
            'curl' => "curl -H \"Authorization: Bearer YOUR_TOKEN\" -H \"Accept: application/json\" \"{$baseUrl}/states\"",
            'response' => "{\n  \"data\": [\n    { \"id\": 23, \"name\": \"Kogi\", \"code\": \"KG\", \"electrification_rate\": 42.5, \"total_communities_cached\": 10 }\n  ],\n  \"meta\": { \"current_page\": 1, \"per_page\": 37, \"total\": 37 }\n}",
        ],
    ];
@endphp

<x-public-layout
    title="Partner API Documentation â€” Rural Electrification Decision Support System"
    description="Read-only, anonymised REST API documentation for Rural Electrification Decision Support System development partners and mini-grid developers."
>
    <section class="mx-auto max-w-7xl px-4 py-12 sm:px-6 lg:px-8">
        <div class="mb-8 space-y-2">
            <x-badge variant="sky">Decision Support System Partner API v1 &middot; Read-Only &middot; Rate Limited 60/min</x-badge>
            <h1 class="font-display text-3xl font-bold text-ink dark:text-white">Partner API Documentation</h1>
            <p class="text-sm text-muted">Use your Sanctum Bearer token in curl or your data pipeline â€” no in-browser try-it client is included in v2.0.</p>
        </div>

        <div class="grid grid-cols-1 gap-8 lg:grid-cols-12">
            <!-- Sticky Left Sidebar -->
            <aside class="lg:col-span-3">
                <div class="sticky top-24 rounded-card border border-border bg-card p-4 text-xs space-y-4 dark:border-night-800 dark:bg-night-900">
                    <div>
                        <p class="mb-2 font-display font-semibold uppercase tracking-wider text-muted">Guides</p>
                        <ul class="space-y-1.5">
                            <li><a href="#auth" class="text-muted hover:text-power-700 dark:hover:text-power-100">Authentication &amp; Scopes</a></li>
                            <li><a href="#privacy-note" class="text-muted hover:text-power-700 dark:hover:text-power-100">Privacy &amp; Anonymisation</a></li>
                            <li><a href="#rate-limits" class="text-muted hover:text-power-700 dark:hover:text-power-100">Rate Limits</a></li>
                            <li><a href="#errors" class="text-muted hover:text-power-700 dark:hover:text-power-100">Error Codes</a></li>
                        </ul>
                    </div>
                    <div class="border-t border-border pt-3 dark:border-night-800">
                        <p class="mb-2 font-display font-semibold uppercase tracking-wider text-muted">Endpoints</p>
                        <ul class="space-y-1.5">
                            @foreach($endpoints as $ep)
                                <li><a href="#{{ $ep['id'] }}" class="text-muted hover:text-power-700 dark:hover:text-power-100">{{ $ep['name'] }}</a></li>
                            @endforeach
                        </ul>
                    </div>
                </div>
            </aside>

            <!-- Main Docs Column -->
            <div class="lg:col-span-9 space-y-6">
                <!-- Privacy Box -->
                <div id="privacy-note" class="scroll-mt-24 rounded-card border border-sun-500/40 bg-sun-50 p-5 text-sm text-ink dark:bg-night-800 dark:text-white">
                    <p class="font-display font-semibold text-sun-600">Privacy &amp; Anonymisation Guarantee</p>
                    <p class="mt-1 text-xs leading-relaxed text-muted dark:text-white/80">
                        Partner tokens see anonymised data only. No reporter name, phone number, or email address is ever returned. Coordinates are rounded to 2 decimal places for Partner tokens.
                    </p>
                </div>

                <!-- Auth Section -->
                <x-card id="auth" class="scroll-mt-24 space-y-3">
                    <h2 class="font-display text-lg font-semibold text-ink dark:text-white">Authentication &amp; Scopes</h2>
                    <p class="text-sm text-muted">
                        Super Admins and Tenant Admins can generate scoped Sanctum tokens from <a href="{{ route('api-tokens.index') }}" class="font-medium text-power-700 underline">/api-tokens</a>. Tokens are shown once on creation and hashed in storage.
                    </p>
                    <pre class="overflow-x-auto rounded-button bg-night-900 p-3 font-mono text-xs text-white">Authorization: Bearer &lt;your-personal-access-token&gt;</pre>
                    <ul class="grid grid-cols-1 gap-2 sm:grid-cols-2 text-xs text-muted pt-1">
                        <li><code class="font-mono text-power-700">read:communities</code> â€” Communities &amp; FRD status</li>
                        <li><code class="font-mono text-power-700">read:assessments</code> â€” Demand &amp; energy assessments</li>
                        <li><code class="font-mono text-power-700">read:recommendations</code> â€” Solution sizing &amp; CAPEX</li>
                        <li><code class="font-mono text-power-700">read:prioritisation</code> â€” Published priority rankings</li>
                        <li><code class="font-mono text-power-700">read:reports-anonymised</code> â€” State summaries</li>
                    </ul>
                </x-card>

                <!-- Rate Limits -->
                <x-card id="rate-limits" class="scroll-mt-24 space-y-2">
                    <h2 class="font-display text-lg font-semibold text-ink dark:text-white">Rate Limits</h2>
                    <p class="text-sm text-muted">All authenticated Partner API routes are limited to <strong>60 requests per minute per token</strong>. Exceeding the limit returns HTTP <code>429 Too Many Requests</code> with a <code>Retry-After</code> header.</p>
                </x-card>

                <!-- Errors Table -->
                <x-card id="errors" class="scroll-mt-24 overflow-hidden p-0">
                    <div class="border-b border-border px-5 py-3">
                        <h2 class="font-display text-lg font-semibold text-ink dark:text-white">HTTP Error Responses</h2>
                    </div>
                    <table class="min-w-full divide-y divide-border text-xs">
                        <thead class="bg-power-50 text-left font-semibold uppercase text-power-800 dark:bg-night-800 dark:text-power-100">
                            <tr>
                                <th class="px-4 py-2.5">Code</th>
                                <th class="px-4 py-2.5">Meaning</th>
                                <th class="px-4 py-2.5">Example JSON</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-border">
                            <tr><td class="px-4 py-2.5 font-mono font-bold">401</td><td class="px-4 py-2.5">Missing, invalid, or revoked token</td><td class="px-4 py-2.5 font-mono">{"message":"Unauthenticated."}</td></tr>
                            <tr><td class="px-4 py-2.5 font-mono font-bold">403</td><td class="px-4 py-2.5">Missing scope, cross-tenant access, or draft run</td><td class="px-4 py-2.5 font-mono">{"message":"Missing required scope: read:assessments"}</td></tr>
                            <tr><td class="px-4 py-2.5 font-mono font-bold">404</td><td class="px-4 py-2.5">Resource not found</td><td class="px-4 py-2.5 font-mono">{"message":"Not Found."}</td></tr>
                            <tr><td class="px-4 py-2.5 font-mono font-bold">422</td><td class="px-4 py-2.5">Validation failed on query parameters</td><td class="px-4 py-2.5 font-mono">{"message":"The given data was invalid."}</td></tr>
                            <tr><td class="px-4 py-2.5 font-mono font-bold">429</td><td class="px-4 py-2.5">Rate limit exceeded (60/min)</td><td class="px-4 py-2.5 font-mono">{"message":"Too Many Attempts."}</td></tr>
                            <tr><td class="px-4 py-2.5 font-mono font-bold">500</td><td class="px-4 py-2.5">Unexpected server error</td><td class="px-4 py-2.5 font-mono">{"message":"Server Error"}</td></tr>
                        </tbody>
                    </table>
                </x-card>

                <!-- Endpoint Cards -->
                @foreach($endpoints as $ep)
                    <x-card id="{{ $ep['id'] }}" class="scroll-mt-24 space-y-4">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <div class="flex items-center gap-2.5">
                                <span class="rounded bg-success px-2 py-0.5 font-mono text-xs font-bold text-white">{{ $ep['method'] }}</span>
                                <code class="font-mono text-sm font-semibold text-ink dark:text-white">{{ $ep['path'] }}</code>
                            </div>
                            <span class="rounded-button border border-border px-2.5 py-0.5 font-mono text-[11px] text-muted">Scope: {{ $ep['scope'] }}</span>
                        </div>
                        <p class="text-sm text-muted">{{ $ep['desc'] }}</p>

                        @if(! empty($ep['params']))
                            <div class="overflow-x-auto rounded-button border border-border">
                                <table class="min-w-full divide-y divide-border text-xs">
                                    <thead class="bg-surface text-left font-semibold text-muted dark:bg-night-800">
                                        <tr>
                                            <th class="px-3 py-2">Parameter</th>
                                            <th class="px-3 py-2">Type</th>
                                            <th class="px-3 py-2">Required</th>
                                            <th class="px-3 py-2">Description</th>
                                        </tr>
                                    </thead>
                                    <tbody class="divide-y divide-border">
                                        @foreach($ep['params'] as $param)
                                            <tr>
                                                <td class="px-3 py-2 font-mono">{{ $param[0] }}</td>
                                                <td class="px-3 py-2 text-muted">{{ $param[1] }}</td>
                                                <td class="px-3 py-2">{{ $param[2] }}</td>
                                                <td class="px-3 py-2 text-muted">{{ $param[3] }}</td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                        @endif

                        <div x-data="{ copied: false }" class="space-y-1.5">
                            <div class="flex items-center justify-between text-xs">
                                <span class="font-semibold uppercase tracking-wider text-muted">Example cURL</span>
                                <button type="button"
                                        @click="navigator.clipboard?.writeText(@js($ep['curl'])); copied = true; setTimeout(() => copied = false, 2000)"
                                        class="font-medium text-power-700 hover:underline dark:text-power-100">
                                    <span x-show="!copied">Copy</span>
                                    <span x-show="copied" style="display: none;">Copied</span>
                                </button>
                            </div>
                            <pre class="overflow-x-auto rounded-button bg-night-900 p-3 font-mono text-xs text-white">{{ $ep['curl'] }}</pre>
                        </div>

                        <div class="space-y-1.5">
                            <span class="text-xs font-semibold uppercase tracking-wider text-muted">Example Response (200 OK)</span>
                            <pre class="overflow-x-auto rounded-button bg-night-950 p-3 font-mono text-xs text-power-100">{{ $ep['response'] }}</pre>
                        </div>
                    </x-card>
                @endforeach
            </div>
        </div>
    </section>
</x-public-layout>
