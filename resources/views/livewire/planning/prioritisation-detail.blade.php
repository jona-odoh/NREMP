<div class="space-y-6">
    <x-page-header
        :title="$run->name"
        :subtitle="$run->scope->label() . ' Prioritisation Run · Status: ' . $run->status->label()"
    >
        <x-slot:actions>
            <div class="flex flex-wrap items-center gap-2">
                @if($run->status === \App\Enums\PrioritisationStatus::Draft && $canPublish)
                    <x-button type="button" wire:click="publish" variant="primary">Publish Run</x-button>
                @endif
                <a href="{{ $currentTenant ? route('tenant.path.plans.create', ['tenantSlug' => $currentTenant->slug, 'run_id' => $run->id]) : route('plans.create', ['run_id' => $run->id]) }}"
                   class="inline-flex items-center rounded-button bg-sun-500 px-3.5 py-2 text-sm font-semibold text-night-900 hover:bg-sun-400 transition-colors">
                    Create Investment Plan
                </a>
                <x-button type="button" wire:click="exportReport('xlsx')" variant="secondary">Export Excel</x-button>
                <x-button type="button" wire:click="exportReport('pdf')" variant="secondary">Export PDF</x-button>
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
        <x-stat label="Communities Ranked" :value="number_format($run->total_communities_ranked)" />
        <x-stat label="Total Estimated CAPEX" :value="\App\Support\Money::formatNaira((float) $run->total_capex)" />
        <x-stat label="Equity Modifier" :value="$run->equity_modifier_enabled ? 'ON (+' . number_format((float) $run->equity_boost_value, 1) . ')' : 'OFF'" />
        <x-stat label="Status" :value="$run->status->label()" />
    </div>

    <x-card>
        <div class="grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-5">
            <x-input type="text" wire:model.live.debounce.300ms="search" placeholder="Search community..." />
            <x-select wire:model.live="lgaFilter">
                <option value="">All LGAs</option>
                @foreach($lgas as $lga)
                    <option value="{{ $lga->id }}">{{ $lga->name }}</option>
                @endforeach
            </x-select>
            <x-select wire:model.live="solutionFilter">
                <option value="">All Solutions</option>
                @foreach(\App\Enums\SolutionType::cases() as $sol)
                    <option value="{{ $sol->value }}">{{ $sol->label() }}</option>
                @endforeach
            </x-select>
            <x-select wire:model.live="frdFilter">
                <option value="">All FRD Levels</option>
                <option value="critical">Critical</option>
                <option value="high">High</option>
                <option value="moderate">Moderate</option>
                <option value="low">Low</option>
            </x-select>
            <x-select wire:model.live="sortBy">
                <option value="rank">Sort: Rank</option>
                <option value="total_score">Sort: Total Score</option>
                <option value="cost_per_household">Sort: Cost / HH</option>
                <option value="demand_kw">Sort: Demand (kW)</option>
            </x-select>
        </div>
    </x-card>

    <x-card class="overflow-hidden p-0">
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-border text-sm">
                <thead class="bg-power-50 text-left text-xs font-semibold uppercase tracking-wider text-power-800 dark:bg-night-800 dark:text-power-100">
                    <tr>
                        <th class="px-3 py-3">Rank</th>
                        <th class="px-3 py-3">Community</th>
                        @if($run->scope === \App\Enums\PrioritisationScope::National)
                            <th class="px-3 py-3">State</th>
                        @endif
                        <th class="px-3 py-3">LGA</th>
                        <th class="px-3 py-3">FRD</th>
                        <th class="px-3 py-3 text-right">HH</th>
                        <th class="px-3 py-3 text-right">Demand</th>
                        <th class="px-3 py-3">Solution</th>
                        <th class="px-3 py-3 text-right">CAPEX</th>
                        <th class="px-3 py-3 text-right">Cost/HH</th>
                        <th class="px-3 py-3 text-right">Total Score</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-border bg-card dark:bg-night-900">
                    @forelse($entries as $entry)
                        <tr class="hover:bg-surface/60 dark:hover:bg-night-800/60">
                            <td class="px-3 py-3 font-display font-bold text-ink dark:text-white">
                                #{{ $entry->rank }}
                                @if($run->scope === \App\Enums\PrioritisationScope::National && $entry->rank_within_state)
                                    <span class="block text-[11px] font-normal text-muted">State #{{ $entry->rank_within_state }}</span>
                                @endif
                            </td>
                            <td class="px-3 py-3 font-medium text-ink dark:text-white">{{ $entry->community->name ?? 'Unknown' }}</td>
                            @if($run->scope === \App\Enums\PrioritisationScope::National)
                                <td class="px-3 py-3 text-muted">{{ $entry->state->name ?? 'N/A' }}</td>
                            @endif
                            <td class="px-3 py-3 text-muted">{{ $entry->lga->name ?? 'N/A' }}</td>
                            <td class="px-3 py-3">
                                <span class="text-xs font-semibold uppercase">{{ $entry->frd_level }}</span>
                                <span class="block text-[11px] text-muted">{{ number_format((float) $entry->frd_score, 1) }}</span>
                            </td>
                            <td class="px-3 py-3 text-right font-display">{{ number_format($entry->households) }}</td>
                            <td class="px-3 py-3 text-right font-display">{{ number_format((float) $entry->demand_kw, 1) }} kW</td>
                            <td class="px-3 py-3 text-xs">{{ ucwords(str_replace('_', ' ', $entry->solution_type)) }}</td>
                            <td class="px-3 py-3 text-right font-display">{{ \App\Support\Money::formatNaira((float) $entry->grand_total) }}</td>
                            <td class="px-3 py-3 text-right font-display text-xs">{{ \App\Support\Money::formatNaira((float) $entry->cost_per_household) }}</td>
                            <td class="px-3 py-3 text-right">
                                <span class="font-display text-lg font-bold text-power-800 dark:text-power-100">{{ number_format((float) $entry->total_score, 1) }}</span>
                                @if((float) $entry->equity_bonus > 0)
                                    <span class="block text-[11px] text-sun-600">+{{ number_format((float) $entry->equity_bonus, 1) }} equity</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="11" class="px-4 py-8 text-center text-muted">No ranked communities match the current filters.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="border-t border-border px-4 py-3">
            {{ $entries->links() }}
        </div>
    </x-card>
</div>
