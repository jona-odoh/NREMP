<div class="space-y-6">
    <x-page-header
        :title="$plan->name"
        :subtitle="'Plan Year ' . $plan->plan_year . ' · Status: ' . $plan->status->label()"
    >
        <x-slot:actions>
            <div class="flex flex-wrap items-center gap-2">
                @if($plan->status === \App\Enums\PlanStatus::Draft && $canApprove)
                    <x-button type="button" wire:click="approve" variant="primary">Approve Plan</x-button>
                @endif
                @if($plan->status === \App\Enums\PlanStatus::Approved && $canApprove)
                    <x-button type="button" wire:click="publish" variant="primary">Publish Plan</x-button>
                @endif
                <x-button type="button" wire:click="exportPlan('xlsx')" variant="secondary">Export Excel</x-button>
                <x-button type="button" wire:click="exportPlan('pdf')" variant="secondary">Export PDF</x-button>
            </div>
        </x-slot:actions>
    </x-page-header>

    @if(session('status'))
        <div class="flex items-center justify-between rounded-card border border-power-500/30 bg-power-50 px-4 py-3 text-sm text-power-800 dark:bg-night-800 dark:text-power-100">
            <span>{{ session('status') }}</span>
            @if(session('export_download_url'))
                <a href="{{ session('export_download_url') }}" class="font-semibold underline">Download File</a>
            @endif
        </div>
    @endif

    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">
        <x-stat label="Communities Selected" :value="number_format($plan->total_selected)" />
        <x-stat label="Total CAPEX" :value="\App\Support\Money::formatNaira((float) $plan->total_capex)" />
        <x-stat label="Households / Beneficiaries" :value="number_format($plan->total_households) . ' / ' . number_format($plan->total_beneficiaries)" />
        <x-stat label="Total Demand" :value="number_format((float) $plan->total_demand_kw, 1) . ' kW'" />
    </div>

    @if($plan->budget_cap)
        @php
            $pct = min(100, round(((float) $plan->total_capex / max(1, (float) $plan->budget_cap)) * 100, 1));
        @endphp
        <x-card class="space-y-2">
            <div class="flex justify-between text-sm font-medium">
                <span>Budget Utilisation ({{ \App\Support\Money::formatNaira((float) $plan->total_capex) }} of {{ \App\Support\Money::formatNaira((float) $plan->budget_cap) }})</span>
                <span class="font-display font-bold text-power-800 dark:text-power-100">{{ $pct }}%</span>
            </div>
            <div class="h-3 w-full overflow-hidden rounded-full bg-surface dark:bg-night-800">
                <div class="h-full bg-power-700" style="width: {{ $pct }}%"></div>
            </div>
        </x-card>
    @endif

    <div class="grid grid-cols-1 gap-4 md:grid-cols-3">
        @foreach([1, 2, 3] as $phase)
            <x-card>
                <p class="text-xs font-semibold uppercase tracking-wider text-muted">Phase {{ $phase }}</p>
                <p class="mt-1 font-display text-2xl font-bold text-ink dark:text-white">
                    {{ number_format($summary['by_phase'][$phase]['count']) }} Communities
                </p>
                <p class="mt-1 font-display text-sm font-semibold text-power-700 dark:text-power-100">
                    {{ \App\Support\Money::formatNaira($summary['by_phase'][$phase]['capex']) }}
                </p>
            </x-card>
        @endforeach
    </div>

    <div class="grid grid-cols-1 gap-6 lg:grid-cols-2">
        <x-card>
            <h3 class="mb-3 font-display text-base font-semibold text-ink dark:text-white">Breakdown by Solution</h3>
            <table class="min-w-full divide-y divide-border text-sm">
                <thead>
                    <tr class="text-left text-xs uppercase text-muted">
                        <th class="py-2">Solution</th>
                        <th class="py-2 text-right">Count</th>
                        <th class="py-2 text-right">CAPEX</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-border">
                    @foreach($summary['by_solution'] as $sol => $data)
                        <tr>
                            <td class="py-2 font-medium">{{ $sol }}</td>
                            <td class="py-2 text-right font-display">{{ number_format($data['count']) }}</td>
                            <td class="py-2 text-right font-display">{{ \App\Support\Money::formatNaira($data['capex']) }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </x-card>

        <x-card>
            <h3 class="mb-3 font-display text-base font-semibold text-ink dark:text-white">Breakdown by LGA</h3>
            <table class="min-w-full divide-y divide-border text-sm">
                <thead>
                    <tr class="text-left text-xs uppercase text-muted">
                        <th class="py-2">LGA</th>
                        <th class="py-2 text-right">Count</th>
                        <th class="py-2 text-right">CAPEX</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-border">
                    @foreach($summary['by_lga'] as $lga => $data)
                        <tr>
                            <td class="py-2 font-medium">{{ $lga }}</td>
                            <td class="py-2 text-right font-display">{{ number_format($data['count']) }}</td>
                            <td class="py-2 text-right font-display">{{ \App\Support\Money::formatNaira($data['capex']) }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </x-card>
    </div>

    <x-card class="overflow-hidden p-0">
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-border text-sm">
                <thead class="bg-power-50 text-left text-xs font-semibold uppercase tracking-wider text-power-800 dark:bg-night-800 dark:text-power-100">
                    <tr>
                        <th class="px-3 py-3">Rank</th>
                        <th class="px-3 py-3">Community</th>
                        <th class="px-3 py-3">LGA</th>
                        <th class="px-3 py-3">Solution</th>
                        <th class="px-3 py-3 text-right">CAPEX</th>
                        <th class="px-3 py-3">Phase</th>
                        <th class="px-3 py-3">Funding Source</th>
                        <th class="px-3 py-3">Status</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-border bg-card dark:bg-night-900">
                    @foreach($items as $item)
                        <tr>
                            <td class="px-3 py-3 font-display font-bold">#{{ $item->rank }}</td>
                            <td class="px-3 py-3 font-medium text-ink dark:text-white">{{ $item->community->name ?? 'Unknown' }}</td>
                            <td class="px-3 py-3 text-muted">{{ $item->community->lga->name ?? 'N/A' }}</td>
                            <td class="px-3 py-3 text-xs">{{ $item->recommendation->solution_type->label() }}</td>
                            <td class="px-3 py-3 text-right font-display">{{ \App\Support\Money::formatNaira((float) $item->costEstimate->grand_total) }}</td>
                            <td class="px-3 py-3">
                                @if($canEdit)
                                    <select wire:change="updateItemField({{ $item->id }}, 'phase', $event.target.value)"
                                            class="rounded-button border border-border bg-surface px-2 py-1 text-xs dark:bg-night-800">
                                        @foreach([1, 2, 3] as $p)
                                            <option value="{{ $p }}" @selected($item->phase === $p)>Phase {{ $p }}</option>
                                        @endforeach
                                    </select>
                                @else
                                    Phase {{ $item->phase }}
                                @endif
                            </td>
                            <td class="px-3 py-3">
                                @if($canEdit)
                                    <select wire:change="updateItemField({{ $item->id }}, 'funding_source', $event.target.value)"
                                            class="rounded-button border border-border bg-surface px-2 py-1 text-xs dark:bg-night-800">
                                        @foreach($fundingSources as $src)
                                            <option value="{{ $src->value }}" @selected($item->funding_source === $src)>{{ $src->label() }}</option>
                                        @endforeach
                                    </select>
                                @else
                                    {{ $item->funding_source->label() }}
                                @endif
                            </td>
                            <td class="px-3 py-3">
                                @if($canEdit)
                                    <select wire:change="updateItemField({{ $item->id }}, 'status', $event.target.value)"
                                            class="rounded-button border border-border bg-surface px-2 py-1 text-xs dark:bg-night-800">
                                        @foreach($itemStatuses as $st)
                                            <option value="{{ $st->value }}" @selected($item->status === $st)>{{ $st->label() }}</option>
                                        @endforeach
                                    </select>
                                @else
                                    {{ $item->status->label() }}
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </x-card>
</div>
