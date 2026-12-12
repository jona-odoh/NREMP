<div class="space-y-6">
    <x-page-header
        title="State Comparison"
        subtitle="Compare 2 to 4 States side by side across need (FRD), demand, CAPEX, and cost-effectiveness."
        :breadcrumbs="[['label' => 'Home', 'url' => route('home')], ['label' => 'State Comparison']]"
    >
        <x-slot:actions>
            <x-button type="button" wire:click="exportExcel" variant="primary">Export Comparison (Excel)</x-button>
        </x-slot:actions>
    </x-page-header>

    <x-card class="space-y-3">
        <p class="text-xs font-semibold uppercase tracking-wider text-muted">Select 2–4 States to Compare</p>
        <div class="flex flex-wrap gap-2">
            @foreach($allStates as $st)
                @php $active = in_array($st->id, $selectedStateIds, true); @endphp
                <button type="button"
                        wire:click="toggleState({{ $st->id }})"
                        class="rounded-button px-3 py-1.5 text-xs font-medium transition-colors {{ $active ? 'bg-power-800 text-white' : 'border border-border bg-surface text-ink hover:bg-power-50 dark:bg-night-800 dark:text-white' }}">
                    {{ $st->name }} ({{ $st->code }})
                </button>
            @endforeach
        </div>
    </x-card>

    <div class="rounded-card border border-sun-500/40 bg-sun-50 px-5 py-4 text-sm text-ink dark:bg-night-800 dark:text-white">
        <span class="font-display font-semibold text-sun-600">Planning Insight:</span>
        <span class="ml-1">{{ $insight }}</span>
    </div>

    <x-card class="overflow-hidden p-0">
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-border text-sm">
                <thead class="bg-power-50 text-left text-xs font-semibold uppercase tracking-wider text-power-800 dark:bg-night-800 dark:text-power-100">
                    <tr>
                        <th class="px-3 py-3">State</th>
                        <th class="px-3 py-3 text-right">Communities</th>
                        <th class="px-3 py-3 text-right">Assessed %</th>
                        <th class="px-3 py-3 text-right">Avg FRD</th>
                        <th class="px-3 py-3 text-right">Demand (kW)</th>
                        <th class="px-3 py-3 text-right">Total CAPEX</th>
                        <th class="px-3 py-3 text-right">Avg Cost/HH</th>
                        <th class="px-3 py-3 text-right">Verified %</th>
                        <th class="px-3 py-3 text-right">Pending</th>
                        <th class="px-3 py-3">Top Solution</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-border bg-card dark:bg-night-900">
                    @foreach($rows as $row)
                        <tr>
                            <td class="px-3 py-3 font-medium text-ink dark:text-white">{{ $row['state_name'] }}</td>
                            <td class="px-3 py-3 text-right font-display">{{ number_format($row['communities']) }}</td>
                            <td class="px-3 py-3 text-right font-display">{{ number_format($row['assessed_pct'], 1) }}%</td>
                            <td class="px-3 py-3 text-right font-display font-bold text-power-800 dark:text-power-100">{{ number_format($row['avg_frd'], 1) }}</td>
                            <td class="px-3 py-3 text-right font-display">{{ number_format($row['total_demand_kw'], 1) }}</td>
                            <td class="px-3 py-3 text-right font-display">{{ \App\Support\Money::formatNaira($row['total_capex']) }}</td>
                            <td class="px-3 py-3 text-right font-display">{{ \App\Support\Money::formatNaira($row['avg_cost_per_hh']) }}</td>
                            <td class="px-3 py-3 text-right font-display">{{ number_format($row['verified_pct'], 1) }}%</td>
                            <td class="px-3 py-3 text-right font-display">{{ number_format($row['pending_reports']) }}</td>
                            <td class="px-3 py-3 text-xs">{{ $row['top_solution'] }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </x-card>

    <div class="grid grid-cols-1 gap-6 lg:grid-cols-3">
        @php
            $labels = array_column($rows, 'state_name');
            $frdBar = [
                'type' => 'bar',
                'data' => ['labels' => $labels, 'datasets' => [['label' => 'Avg FRD', 'data' => array_column($rows, 'avg_frd'), 'backgroundColor' => 'rgb(230,57,70)']]],
                'options' => ['responsive' => true],
            ];
            $capexBar = [
                'type' => 'bar',
                'data' => ['labels' => $labels, 'datasets' => [['label' => 'Total CAPEX (NGN)', 'data' => array_column($rows, 'total_capex'), 'backgroundColor' => 'rgb(14,74,58)']]],
                'options' => ['responsive' => true],
            ];
            $costHhBar = [
                'type' => 'bar',
                'data' => ['labels' => $labels, 'datasets' => [['label' => 'Avg Cost/HH (NGN)', 'data' => array_column($rows, 'avg_cost_per_hh'), 'backgroundColor' => 'rgb(245,166,35)']]],
                'options' => ['responsive' => true],
            ];
        @endphp
        <x-card>
            <h3 class="mb-2 font-display text-sm font-semibold">Average FRD Score</h3>
            <div x-data="rempChart(@js($frdBar))" data-chart='@json($frdBar)' class="h-52"><canvas x-ref="canvas"></canvas></div>
        </x-card>
        <x-card>
            <h3 class="mb-2 font-display text-sm font-semibold">Total CAPEX Required</h3>
            <div x-data="rempChart(@js($capexBar))" data-chart='@json($capexBar)' class="h-52"><canvas x-ref="canvas"></canvas></div>
        </x-card>
        <x-card>
            <h3 class="mb-2 font-display text-sm font-semibold">Average Cost per Household</h3>
            <div x-data="rempChart(@js($costHhBar))" data-chart='@json($costHhBar)' class="h-52"><canvas x-ref="canvas"></canvas></div>
        </x-card>
    </div>
</div>
