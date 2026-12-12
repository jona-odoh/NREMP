<div class="space-y-6">
    <x-page-header
        title="Federal National Dashboard"
        subtitle="National rural electrification demand, verification progress, and investment gap across 36 States + FCT."
        :breadcrumbs="[['label' => 'Home', 'url' => route('home')], ['label' => 'Federal Dashboard']]"
    >
        <x-slot:actions>
            <div class="flex items-center gap-2">
                <x-select wire:model.live="period" aria-label="Time Filter">
                    <option value="all">All Time</option>
                    <option value="month">This Month</option>
                    <option value="quarter">This Quarter</option>
                    <option value="year">This Year</option>
                </x-select>
                <a href="{{ route('compare') }}" class="rounded-button bg-power-800 px-3.5 py-2 text-sm font-medium text-white hover:bg-power-700 transition-colors">
                    Compare States
                </a>
            </div>
        </x-slot:actions>
    </x-page-header>

    <div wire:loading.delay class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-6">
        @for($i = 0; $i < 6; $i++)
            <div class="h-24 animate-pulse rounded-card border border-border bg-card"></div>
        @endfor
    </div>

    <div wire:loading.remove class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-6">
        <x-stat label="Total Communities" :value="number_format($data['kpis']['total_communities'])" />
        <x-stat label="Assessed" :value="number_format($data['kpis']['communities_assessed'])" />
        <x-stat label="Reports Received" :value="number_format($data['kpis']['reports_received'])" :hint="number_format($data['kpis']['reports_pending']) . ' pending'" />
        <x-stat label="Verified Reports" :value="number_format($data['kpis']['reports_verified'])" />
        <x-stat label="Total Demand" :value="number_format($data['kpis']['total_demand_kw'], 1) . ' kW'" />
        <x-stat label="CAPEX Needed" :value="\App\Support\Money::formatNaira($data['kpis']['total_capex'])" />
    </div>

    <!-- Row 2: State Ranking + Funding Gap Chart -->
    <div class="grid grid-cols-1 gap-6 lg:grid-cols-12">
        <x-card class="lg:col-span-7 overflow-hidden p-0">
            <div class="flex items-center justify-between border-b border-border px-4 py-3">
                <h2 class="font-display text-base font-semibold text-ink dark:text-white">State Priority Ranking</h2>
                <button type="button" wire:click="$toggle('showAllStates')" class="text-xs font-medium text-power-700 hover:underline dark:text-power-100">
                    {{ $showAllStates ? 'Show Top 10' : 'View All 37 States' }}
                </button>
            </div>
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-border text-sm">
                    <thead class="bg-power-50 text-left text-xs font-semibold uppercase tracking-wider text-power-800 dark:bg-night-800 dark:text-power-100">
                        <tr>
                            <th class="px-3 py-2.5">Rank</th>
                            <th class="px-3 py-2.5">State</th>
                            <th class="px-3 py-2.5 text-right">Communities</th>
                            <th class="px-3 py-2.5 text-right">Assessed %</th>
                            <th class="px-3 py-2.5 text-right">Avg FRD</th>
                            <th class="px-3 py-2.5 text-right">Demand</th>
                            <th class="px-3 py-2.5 text-right">Funding Gap</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-border bg-card dark:bg-night-900">
                        @foreach($visibleStates as $idx => $st)
                            <tr class="hover:bg-surface/60 dark:hover:bg-night-800/60">
                                <td class="px-3 py-2.5 font-display font-bold">#{{ $idx + 1 }}</td>
                                <td class="px-3 py-2.5 font-medium">
                                    <a href="{{ route('dashboard.state', ['stateId' => $st['state_id']]) }}" class="text-power-700 hover:underline dark:text-power-100">
                                        {{ $st['name'] }}
                                    </a>
                                </td>
                                <td class="px-3 py-2.5 text-right font-display">{{ number_format($st['communities']) }}</td>
                                <td class="px-3 py-2.5 text-right font-display">{{ number_format($st['assessed_pct'], 1) }}%</td>
                                <td class="px-3 py-2.5 text-right font-display font-semibold">{{ number_format($st['avg_frd'], 1) }}</td>
                                <td class="px-3 py-2.5 text-right font-display">{{ number_format($st['total_demand_kw'], 1) }} kW</td>
                                <td class="px-3 py-2.5 text-right font-display">{{ \App\Support\Money::formatNaira($st['funding_gap']) }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </x-card>

        <x-card class="lg:col-span-5 space-y-3">
            <h2 class="font-display text-base font-semibold text-ink dark:text-white">Funding Gap by State (Top 10)</h2>
            @php
                $topCapexStates = array_slice($data['state_ranking'], 0, 10);
                $capexChart = [
                    'type' => 'bar',
                    'data' => [
                        'labels' => array_column($topCapexStates, 'code'),
                        'datasets' => [[
                            'label' => 'CAPEX (NGN)',
                            'data' => array_column($topCapexStates, 'total_capex'),
                            'backgroundColor' => 'rgba(14, 74, 58, 0.85)',
                        ]],
                    ],
                    'options' => ['indexAxis' => 'y', 'responsive' => true, 'plugins' => ['legend' => ['display' => false]]],
                ];
            @endphp
            <div x-data="rempChart(@js($capexChart))" data-chart='@json($capexChart)' class="h-72">
                <canvas x-ref="canvas"></canvas>
            </div>
        </x-card>
    </div>

    <!-- Row 3: Monthly Trends + Recent Activity -->
    <div class="grid grid-cols-1 gap-6 lg:grid-cols-12">
        <x-card class="lg:col-span-8 space-y-3">
            <h2 class="font-display text-base font-semibold text-ink dark:text-white">12-Month Activity Trend</h2>
            @php
                $trendChart = [
                    'type' => 'line',
                    'data' => [
                        'labels' => $data['trends']['labels'],
                        'datasets' => [
                            ['label' => 'Reports', 'data' => $data['trends']['reports'], 'borderColor' => 'rgb(245, 166, 35)', 'tension' => 0.3],
                            ['label' => 'Verified', 'data' => $data['trends']['verified'], 'borderColor' => 'rgb(45, 156, 219)', 'tension' => 0.3],
                            ['label' => 'Assessed', 'data' => $data['trends']['assessed'], 'borderColor' => 'rgb(14, 74, 58)', 'tension' => 0.3],
                        ],
                    ],
                    'options' => ['responsive' => true],
                ];
            @endphp
            <div x-data="rempChart(@js($trendChart))" data-chart='@json($trendChart)' class="h-64">
                <canvas x-ref="canvas"></canvas>
            </div>
        </x-card>

        <x-card class="lg:col-span-4 space-y-3">
            <h2 class="font-display text-base font-semibold text-ink dark:text-white">Recent Activity</h2>
            <ul class="divide-y divide-border text-xs">
                @forelse($data['recent_activity'] as $act)
                    <li class="py-2.5">
                        <p class="font-medium text-ink dark:text-white">{{ $act['description'] }}</p>
                        <p class="text-muted">{{ $act['causer'] }} &middot; {{ $act['time_ago'] }}</p>
                    </li>
                @empty
                    <li class="py-4 text-muted">No recent activity logged.</li>
                @endforelse
            </ul>
        </x-card>
    </div>

    <!-- Row 4: Top 100 National Priority Communities -->
    <x-card class="overflow-hidden p-0">
        <div class="flex items-center justify-between border-b border-border px-4 py-3">
            <h2 class="font-display text-base font-semibold text-ink dark:text-white">Top Priority Communities Nationally</h2>
            <a href="{{ route('prioritisation.index') }}" class="text-xs font-medium text-power-700 hover:underline dark:text-power-100">View All Runs</a>
        </div>
        @if(empty($data['top_100']))
            <div class="p-6">
                <x-empty-state title="No national prioritisation entries yet" description="Run a national prioritisation to populate top priority communities." />
            </div>
        @else
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-border text-sm">
                    <thead class="bg-power-50 text-left text-xs font-semibold uppercase tracking-wider text-power-800 dark:bg-night-800 dark:text-power-100">
                        <tr>
                            <th class="px-3 py-2.5">Rank</th>
                            <th class="px-3 py-2.5">Community</th>
                            <th class="px-3 py-2.5">State</th>
                            <th class="px-3 py-2.5">LGA</th>
                            <th class="px-3 py-2.5">FRD</th>
                            <th class="px-3 py-2.5 text-right">Demand</th>
                            <th class="px-3 py-2.5">Solution</th>
                            <th class="px-3 py-2.5 text-right">CAPEX</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-border bg-card dark:bg-night-900">
                        @foreach($data['top_100'] as $item)
                            <tr>
                                <td class="px-3 py-2.5 font-display font-bold">#{{ $item['rank'] }}</td>
                                <td class="px-3 py-2.5 font-medium text-ink dark:text-white">{{ $item['community'] }}</td>
                                <td class="px-3 py-2.5 text-muted">{{ $item['state'] }}</td>
                                <td class="px-3 py-2.5 text-muted">{{ $item['lga'] }}</td>
                                <td class="px-3 py-2.5 text-xs uppercase font-semibold">{{ $item['frd_level'] }} ({{ number_format($item['frd_score'], 1) }})</td>
                                <td class="px-3 py-2.5 text-right font-display">{{ number_format($item['demand_kw'], 1) }} kW</td>
                                <td class="px-3 py-2.5 text-xs">{{ ucwords(str_replace('_', ' ', $item['solution_type'])) }}</td>
                                <td class="px-3 py-2.5 text-right font-display">{{ \App\Support\Money::formatNaira($item['grand_total']) }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </x-card>
</div>
