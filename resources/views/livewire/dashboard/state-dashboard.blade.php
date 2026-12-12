<div class="space-y-6">
    <x-page-header
        :title="$data['state']['name'] . ' State Dashboard'"
        :subtitle="$readOnly ? 'Read-only stakeholder overview of electrification needs and investment progress.' : 'LGA-level rural electrification assessment, verification, and investment summary.'"
        :breadcrumbs="[['label' => 'Home', 'url' => route('home')], ['label' => $data['state']['name']], ['label' => 'State Dashboard']]"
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

    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-6">
        <x-stat label="Communities" :value="number_format($data['kpis']['communities'])" />
        <x-stat label="Assessed" :value="number_format($data['kpis']['assessed'])" />
        <x-stat label="Pending Reports" :value="number_format($data['kpis']['pending_reports'])" />
        <x-stat label="Verified Reports" :value="number_format($data['kpis']['verified_reports'])" />
        <x-stat label="Total Demand" :value="number_format($data['kpis']['total_demand_kw'], 1) . ' kW'" />
        <x-stat label="Total CAPEX" :value="\App\Support\Money::formatNaira($data['kpis']['total_capex'])" />
    </div>

    @if($data['kpis']['assessed'] === 0)
        <x-empty-state
            title="No assessments yet"
            description="Start with Public Reporting -> Field Visit -> Assessment to populate state demand and CAPEX analytics."
        />
    @endif

    <!-- Row 2: LGA Breakdown + FRD Distribution Donut -->
    <div class="grid grid-cols-1 gap-6 lg:grid-cols-12">
        <x-card class="lg:col-span-8 overflow-hidden p-0">
            <div class="border-b border-border px-4 py-3">
                <h2 class="font-display text-base font-semibold text-ink dark:text-white">LGA Breakdown</h2>
            </div>
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-border text-sm">
                    <thead class="bg-power-50 text-left text-xs font-semibold uppercase tracking-wider text-power-800 dark:bg-night-800 dark:text-power-100">
                        <tr>
                            <th class="px-3 py-2.5">LGA</th>
                            <th class="px-3 py-2.5 text-right">Communities</th>
                            <th class="px-3 py-2.5 text-right">Assessed</th>
                            <th class="px-3 py-2.5 text-right">Pending</th>
                            <th class="px-3 py-2.5 text-right">Verified</th>
                            <th class="px-3 py-2.5 text-right">Avg FRD</th>
                            <th class="px-3 py-2.5 text-right">CAPEX</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-border bg-card dark:bg-night-900">
                        @foreach($data['lga_breakdown'] as $lga)
                            <tr>
                                <td class="px-3 py-2.5 font-medium">
                                    <a href="{{ $currentTenant ? route('tenant.path.dashboard.lga', ['tenantSlug' => $currentTenant->slug, 'lgaId' => $lga['lga_id']]) : route('dashboard.lga', ['lgaId' => $lga['lga_id']]) }}"
                                       class="text-power-700 hover:underline dark:text-power-100">
                                        {{ $lga['name'] }}
                                    </a>
                                </td>
                                <td class="px-3 py-2.5 text-right font-display">{{ number_format($lga['communities']) }}</td>
                                <td class="px-3 py-2.5 text-right font-display">{{ number_format($lga['assessed']) }}</td>
                                <td class="px-3 py-2.5 text-right font-display">{{ number_format($lga['pending']) }}</td>
                                <td class="px-3 py-2.5 text-right font-display">{{ number_format($lga['verified']) }}</td>
                                <td class="px-3 py-2.5 text-right font-display font-semibold">{{ number_format($lga['avg_frd'], 1) }}</td>
                                <td class="px-3 py-2.5 text-right font-display">{{ \App\Support\Money::formatNaira($lga['capex']) }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </x-card>

        <x-card class="lg:col-span-4 space-y-3">
            <h2 class="font-display text-base font-semibold text-ink dark:text-white">FRD Need Distribution</h2>
            @php
                $frdChart = [
                    'type' => 'doughnut',
                    'data' => [
                        'labels' => ['Critical', 'High', 'Moderate', 'Low', 'Unassessed'],
                        'datasets' => [[
                            'data' => [
                                $data['frd_distribution']['critical'],
                                $data['frd_distribution']['high'],
                                $data['frd_distribution']['moderate'],
                                $data['frd_distribution']['low'],
                                $data['frd_distribution']['unassessed'],
                            ],
                            'backgroundColor' => ['rgb(230,57,70)', 'rgb(245,166,35)', 'rgb(255,201,60)', 'rgb(46,204,113)', 'rgb(148,163,184)'],
                        ]],
                    ],
                    'options' => ['responsive' => true],
                ];
            @endphp
            <div x-data="rempChart(@js($frdChart))" data-chart='@json($frdChart)' class="h-64">
                <canvas x-ref="canvas"></canvas>
            </div>
        </x-card>
    </div>

    <!-- Row 3: Top 20 in State + By Solution Chart -->
    <div class="grid grid-cols-1 gap-6 lg:grid-cols-12">
        <x-card class="lg:col-span-7 overflow-hidden p-0">
            <div class="border-b border-border px-4 py-3">
                <h2 class="font-display text-base font-semibold text-ink dark:text-white">Top 20 Priority Communities in {{ $data['state']['name'] }}</h2>
            </div>
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-border text-sm">
                    <thead class="bg-power-50 text-left text-xs font-semibold uppercase tracking-wider text-power-800 dark:bg-night-800 dark:text-power-100">
                        <tr>
                            <th class="px-3 py-2.5">Rank</th>
                            <th class="px-3 py-2.5">Community</th>
                            <th class="px-3 py-2.5">LGA</th>
                            <th class="px-3 py-2.5">FRD</th>
                            <th class="px-3 py-2.5 text-right">Demand</th>
                            <th class="px-3 py-2.5 text-right">CAPEX</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-border bg-card dark:bg-night-900">
                        @forelse($data['top_20'] as $item)
                            <tr>
                                <td class="px-3 py-2.5 font-display font-bold">#{{ $item['rank'] }}</td>
                                <td class="px-3 py-2.5 font-medium">{{ $item['community'] }}</td>
                                <td class="px-3 py-2.5 text-muted">{{ $item['lga'] }}</td>
                                <td class="px-3 py-2.5 text-xs uppercase font-semibold">{{ $item['frd_level'] }}</td>
                                <td class="px-3 py-2.5 text-right font-display">{{ number_format($item['demand_kw'], 1) }} kW</td>
                                <td class="px-3 py-2.5 text-right font-display">{{ \App\Support\Money::formatNaira($item['grand_total']) }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="6" class="px-4 py-6 text-center text-muted">No prioritised communities yet.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </x-card>

        <x-card class="lg:col-span-5 space-y-3">
            <h2 class="font-display text-base font-semibold text-ink dark:text-white">CAPEX by Recommended Solution</h2>
            @php
                $solChart = [
                    'type' => 'bar',
                    'data' => [
                        'labels' => array_column($data['by_solution'], 'label'),
                        'datasets' => [[
                            'label' => 'CAPEX (NGN)',
                            'data' => array_column($data['by_solution'], 'capex'),
                            'backgroundColor' => 'rgba(23, 122, 95, 0.85)',
                        ]],
                    ],
                    'options' => ['responsive' => true, 'plugins' => ['legend' => ['display' => false]]],
                ];
            @endphp
            <div x-data="rempChart(@js($solChart))" data-chart='@json($solChart)' class="h-64">
                <canvas x-ref="canvas"></canvas>
            </div>
        </x-card>
    </div>
</div>
