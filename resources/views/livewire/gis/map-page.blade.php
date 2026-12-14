<div x-data="rempMap({
         initialStateId: @js($state_id),
         initialLat: @js($initialLat),
         initialLng: @js($initialLng),
     })">
    <x-page-header
        title="National GIS Electrification Map"
        subtitle="Viewport-clustered community needs assessment map across Nigeria."
    >
        <x-slot:actions>
            <x-button type="button" variant="secondary" class="lg:hidden" @click="filtersOpen = !filtersOpen">
                Toggle Filters
            </x-button>
            <x-button type="button" variant="secondary" wire:click="clearFilters">
                Clear Filters
            </x-button>
        </x-slot:actions>
    </x-page-header>

    <!-- Stats Bar -->
    <div class="mb-6 grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
        <x-stat label="Total Communities" :value="number_format($stats['total_communities'])" helper="In current jurisdiction" accent="power" />
        <x-stat label="Reports Pending" :value="number_format($stats['pending'])" helper="Awaiting verification" accent="sun" />
        <x-stat label="Verified Reports" :value="number_format($stats['verified'])" helper="Confirmed by LGA officers" accent="sky" />
        <x-stat label="Critical Need (FRD)" :value="number_format($stats['critical'])" helper="High-priority communities" accent="danger" />
    </div>

    <!-- Main Split Layout: Desktop 380px Sidebar + Flex-1 Map -->
    <div class="flex flex-col gap-5 lg:flex-row">
        <!-- Left Sidebar (Filters + Selected Community Panel) -->
        <aside :class="filtersOpen ? 'block' : 'hidden lg:block'" class="w-full shrink-0 space-y-5 lg:w-[380px]">
            <x-card title="Map Filters">
                <x-slot:header>
                    <span class="text-xs font-medium text-muted" x-text="`Showing ${inViewCount} of ${totalInBounds}`"></span>
                </x-slot:header>

                <div class="space-y-3.5">
                    <x-input label="Search Community" name="search" wire:model.live.debounce.500ms="search" placeholder="Type at least 3 letters..." />

                    <x-select label="State" name="state_id" wire:model.live="state_id">
                        <option value="">All States (National)</option>
                        @foreach($states as $state)
                            <option value="{{ data_get($state, 'id') }}">{{ data_get($state, 'name', 'Unknown') }} ({{ data_get($state, 'code', '') }})</option>
                        @endforeach
                    </x-select>

                    <div class="grid gap-3 sm:grid-cols-2">
                        <x-select label="LGA" name="lga_id" wire:model.live="lga_id" :disabled="!$state_id">
                            <option value="">All LGAs</option>
                            @foreach($lgas as $lga)
                                <option value="{{ data_get($lga, 'id') }}">{{ data_get($lga, 'name', 'Unknown') }}</option>
                            @endforeach
                        </x-select>

                        <x-select label="Ward" name="ward_id" wire:model.live="ward_id" :disabled="!$lga_id">
                            <option value="">All Wards</option>
                            @foreach($wards as $ward)
                                <option value="{{ data_get($ward, 'id') }}">{{ data_get($ward, 'name', 'Unknown') }}</option>
                            @endforeach
                        </x-select>
                    </div>

                    <div class="grid gap-3 sm:grid-cols-2">
                        <x-select label="Status" name="status" wire:model.live="status">
                            <option value="all">All Statuses</option>
                            <option value="pending">Pending</option>
                            <option value="verified">Verified</option>
                            <option value="rejected">Rejected</option>
                            <option value="unassessed">Unassessed</option>
                        </x-select>

                        <x-select label="FRD Severity" name="frd" wire:model.live="frd">
                            <option value="all">All FRD Levels</option>
                            <option value="critical">Critical Need</option>
                            <option value="high">High Need</option>
                            <option value="moderate">Moderate Need</option>
                            <option value="low">Low Need</option>
                            <option value="unverified">Unverified</option>
                            <option value="unassessed">Unassessed</option>
                        </x-select>
                    </div>

                    <x-select label="Source Channel" name="source" wire:model.live="source">
                        <option value="all">All Sources</option>
                        <option value="web">Web Portal</option>
                        <option value="sms">SMS</option>
                        <option value="field">Field App</option>
                    </x-select>

                    <div class="grid gap-3 sm:grid-cols-2">
                        <x-input label="From Date" name="date_from" type="date" wire:model.live="date_from" />
                        <x-input label="To Date" name="date_to" type="date" wire:model.live="date_to" />
                    </div>
                </div>
            </x-card>

            <!-- Selected Community Side Panel -->
            <template x-if="selectedCommunity">
                <div class="rounded-card border border-border bg-card p-5 shadow-card dark:border-night-800 dark:bg-night-900">
                    <div class="flex items-start justify-between gap-3">
                        <div>
                            <h2 class="font-display text-lg font-bold text-ink dark:text-white" x-text="selectedCommunity.name"></h2>
                            <p class="mt-0.5 text-xs text-muted" x-text="`${selectedCommunity.state || ''} > ${selectedCommunity.lga || ''} > ${selectedCommunity.ward || ''}`"></p>
                        </div>
                        <button type="button" @click="clearSelection()" class="text-xs font-medium text-muted hover:text-ink dark:hover:text-white">Close</button>
                    </div>

                    <div class="mt-4 flex flex-wrap gap-2">
                        <span class="inline-flex items-center rounded-full bg-surface px-2.5 py-0.5 text-xs font-semibold text-ink dark:bg-night-800 dark:text-white" x-text="selectedCommunity.frd?.label"></span>
                        <span class="inline-flex items-center rounded-full bg-power-100 px-2.5 py-0.5 text-xs font-semibold text-power-900" x-text="selectedCommunity.status"></span>
                    </div>

                    <dl class="mt-4 space-y-2 text-xs">
                        <div class="flex justify-between">
                            <dt class="text-muted">Households</dt>
                            <dd class="font-display font-semibold text-ink dark:text-white" x-text="selectedCommunity.households"></dd>
                        </div>
                        <div class="flex flex-wrap gap-1.5 pt-1">
                            <template x-if="selectedCommunity.facilities?.school"><x-badge variant="power">School</x-badge></template>
                            <template x-if="selectedCommunity.facilities?.health_centre"><x-badge variant="sky">Health Centre</x-badge></template>
                            <template x-if="selectedCommunity.facilities?.water_pump"><x-badge variant="sun">Water Pump</x-badge></template>
                            <template x-if="selectedCommunity.facilities?.market"><x-badge variant="neutral">Market</x-badge></template>
                        </div>
                    </dl>

                    <template x-if="selectedCommunity.latest_verified_report">
                        <div class="mt-4 rounded-button bg-surface p-3 text-xs dark:bg-night-800">
                            <p class="font-semibold text-ink dark:text-white">Latest Verified Report</p>
                            <p class="mt-1 text-muted" x-text="`${selectedCommunity.latest_verified_report.date} · ${selectedCommunity.latest_verified_report.reporter_type}`"></p>
                            <p class="mt-1 text-ink dark:text-white/90" x-text="selectedCommunity.latest_verified_report.challenge"></p>
                        </div>
                    </template>

                    <template x-if="selectedCommunity.latest_verified_visit">
                        <div class="mt-3 rounded-button bg-surface p-3 text-xs dark:bg-night-800">
                            <p class="font-semibold text-ink dark:text-white">Latest Verified Field Visit</p>
                            <p class="mt-1 text-muted" x-text="`${selectedCommunity.latest_verified_visit.date} · ${selectedCommunity.latest_verified_visit.collector}`"></p>
                            <p class="mt-1 text-muted" x-text="`Density: ${selectedCommunity.latest_verified_visit.settlement_density} · Grid: ${selectedCommunity.latest_verified_visit.grid_distance_km ?? 'N/A'} km`"></p>
                        </div>
                    </template>

                    @if($tenant)
                        <div class="mt-4 flex flex-wrap gap-2 border-t border-border pt-4 dark:border-night-800">
                            <a :href="'{{ route('tenant.path.field.visits', ['tenantSlug' => $tenant->slug]) }}?community_id=' + selectedCommunity.id"
                               class="inline-flex items-center justify-center rounded-button bg-power-800 px-3 py-1.5 text-xs font-semibold text-white hover:bg-power-700">
                                View Community Detail
                            </a>
                            <template x-if="selectedCommunity.latest_verified_report">
                                <a :href="'{{ route('tenant.path.field.queue', ['tenantSlug' => $tenant->slug]) }}?tracking_code=' + selectedCommunity.latest_verified_report.tracking_code"
                                   class="inline-flex items-center justify-center rounded-button border border-border bg-card px-3 py-1.5 text-xs font-semibold text-ink hover:bg-surface dark:border-night-700 dark:bg-night-800 dark:text-white">
                                    View Report
                                </a>
                            </template>
                        </div>
                    @endif
                </div>
            </template>

            <template x-if="!selectedCommunity">
                <x-empty-state
                    title="Select a community on the map"
                    description="Zoom in and click any community marker to inspect its verified report, field visit, and FRD need profile."
                />
            </template>
        </aside>

        <!-- Right Map Container -->
        <div class="relative min-h-[540px] flex-1 overflow-hidden rounded-card border border-border bg-card shadow-card dark:border-night-800 dark:bg-night-900">
            <div x-ref="mapContainer" wire:ignore class="h-[600px] w-full z-10"></div>

            <!-- Zoom Notice -->
            <div x-show="zoomNotice" style="display: none;" class="pointer-events-none absolute left-1/2 top-4 z-20 -translate-x-1/2 rounded-full bg-night-900/90 px-4 py-1.5 text-xs font-semibold text-white shadow-card">
                Zoom in to see communities (showing State summaries)
            </div>

            <!-- Loading Spinner -->
            <div x-show="loading" style="display: none;" class="absolute right-4 top-4 z-20 rounded-full bg-card/95 px-3 py-1.5 text-xs font-semibold text-power-800 shadow-card dark:bg-night-900 dark:text-sun-400">
                Loading map data...
            </div>

            <!-- Bottom-Left FRD Legend -->
            <div class="absolute bottom-4 left-4 z-20 max-w-xs rounded-card border border-border bg-card/95 p-3 text-xs shadow-card backdrop-blur dark:border-night-700 dark:bg-night-900/95">
                <button type="button" @click="legendOpen = !legendOpen" class="flex w-full items-center justify-between gap-4 font-display font-semibold text-ink dark:text-white">
                    <span>FRD Need Legend</span>
                    <span class="text-[11px] text-muted" x-text="legendOpen ? 'Hide' : 'Show'"></span>
                </button>
                <div x-show="legendOpen" class="mt-2.5 space-y-1.5 text-[11px] text-ink dark:text-white/85">
                    <div class="flex items-center gap-2"><span class="h-3 w-3 rounded-full bg-danger"></span><span>Critical Need</span></div>
                    <div class="flex items-center gap-2"><span class="h-3 w-3 rounded-full bg-sun-500"></span><span>High Need</span></div>
                    <div class="flex items-center gap-2"><span class="h-3 w-3 rounded-full bg-sun-400"></span><span>Moderate Need</span></div>
                    <div class="flex items-center gap-2"><span class="h-3 w-3 rounded-full bg-success"></span><span>Low Need</span></div>
                    <div class="flex items-center gap-2"><span class="h-3 w-3 rounded-full border-2 border-sky bg-card"></span><span>Verified (Blue Ring)</span></div>
                    <div class="flex items-center gap-2"><span class="h-3 w-3 rounded-full border border-dashed border-muted bg-surface"></span><span>Unverified / Pending</span></div>
                    <div class="flex items-center gap-2"><span class="h-3 w-3 rounded-full border-2 border-sun-500 bg-card"></span><span>Selected</span></div>
                </div>
            </div>
        </div>
    </div>
</div>
