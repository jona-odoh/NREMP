<x-public-layout title="REMP v2.0 Partner API Documentation">
    <section class="mx-auto max-w-5xl px-4 py-14 space-y-6">
        <div class="space-y-2">
            <x-badge variant="sky">Read-Only &middot; Anonymised &middot; Rate Limited (60 req/min)</x-badge>
            <h1 class="font-display text-3xl font-bold text-ink dark:text-white">REMP v2.0 Partner API Documentation</h1>
            <p class="text-sm text-muted">Authenticate using a Sanctum Bearer token generated in <code>/api-tokens</code>. Partner tokens exclude all personal data and round coordinates to 2 decimal places.</p>
        </div>

        <x-card class="space-y-3">
            <h2 class="font-display text-lg font-semibold">Authentication &amp; Response Envelope</h2>
            <pre class="overflow-x-auto rounded-button bg-night-900 p-4 font-mono text-xs text-white">curl -H "Authorization: Bearer YOUR_TOKEN" \
     -H "Accept: application/json" \
     "{{ url('/api/v1/communities?per_page=20') }}"</pre>
            <pre class="overflow-x-auto rounded-button bg-night-900 p-4 font-mono text-xs text-white">{
  "data": [ { "id": 1, "name": "Obehira", "state": "Kogi", "frd_score": 82.0, "frd_level": "critical" } ],
  "meta": { "current_page": 1, "per_page": 20, "total": 10 }
}</pre>
        </x-card>

        <x-card class="overflow-hidden p-0">
            <table class="min-w-full divide-y divide-border text-sm">
                <thead class="bg-power-50 text-left text-xs font-semibold uppercase text-power-800 dark:bg-night-800 dark:text-power-100">
                    <tr>
                        <th class="px-4 py-3">Endpoint</th>
                        <th class="px-4 py-3">Required Scope</th>
                        <th class="px-4 py-3">Description</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-border">
                    <tr><td class="px-4 py-3 font-mono text-xs">GET /api/v1/health</td><td class="px-4 py-3 text-xs">None</td><td class="px-4 py-3 text-xs">Service health &amp; version check</td></tr>
                    <tr><td class="px-4 py-3 font-mono text-xs">GET /api/v1/communities</td><td class="px-4 py-3 font-mono text-xs">read:communities</td><td class="px-4 py-3 text-xs">Paginated communities (max 50/page) with FRD</td></tr>
                    <tr><td class="px-4 py-3 font-mono text-xs">GET /api/v1/communities/{id}</td><td class="px-4 py-3 font-mono text-xs">read:communities</td><td class="px-4 py-3 text-xs">Single community + latest assessment, recommendation &amp; cost</td></tr>
                    <tr><td class="px-4 py-3 font-mono text-xs">GET /api/v1/assessments</td><td class="px-4 py-3 font-mono text-xs">read:assessments</td><td class="px-4 py-3 text-xs">Calculated/approved community demand &amp; FRD assessments</td></tr>
                    <tr><td class="px-4 py-3 font-mono text-xs">GET /api/v1/recommendations</td><td class="px-4 py-3 font-mono text-xs">read:recommendations</td><td class="px-4 py-3 text-xs">Technical solution sizing &amp; CAPEX estimates</td></tr>
                    <tr><td class="px-4 py-3 font-mono text-xs">GET /api/v1/prioritisation</td><td class="px-4 py-3 font-mono text-xs">read:prioritisation</td><td class="px-4 py-3 text-xs">Ranked entries from published runs only (drafts return 403)</td></tr>
                    <tr><td class="px-4 py-3 font-mono text-xs">GET /api/v1/states</td><td class="px-4 py-3 font-mono text-xs">read:reports-anonymised</td><td class="px-4 py-3 text-xs">All 37 Nigerian States + electrification rates</td></tr>
                </tbody>
            </table>
        </x-card>
    </section>
</x-public-layout>
