@php use App\Support\Money; @endphp

<div>
    <x-page-header
        title="Electrification Recommendations &amp; Costing"
        subtitle="Technology recommendations, system sizing, and CAPEX estimates across assessed communities."
    >
        <x-slot:actions>
            @if($tenant && auth()->user()?->can('create', \App\Models\Recommendation::class))
                <x-button variant="accent" :href="route('tenant.path.recommendations.generate', ['tenantSlug' => $tenant->slug])">
                    Generate Recommendation
                </x-button>
            @endif
        </x-slot:actions>
    </x-page-header>

    <!-- Primary Stats -->
    <div class="mb-5 grid gap-4 sm:grid-cols-3">
        <x-stat label="Total Recommendations" :value="number_format($stats['total'])" helper="Active community plans" accent="power" />
        <x-stat label="Total Estimated CAPEX" :value="Money::formatNaira($stats['total_capex'])" helper="Active cost estimates (NGN)" accent="sun" />
        <x-stat label="Avg Cost / Household" :value="Money::formatNaira($stats['avg_cost_per_hh'])" helper="Mean per-household CAPEX" accent="sky" />
    </div>

    <!-- Solution Breakdown Mini-Cards -->
    <div class="mb-6 grid gap-3 grid-cols-2 sm:grid-cols-3 lg:grid-cols-6">
        @foreach($stats['by_solution'] as $sol)
            <div class="rounded-card border border-border bg-card p-3.5 shadow-card dark:border-night-800 dark:bg-night-900">
                <p class="truncate text-[11px] font-medium text-muted">{{ $sol['label'] }}</p>
                <p class="mt-1 font-display text-2xl font-bold text-ink dark:text-white">{{ $sol['count'] }}</p>
            </div>
        @endforeach
    </div>

    <!-- Filters -->
    <x-card class="mb-6">
        <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-5">
            <x-input label="Search Community" name="search" wire:model.live.debounce.300ms="search" placeholder="Community name..." />
            <x-select label="Solution Type" name="solution_type" wire:model.live="solution_type">
                <option value="">All Solutions</option>
                @foreach($solutionTypes as $type)
                    <option value="{{ $type->value }}">{{ $type->label() }}</option>
                @endforeach
            </x-select>
            <x-select label="Status" name="status" wire:model.live="status">
                <option value="">All Statuses</option>
                @foreach($statuses as $st)
                    <option value="{{ $st->value }}">{{ $st->label() }}</option>
                @endforeach
            </x-select>
            <x-select label="FRD Level" name="frd_level" wire:model.live="frd_level">
                <option value="">All FRD</option>
                @foreach($frdLevels as $lvl)
                    <option value="{{ $lvl->value }}">{{ $lvl->label() }}</option>
                @endforeach
            </x-select>
            <x-select label="LGA" name="lga_id" wire:model.live="lga_id">
                <option value="">All LGAs</option>
                @foreach($lgas as $lga)
                    <option value="{{ $lga->id }}">{{ $lga->name }}</option>
                @endforeach
            </x-select>
        </div>
    </x-card>

    @if($recommendations->isEmpty())
        <x-empty-state
            title="No Recommendations Generated Yet"
            description="Select a calculated energy assessment to generate a technology recommendation and CAPEX cost estimate."
        />
    @else
        <x-table>
            <x-slot:head>
                <tr>
                    <th class="px-4 py-3.5">Community</th>
                    <th class="px-4 py-3.5">Solution</th>
                    <th class="px-4 py-3.5 text-right">System Size</th>
                    <th class="px-4 py-3.5 text-right">CAPEX (NGN)</th>
                    <th class="px-4 py-3.5 text-right">Cost / HH</th>
                    <th class="px-4 py-3.5 text-right">Conf / Feas</th>
                    <th class="px-4 py-3.5">Status</th>
                    <th class="px-4 py-3.5 text-right">Actions</th>
                </tr>
            </x-slot:head>
            @foreach($recommendations as $rec)
                <tr class="hover:bg-surface/60 dark:hover:bg-night-800/40">
                    <td class="px-4 py-3.5">
                        <p class="font-medium text-ink dark:text-white">{{ $rec->community?->name }}</p>
                        <p class="text-xs text-muted">{{ $rec->lga?->name }}</p>
                    </td>
                    <td class="px-4 py-3.5">
                        <span class="inline-flex rounded-full px-2.5 py-0.5 text-xs font-semibold {{ $rec->solution_type->badgeClasses() }}">
                            {{ $rec->solution_type->label() }}
                        </span>
                    </td>
                    <td class="px-4 py-3.5 text-right font-display text-sm font-semibold">
                        {{ $rec->system_size_kw !== null ? number_format((float) $rec->system_size_kw, 1) . ' kW' : ($rec->estimated_households_served . ' SHS') }}
                    </td>
                    <td class="px-4 py-3.5 text-right font-display text-sm font-bold text-power-800 dark:text-sun-400">
                        {{ $rec->activeCostEstimate ? Money::formatNaira($rec->activeCostEstimate->grand_total) : '-' }}
                    </td>
                    <td class="px-4 py-3.5 text-right font-display text-xs">
                        {{ $rec->activeCostEstimate ? Money::formatNaira($rec->activeCostEstimate->cost_per_household) : '-' }}
                    </td>
                    <td class="px-4 py-3.5 text-right font-display text-xs text-muted">
                        {{ number_format((float) $rec->confidence_score, 0) }}% / {{ number_format((float) $rec->feasibility_score, 0) }}%
                    </td>
                    <td class="px-4 py-3.5">
                        <x-badge :variant="$rec->status->badgeVariant()">{{ $rec->status->label() }}</x-badge>
                    </td>
                    <td class="px-4 py-3.5 text-right">
                        <div class="flex justify-end gap-2">
                            @if($tenant)
                                <x-button size="sm" variant="secondary" :href="route('tenant.path.recommendations.show', ['tenantSlug' => $tenant->slug, 'recommendation' => $rec->id])">
                                    View
                                </x-button>
                                @can('create', \App\Models\Recommendation::class)
                                    <x-button size="sm" wire:click="regenerate({{ $rec->id }})">Regenerate</x-button>
                                @endcan
                            @endif
                        </div>
                    </td>
                </tr>
            @endforeach
        </x-table>

        <div class="mt-4">
            {{ $recommendations->links() }}
        </div>
    @endif
</div>
