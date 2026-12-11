@php use App\Support\Money; @endphp

<div>
    <x-page-header
        :title="$recommendation->solution_name"
        :subtitle="($recommendation->state?->name ?? '') . ' > ' . ($recommendation->lga?->name ?? '') . ($recommendation->ward ? ' > ' . $recommendation->ward->name : '') . ' > ' . ($recommendation->community?->name ?? '')"
    >
        <x-slot:actions>
            @if($tenant)
                <x-button variant="secondary" :href="route('tenant.path.recommendations.index', ['tenantSlug' => $tenant->slug])">
                    Back to List
                </x-button>
            @endif
            <x-button variant="secondary" wire:click="exportPdfStub">Export PDF</x-button>
            @can('create', \App\Models\Recommendation::class)
                <x-button variant="secondary" wire:click="regenerate">Regenerate</x-button>
            @endcan
            @can('approve', $recommendation)
                @if($recommendation->status->value !== 'approved')
                    <x-button variant="accent" x-on:click="$dispatch('open-modal', 'approve-recommendation-modal')">Approve</x-button>
                @endif
            @endcan
        </x-slot:actions>
    </x-page-header>

    <!-- Header Badges & Progress Bars -->
    <x-card class="mb-6">
        <div class="grid gap-5 lg:grid-cols-3">
            <div class="flex flex-wrap items-center gap-2">
                <span class="inline-flex rounded-full px-3.5 py-1 text-sm font-semibold {{ $recommendation->solution_type->badgeClasses() }}">
                    {{ $recommendation->solution_type->label() }}
                </span>
                <x-badge :variant="$recommendation->status->badgeVariant()">{{ $recommendation->status->label() }}</x-badge>
            </div>
            <div>
                <div class="flex justify-between text-xs font-medium">
                    <span>Confidence Score</span>
                    <span class="font-display font-bold">{{ number_format((float) $recommendation->confidence_score, 0) }}%</span>
                </div>
                <div class="mt-1.5 h-2.5 w-full overflow-hidden rounded-full bg-surface dark:bg-night-800">
                    <div class="h-full rounded-full bg-power-600" style="width: {{ (float) $recommendation->confidence_score }}%"></div>
                </div>
            </div>
            <div>
                <div class="flex justify-between text-xs font-medium">
                    <span>Feasibility Score</span>
                    <span class="font-display font-bold">{{ number_format((float) $recommendation->feasibility_score, 0) }}%</span>
                </div>
                <div class="mt-1.5 h-2.5 w-full overflow-hidden rounded-full bg-surface dark:bg-night-800">
                    <div class="h-full rounded-full bg-sun-500" style="width: {{ (float) $recommendation->feasibility_score }}%"></div>
                </div>
            </div>
        </div>
    </x-card>

    <!-- Two Column Main Layout -->
    <div class="grid gap-6 lg:grid-cols-2">
        <!-- Left: Reasoning, Sizing, Breakdown, Alternative -->
        <div class="space-y-6">
            <x-card title="Engineering Reasoning">
                <p class="text-sm leading-relaxed text-ink dark:text-white/90">{{ $recommendation->reasoning }}</p>
                @if($recommendation->notes)
                    <p class="mt-3 rounded-button bg-sun-50 p-3 text-xs font-medium text-earth-700 dark:bg-sun-600/20 dark:text-sun-400">
                        {{ $recommendation->notes }}
                    </p>
                @endif
            </x-card>

            <div class="grid gap-3 sm:grid-cols-3">
                <x-stat label="System Size" :value="$recommendation->system_size_kw !== null ? number_format((float) $recommendation->system_size_kw, 1) . ' kW' : '0.3 kW/HH'" accent="power" />
                <x-stat label="Battery Storage" :value="$recommendation->battery_capacity_kwh !== null ? number_format((float) $recommendation->battery_capacity_kwh, 1) . ' kWh' : 'SHS Pack'" accent="sky" />
                <x-stat label="550W PV Panels" :value="$recommendation->panel_count !== null ? number_format($recommendation->panel_count) : 'Per Kit'" accent="sun" />
            </div>

            <x-card title="Decision Factors Breakdown">
                @php $b = $recommendation->reasoning_breakdown; @endphp
                <dl class="grid gap-3 text-sm sm:grid-cols-2">
                    <div><dt class="text-xs text-muted">Total Demand</dt><dd class="font-display font-semibold">{{ $b['demand'] ?? '-' }} kW</dd></div>
                    <div><dt class="text-xs text-muted">Households Served</dt><dd class="font-display font-semibold">{{ number_format($recommendation->estimated_households_served ?? 0) }} ({{ number_format($recommendation->estimated_beneficiaries ?? 0) }} beneficiaries)</dd></div>
                    <div><dt class="text-xs text-muted">Settlement Density</dt><dd class="capitalize">{{ $b['density'] ?? '-' }}</dd></div>
                    <div><dt class="text-xs text-muted">Grid Distance</dt><dd>{{ isset($b['grid_distance']) && $b['grid_distance'] !== null ? $b['grid_distance'] . ' km' : 'Unknown' }}</dd></div>
                    <div><dt class="text-xs text-muted">Terrain</dt><dd class="capitalize">{{ $b['terrain'] ?? '-' }}</dd></div>
                    <div><dt class="text-xs text-muted">Security</dt><dd class="capitalize">{{ $b['security'] ?? '-' }}</dd></div>
                </dl>
            </x-card>

            @if($recommendation->alternative_solution_type)
                <x-card title="Alternative Option">
                    <p class="text-sm font-semibold text-ink dark:text-white">{{ $recommendation->alternative_solution_type->label() }}</p>
                    <p class="mt-1 text-xs text-muted">{{ $recommendation->alternative_reason }}</p>
                </x-card>
            @endif
        </div>

        <!-- Right: Cost Estimate Card -->
        <div class="space-y-6">
            @if($estimate)
                <x-card title="CAPEX Cost Estimate ({{ $estimate->currency }})" :subtitle="($estimate->costTemplate?->name ?? 'Cost Template') . ' · ' . $estimate->price_year_used . ' · Inflation ' . $estimate->inflation_index_used">
                    <div class="mb-5 grid gap-3 sm:grid-cols-3">
                        <div class="rounded-button bg-surface p-3 dark:bg-night-800">
                            <p class="text-[11px] text-muted">Cost / Household</p>
                            <p class="mt-1 font-display text-base font-bold text-ink dark:text-white">{{ Money::formatNaira($estimate->cost_per_household) }}</p>
                        </div>
                        <div class="rounded-button bg-surface p-3 dark:bg-night-800">
                            <p class="text-[11px] text-muted">Cost / kW</p>
                            <p class="mt-1 font-display text-base font-bold text-ink dark:text-white">{{ $estimate->cost_per_kw ? Money::formatNaira($estimate->cost_per_kw) : 'N/A (SHS)' }}</p>
                        </div>
                        <div class="rounded-button bg-surface p-3 dark:bg-night-800">
                            <p class="text-[11px] text-muted">Cost / Beneficiary</p>
                            <p class="mt-1 font-display text-base font-bold text-ink dark:text-white">{{ Money::formatNaira($estimate->cost_per_beneficiary) }}</p>
                        </div>
                    </div>

                    <x-table class="border border-border shadow-none">
                        <x-slot:head>
                            <tr>
                                <th class="px-3 py-2.5">Component</th>
                                <th class="px-3 py-2.5 text-right">Unit Price</th>
                                <th class="px-3 py-2.5 text-right">Qty</th>
                                <th class="px-3 py-2.5 text-right">Line Total</th>
                            </tr>
                        </x-slot:head>
                        @foreach($estimate->line_items as $line)
                            <tr>
                                <td class="px-3 py-2.5">
                                    <p class="text-xs font-semibold text-ink dark:text-white">{{ $line['label'] ?? $line['component'] }}</p>
                                    <p class="text-[11px] text-muted">{{ $line['unit'] }}</p>
                                </td>
                                <td class="px-3 py-2.5 text-right font-display text-xs">{{ Money::formatNaira($line['unit_price'] ?? 0) }}</td>
                                <td class="px-3 py-2.5 text-right font-display text-xs">{{ number_format((float) ($line['quantity'] ?? 0), 1) }}</td>
                                <td class="px-3 py-2.5 text-right font-display text-xs font-semibold">{{ Money::formatNaira($line['line_total'] ?? 0) }}</td>
                            </tr>
                        @endforeach
                    </x-table>

                    <dl class="mt-5 space-y-2 border-t border-border pt-4 text-sm dark:border-night-800">
                        <div class="flex justify-between">
                            <dt class="text-muted">Subtotal</dt>
                            <dd class="font-display font-semibold">{{ Money::formatNaira($estimate->subtotal) }}</dd>
                        </div>
                        <div class="flex justify-between">
                            <dt class="text-muted">Contingency (5%)</dt>
                            <dd class="font-display font-semibold">{{ Money::formatNaira($estimate->contingency_total) }}</dd>
                        </div>
                        <div class="flex justify-between border-t border-border pt-3 dark:border-night-800">
                            <dt class="font-display text-base font-bold text-ink dark:text-white">Grand Total CAPEX</dt>
                            <dd class="font-display text-2xl font-extrabold text-power-800 dark:text-sun-400">{{ Money::formatNaira($estimate->grand_total) }}</dd>
                        </div>
                    </dl>
                </x-card>
            @endif
        </div>
    </div>

    <x-modal name="approve-recommendation-modal" title="Approve Recommendation &amp; Cost Estimate">
        <form wire:submit="approve" class="space-y-4">
            <x-textarea label="Approval Note (Optional)" name="approval_note" wire:model="approval_note" placeholder="Record sign-off comments..." />
            <div class="flex justify-end gap-2">
                <x-button type="button" variant="secondary" x-on:click="$dispatch('close-modal', 'approve-recommendation-modal')">Cancel</x-button>
                <x-button type="submit" variant="accent">Confirm Approval</x-button>
            </div>
        </form>
    </x-modal>
</div>
