<div class="space-y-6">
    <x-page-header
        :title="$data['lga']['name'] . ' LGA Dashboard'"
        :subtitle="$data['lga']['state_name'] . ' State · Ward breakdown, verification queue, and priority communities.'"
        :breadcrumbs="[['label' => 'Home', 'url' => route('home')], ['label' => $data['lga']['state_name']], ['label' => $data['lga']['name'] . ' LGA']]"
    >
        <x-slot:actions>
            <x-select wire:model.live="period" aria-label="Time Filter">
                <option value="all">All Time</option>
                <option value="month">This Month</option>
                <option value="quarter">This Quarter</option>
                <option value="year">This Year</option>
            </x-select>
        </x-slot:actions>
    </x-page-header>

    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-5">
        <x-stat label="Communities" :value="number_format($data['kpis']['communities'])" />
        <x-stat label="Assessed" :value="number_format($data['kpis']['assessed'])" />
        <x-stat label="Pending Reports" :value="number_format($data['kpis']['pending_reports'])" />
        <x-stat label="Verified Reports" :value="number_format($data['kpis']['verified_reports'])" />
        <x-stat label="Total Demand" :value="number_format($data['kpis']['total_demand_kw'], 1) . ' kW'" />
    </div>

    <div class="grid grid-cols-1 gap-6 lg:grid-cols-12">
        <x-card class="lg:col-span-7 overflow-hidden p-0">
            <div class="border-b border-border px-4 py-3">
                <h2 class="font-display text-base font-semibold text-ink dark:text-white">Ward Breakdown</h2>
            </div>
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-border text-sm">
                    <thead class="bg-power-50 text-left text-xs font-semibold uppercase tracking-wider text-power-800 dark:bg-night-800 dark:text-power-100">
                        <tr>
                            <th class="px-3 py-2.5">Ward</th>
                            <th class="px-3 py-2.5 text-right">Communities</th>
                            <th class="px-3 py-2.5 text-right">Assessed</th>
                            <th class="px-3 py-2.5 text-right">Pending</th>
                            <th class="px-3 py-2.5 text-right">Verified</th>
                            <th class="px-3 py-2.5 text-right">Avg FRD</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-border bg-card dark:bg-night-900">
                        @foreach($data['ward_breakdown'] as $ward)
                            <tr>
                                <td class="px-3 py-2.5 font-medium">{{ $ward['name'] }}</td>
                                <td class="px-3 py-2.5 text-right font-display">{{ number_format($ward['communities']) }}</td>
                                <td class="px-3 py-2.5 text-right font-display">{{ number_format($ward['assessed']) }}</td>
                                <td class="px-3 py-2.5 text-right font-display">{{ number_format($ward['pending']) }}</td>
                                <td class="px-3 py-2.5 text-right font-display">{{ number_format($ward['verified']) }}</td>
                                <td class="px-3 py-2.5 text-right font-display font-semibold">{{ number_format($ward['avg_frd'], 1) }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </x-card>

        <x-card class="lg:col-span-5 space-y-3">
            <div class="flex items-center justify-between">
                <h2 class="font-display text-base font-semibold text-ink dark:text-white">Pending Verification Queue</h2>
                @if($currentTenant)
                    <a href="{{ route('tenant.path.field.queue', ['tenantSlug' => $currentTenant->slug]) }}" class="text-xs font-medium text-power-700 hover:underline dark:text-power-100">Open Queue</a>
                @endif
            </div>
            <ul class="divide-y divide-border text-sm">
                @forelse($data['pending_queue'] as $q)
                    <li class="flex items-center justify-between py-2.5">
                        <div>
                            <p class="font-medium text-ink dark:text-white">{{ $q['community'] }}</p>
                            <p class="font-mono text-xs text-muted">{{ $q['tracking_code'] }} &middot; {{ $q['created_at'] }}</p>
                        </div>
                        @if($currentTenant)
                            <a href="{{ route('tenant.path.field.reports.show', ['tenantSlug' => $currentTenant->slug, 'report' => $q['id']]) }}"
                               class="rounded-button bg-power-800 px-2.5 py-1 text-xs font-medium text-white hover:bg-power-700">
                                Verify
                            </a>
                        @endif
                    </li>
                @empty
                    <li class="py-4 text-xs text-muted">No pending reports in this LGA.</li>
                @endforelse
            </ul>
        </x-card>
    </div>

    <div class="grid grid-cols-1 gap-6 lg:grid-cols-2">
        <x-card class="overflow-hidden p-0">
            <div class="border-b border-border px-4 py-3">
                <h2 class="font-display text-base font-semibold text-ink dark:text-white">Top 10 Priority Communities in LGA</h2>
            </div>
            <table class="min-w-full divide-y divide-border text-sm">
                <thead class="bg-power-50 text-left text-xs font-semibold uppercase text-power-800 dark:bg-night-800 dark:text-power-100">
                    <tr>
                        <th class="px-3 py-2">Rank</th>
                        <th class="px-3 py-2">Community</th>
                        <th class="px-3 py-2">FRD</th>
                        <th class="px-3 py-2 text-right">CAPEX</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-border">
                    @forelse($data['top_10'] as $t)
                        <tr>
                            <td class="px-3 py-2 font-display font-bold">#{{ $t['rank'] }}</td>
                            <td class="px-3 py-2 font-medium">{{ $t['community'] }}</td>
                            <td class="px-3 py-2 text-xs uppercase">{{ $t['frd_level'] }}</td>
                            <td class="px-3 py-2 text-right font-display">{{ \App\Support\Money::formatNaira($t['grand_total']) }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="4" class="px-4 py-6 text-center text-muted">No ranked communities yet.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </x-card>

        <x-card class="overflow-hidden p-0">
            <div class="border-b border-border px-4 py-3">
                <h2 class="font-display text-base font-semibold text-ink dark:text-white">Recent Public Reports</h2>
            </div>
            <table class="min-w-full divide-y divide-border text-sm">
                <thead class="bg-power-50 text-left text-xs font-semibold uppercase text-power-800 dark:bg-night-800 dark:text-power-100">
                    <tr>
                        <th class="px-3 py-2">Tracking Code</th>
                        <th class="px-3 py-2">Community</th>
                        <th class="px-3 py-2">Status</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-border">
                    @forelse($data['recent_reports'] as $r)
                        <tr>
                            <td class="px-3 py-2 font-mono text-xs">{{ $r['tracking_code'] }}</td>
                            <td class="px-3 py-2 font-medium">{{ $r['community'] }}</td>
                            <td class="px-3 py-2 uppercase text-xs font-semibold">{{ $r['status'] }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="3" class="px-4 py-6 text-center text-muted">No reports yet.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </x-card>
    </div>
</div>
