<div>
    <x-page-header
        :title="'Energy Assessment: ' . ($assessment->community?->name ?? 'Community')"
        :subtitle="($assessment->state?->name ?? '') . ' > ' . ($assessment->lga?->name ?? '') . ($assessment->ward ? ' > ' . $assessment->ward->name : '') . ' · Version ' . $assessment->calculation_version"
    >
        <x-slot:actions>
            @if($tenant)
                <x-button variant="secondary" :href="route('tenant.path.assessments.index', ['tenantSlug' => $tenant->slug])">
                    Back to List
                </x-button>
            @endif
            <x-button variant="secondary" wire:click="exportPdfStub">Export PDF</x-button>
            @can('recalculate', $assessment)
                <x-button variant="accent" x-on:click="$dispatch('open-modal', 'recalculate-modal')">Recalculate</x-button>
            @endcan
        </x-slot:actions>
    </x-page-header>

    <!-- Top KPIs -->
    <div class="mb-6 grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
        <x-stat label="Total Demand" :value="number_format((float) $assessment->total_demand_kw, 2) . ' kW'" :helper="'Connected: ' . number_format((float) $assessment->total_connected_load_kw, 2) . ' kW'" accent="power" />
        <x-stat label="Daily Energy" :value="number_format((float) $assessment->daily_energy_kwh, 1) . ' kWh'" :helper="'Monthly: ' . number_format((float) $assessment->monthly_energy_kwh, 1) . ' kWh'" accent="sky" />
        <x-stat label="Yearly Energy" :value="number_format((float) $assessment->yearly_energy_kwh, 1) . ' kWh'" :helper="number_format($assessment->households) . ' households'" accent="sun" />
        <x-stat label="FRD Score" :value="number_format((float) $assessment->frd_score, 1) . ' / 100'" :helper="$assessment->frd_level->label()" accent="danger" />
    </div>

    <div class="grid gap-6 lg:grid-cols-3">
        <div class="space-y-6 lg:col-span-2">
            <!-- FRD Breakdown -->
            <x-card title="FRD Need Score Breakdown">
                <x-slot:header>
                    <x-badge :variant="$assessment->frd_level->badgeVariant()">{{ $assessment->frd_level->label() }}</x-badge>
                </x-slot:header>
                <p class="mb-4 text-sm text-muted">{{ $assessment->frd_reason }}</p>
                <div class="space-y-3">
                    @foreach([
                        ['label' => 'Base Electricity Need', 'val' => $breakdown['base'] ?? 0, 'max' => 40],
                        ['label' => 'Households Scale', 'val' => $breakdown['households'] ?? 0, 'max' => 20],
                        ['label' => 'Core Public Institutions', 'val' => $breakdown['institutions'] ?? 0, 'max' => 20],
                        ['label' => 'Total Demand Scale', 'val' => $breakdown['demand'] ?? 0, 'max' => 10],
                        ['label' => 'Outage Severity', 'val' => $breakdown['outage'] ?? 0, 'max' => 10],
                    ] as $bar)
                        @php $pct = $bar['max'] > 0 ? min(100, round(($bar['val'] / $bar['max']) * 100)) : 0; @endphp
                        <div>
                            <div class="flex justify-between text-xs font-medium">
                                <span class="text-ink dark:text-white">{{ $bar['label'] }}</span>
                                <span class="font-display font-semibold text-muted">{{ number_format((float) $bar['val'], 1) }} / {{ $bar['max'] }}</span>
                            </div>
                            <div class="mt-1 h-2 w-full overflow-hidden rounded-full bg-surface dark:bg-night-800">
                                <div class="h-full rounded-full bg-power-700" style="width: {{ $pct }}%"></div>
                            </div>
                        </div>
                    @endforeach
                </div>
            </x-card>

            <!-- Appliance Breakdown -->
            <x-card title="Household Appliance Load Snapshot" :padding="false">
                <x-table class="border-0 shadow-none">
                    <x-slot:head>
                        <tr>
                            <th class="px-4 py-3">Appliance</th>
                            <th class="px-4 py-3 text-right">Wattage</th>
                            <th class="px-4 py-3 text-right">Qty / HH</th>
                            <th class="px-4 py-3 text-right">Hours / Day</th>
                            <th class="px-4 py-3 text-right">Total Watts / HH</th>
                        </tr>
                    </x-slot:head>
                    @foreach($assessment->households_with_appliances as $item)
                        <tr>
                            <td class="px-4 py-3 font-medium text-ink dark:text-white">{{ $item['name'] ?? '-' }}</td>
                            <td class="px-4 py-3 text-right font-display">{{ $item['wattage'] ?? 0 }} W</td>
                            <td class="px-4 py-3 text-right font-display">{{ $item['quantity_per_household'] ?? 0 }}</td>
                            <td class="px-4 py-3 text-right font-display">{{ $item['hours_per_day'] ?? 0 }} h</td>
                            <td class="px-4 py-3 text-right font-display font-semibold">{{ number_format((int) ($item['total_watts'] ?? 0)) }} W</td>
                        </tr>
                    @endforeach
                </x-table>
            </x-card>

            @if($assessment->institutions->isNotEmpty())
                <x-card title="Institutional Loads" :padding="false">
                    <x-table class="border-0 shadow-none">
                        <x-slot:head>
                            <tr>
                                <th class="px-4 py-3">Type</th>
                                <th class="px-4 py-3">Name</th>
                                <th class="px-4 py-3 text-right">Qty</th>
                                <th class="px-4 py-3 text-right">Load (kW)</th>
                                <th class="px-4 py-3 text-right">Daily (kWh)</th>
                            </tr>
                        </x-slot:head>
                        @foreach($assessment->institutions as $inst)
                            <tr>
                                <td class="px-4 py-3 font-medium">{{ $inst->institution_type->label() }}</td>
                                <td class="px-4 py-3 text-muted">{{ $inst->name ?? '-' }}</td>
                                <td class="px-4 py-3 text-right font-display">{{ $inst->quantity }}</td>
                                <td class="px-4 py-3 text-right font-display">{{ number_format((float) $inst->load_kw, 2) }} kW</td>
                                <td class="px-4 py-3 text-right font-display">{{ number_format((float) $inst->daily_energy_kwh, 1) }} kWh</td>
                            </tr>
                        @endforeach
                    </x-table>
                </x-card>
            @endif
        </div>

        <div class="space-y-6">
            <x-card title="Demand Breakdown">
                <dl class="space-y-2.5 text-sm">
                    <div class="flex justify-between"><dt class="text-muted">Connected Load</dt><dd class="font-display font-semibold">{{ number_format((float) $assessment->total_connected_load_kw, 2) }} kW</dd></div>
                    <div class="flex justify-between"><dt class="text-muted">Diversified Demand</dt><dd class="font-display font-semibold">{{ number_format((float) $assessment->diversified_demand_kw, 2) }} kW</dd></div>
                    <div class="flex justify-between"><dt class="text-muted">Distribution Loss</dt><dd class="font-display font-semibold">{{ number_format((float) $assessment->distribution_loss_kw, 2) }} kW</dd></div>
                    <div class="flex justify-between border-t border-border pt-2 dark:border-night-800"><dt class="font-semibold">Total Peak Demand</dt><dd class="font-display font-bold text-power-800 dark:text-sun-400">{{ number_format((float) $assessment->total_demand_kw, 2) }} kW</dd></div>
                </dl>
            </x-card>

            <x-card title="Parameters Snapshot">
                <dl class="space-y-2.5 text-xs">
                    <div class="flex justify-between"><dt class="text-muted">Status</dt><dd><x-badge :variant="$assessment->status->badgeVariant()">{{ $assessment->status->label() }}</x-badge></dd></div>
                    <div class="flex justify-between"><dt class="text-muted">Solar PSH Used</dt><dd class="font-display font-semibold">{{ $assessment->solar_psh_used }} hrs</dd></div>
                    <div class="flex justify-between"><dt class="text-muted">Coincidence Factor</dt><dd class="font-display font-semibold">{{ $assessment->coincidence_factor_used }}</dd></div>
                    <div class="flex justify-between"><dt class="text-muted">Loss Margin</dt><dd class="font-display font-semibold">{{ ((float) $assessment->distribution_loss_margin_used) * 100 }}%</dd></div>
                    <div class="flex justify-between"><dt class="text-muted">Assessor</dt><dd>{{ $assessment->assessor?->name }}</dd></div>
                    <div class="flex justify-between"><dt class="text-muted">Calculated At</dt><dd>{{ $assessment->created_at?->format('d M Y, H:i') }}</dd></div>
                </dl>
            </x-card>
        </div>
    </div>

    <x-modal name="recalculate-modal" title="Recalculate Assessment with Current Parameters">
        <p class="text-sm text-muted">
            This will create a new calculated assessment using the latest active tenant/state parameters and mark this record as superseded. Historical snapshots are preserved.
        </p>
        <div class="mt-5 flex justify-end gap-2">
            <x-button type="button" variant="secondary" x-on:click="$dispatch('close-modal', 'recalculate-modal')">Cancel</x-button>
            <x-button type="button" variant="accent" wire:click="recalculate">Confirm Recalculate</x-button>
        </div>
    </x-modal>
</div>
