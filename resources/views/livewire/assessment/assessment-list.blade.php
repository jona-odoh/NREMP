<div>
    <x-page-header
        title="Energy Needs Assessments"
        subtitle="Community load calculations, FRD scoring, and energy demand dossiers."
    >
        <x-slot:actions>
            @if($tenant && auth()->user()?->can('create', \App\Models\Assessment::class))
                <x-button variant="accent" :href="route('tenant.path.assessments.create', ['tenantSlug' => $tenant->slug])">
                    New Assessment
                </x-button>
            @endif
        </x-slot:actions>
    </x-page-header>

    <!-- Stats Row -->
    <div class="mb-6 grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
        <x-stat label="Total Assessed" :value="number_format($stats['total_assessed'])" helper="Active community assessments" accent="power" />
        <x-stat label="Avg Demand" :value="number_format($stats['avg_demand_kw'], 2) . ' kW'" helper="Per assessed community" accent="sky" />
        <x-stat label="Critical Need (FRD)" :value="number_format($stats['critical_count'])" helper="Score 75–100 priority" accent="danger" />
        <x-stat label="Total Demand Sum" :value="number_format($stats['total_demand_kw'], 2) . ' kW'" helper="Aggregate diversified + loss" accent="sun" />
    </div>

    <!-- Filters -->
    <x-card class="mb-6">
        <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-6">
            <div class="lg:col-span-2">
                <x-input label="Search Community" name="search" wire:model.live.debounce.300ms="search" placeholder="Community name..." />
            </div>
            <x-select label="LGA" name="lga_id" wire:model.live="lga_id">
                <option value="">All LGAs</option>
                @foreach($lgas as $lga)
                    <option value="{{ $lga->id }}">{{ $lga->name }}</option>
                @endforeach
            </x-select>
            <x-select label="Ward" name="ward_id" wire:model.live="ward_id" :disabled="!$lga_id">
                <option value="">All Wards</option>
                @foreach($wards as $ward)
                    <option value="{{ $ward->id }}">{{ $ward->name }}</option>
                @endforeach
            </x-select>
            <x-select label="FRD Level" name="frd_level" wire:model.live="frd_level">
                <option value="">All FRD</option>
                @foreach($frdLevels as $lvl)
                    <option value="{{ $lvl->value }}">{{ $lvl->label() }}</option>
                @endforeach
            </x-select>
            <x-select label="Status" name="status" wire:model.live="status">
                <option value="">All Statuses</option>
                @foreach($statuses as $st)
                    <option value="{{ $st->value }}">{{ $st->label() }}</option>
                @endforeach
            </x-select>
        </div>
    </x-card>

    @if($assessments->isEmpty())
        <x-empty-state
            title="No Energy Assessments Found"
            description="Create a new community energy needs assessment to calculate diversified demand and FRD score."
        />
    @else
        <x-table>
            <x-slot:head>
                <tr>
                    <th class="px-4 py-3.5">Community</th>
                    <th class="px-4 py-3.5">LGA</th>
                    <th class="px-4 py-3.5 text-right">Households</th>
                    <th class="px-4 py-3.5 text-right">Total Demand</th>
                    <th class="px-4 py-3.5 text-right">Daily Energy</th>
                    <th class="px-4 py-3.5">FRD Score</th>
                    <th class="px-4 py-3.5">Status</th>
                    <th class="px-4 py-3.5 text-right">Actions</th>
                </tr>
            </x-slot:head>
            @foreach($assessments as $item)
                <tr class="hover:bg-surface/60 dark:hover:bg-night-800/40">
                    <td class="px-4 py-3.5 font-medium text-ink dark:text-white">{{ $item->community?->name }}</td>
                    <td class="px-4 py-3.5 text-xs text-muted">{{ $item->lga?->name }}</td>
                    <td class="px-4 py-3.5 text-right font-display font-semibold">{{ number_format($item->households) }}</td>
                    <td class="px-4 py-3.5 text-right font-display font-semibold">{{ number_format((float) $item->total_demand_kw, 2) }} kW</td>
                    <td class="px-4 py-3.5 text-right font-display font-semibold">{{ number_format((float) $item->daily_energy_kwh, 1) }} kWh</td>
                    <td class="px-4 py-3.5">
                        <x-badge :variant="$item->frd_level->badgeVariant()">
                            {{ $item->frd_level->label() }} ({{ number_format((float) $item->frd_score, 1) }})
                        </x-badge>
                    </td>
                    <td class="px-4 py-3.5">
                        <x-badge :variant="$item->status->badgeVariant()">{{ $item->status->label() }}</x-badge>
                    </td>
                    <td class="px-4 py-3.5 text-right">
                        <div class="flex justify-end gap-2">
                            @if($tenant)
                                <x-button size="sm" variant="secondary" :href="route('tenant.path.assessments.show', ['tenantSlug' => $tenant->slug, 'assessment' => $item->id])">
                                    View
                                </x-button>
                                @can('recalculate', $item)
                                    <x-button size="sm" wire:click="recalculate({{ $item->id }})">
                                        Recalculate
                                    </x-button>
                                @endcan
                            @endif
                        </div>
                    </td>
                </tr>
            @endforeach
        </x-table>

        <div class="mt-4">
            {{ $assessments->links() }}
        </div>
    @endif
</div>
