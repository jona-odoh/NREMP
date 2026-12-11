<div>
    <x-page-header
        title="Generate Electrification Recommendation"
        subtitle="Select a calculated community assessment to evaluate technology fit, sizing, and CAPEX."
    >
        <x-slot:actions>
            @if($tenant)
                <x-button variant="secondary" :href="route('tenant.path.recommendations.index', ['tenantSlug' => $tenant->slug])">
                    Back to List
                </x-button>
            @endif
        </x-slot:actions>
    </x-page-header>

    <div class="grid gap-6 lg:grid-cols-3">
        <!-- Step 1: Select Assessment -->
        <x-card title="1. Select Calculated Assessment">
            <div class="space-y-4">
                <x-input label="Search Community" name="search" wire:model.live.debounce.300ms="search" placeholder="Filter assessments..." />

                <div class="max-h-96 space-y-2 overflow-y-auto">
                    @forelse($assessments as $item)
                        <button type="button"
                                wire:click="selectAssessment({{ $item->id }})"
                                class="w-full rounded-button border px-3.5 py-3 text-left transition-colors
                                    {{ $assessment_id === $item->id ? 'border-power-800 bg-power-50 dark:bg-power-900/40' : 'border-border bg-surface hover:bg-card dark:border-night-700 dark:bg-night-800' }}">
                            <p class="text-sm font-semibold text-ink dark:text-white">{{ $item->community?->name }}</p>
                            <p class="mt-0.5 text-xs text-muted">
                                {{ $item->lga?->name }} &middot; {{ number_format($item->households) }} HH &middot; {{ number_format((float) $item->total_demand_kw, 2) }} kW
                            </p>
                        </button>
                    @empty
                        <p class="text-xs text-muted">No calculated or approved assessments found.</p>
                    @endforelse
                </div>
            </div>
        </x-card>

        <!-- Step 2 & 3: Preview & Confirm -->
        <div class="lg:col-span-2">
            @if($selectedAssessment && $preview)
                <x-card title="2. Recommendation Preview &amp; Confirmation">
                    <div class="space-y-5">
                        <div class="flex flex-wrap items-center justify-between gap-3">
                            <div>
                                <p class="text-xs text-muted">Recommended Solution</p>
                                <h2 class="mt-1 font-display text-xl font-bold text-ink dark:text-white">{{ $preview['solution_name'] }}</h2>
                            </div>
                            <span class="inline-flex rounded-full px-3 py-1 text-xs font-semibold {{ $preview['solution_type']->badgeClasses() }}">
                                {{ $preview['solution_type']->label() }}
                            </span>
                        </div>

                        <p class="rounded-button bg-surface p-3.5 text-sm text-ink dark:bg-night-800 dark:text-white">
                            {{ $preview['reasoning'] }}
                        </p>

                        <!-- Confidence & Feasibility Bars -->
                        <div class="grid gap-4 sm:grid-cols-2">
                            <div>
                                <div class="flex justify-between text-xs font-medium">
                                    <span>Confidence Score</span>
                                    <span class="font-display font-bold">{{ $preview['confidence'] }}%</span>
                                </div>
                                <div class="mt-1 h-2.5 w-full overflow-hidden rounded-full bg-surface dark:bg-night-800">
                                    <div class="h-full rounded-full bg-power-600" style="width: {{ $preview['confidence'] }}%"></div>
                                </div>
                            </div>
                            <div>
                                <div class="flex justify-between text-xs font-medium">
                                    <span>Feasibility Score</span>
                                    <span class="font-display font-bold">{{ $preview['feasibility'] }}%</span>
                                </div>
                                <div class="mt-1 h-2.5 w-full overflow-hidden rounded-full bg-surface dark:bg-night-800">
                                    <div class="h-full rounded-full bg-sun-500" style="width: {{ $preview['feasibility'] }}%"></div>
                                </div>
                            </div>
                        </div>

                        <!-- Sizing -->
                        <div class="grid gap-3 sm:grid-cols-4">
                            <x-stat label="System Size" :value="$preview['system_size_kw'] !== null ? number_format($preview['system_size_kw'], 1) . ' kW' : '0.3 kW/HH'" accent="power" />
                            <x-stat label="Battery" :value="$preview['battery_kwh'] !== null ? number_format($preview['battery_kwh'], 1) . ' kWh' : 'SHS Pack'" accent="sky" />
                            <x-stat label="550W Panels" :value="$preview['panel_count'] !== null ? number_format($preview['panel_count']) : 'Per Kit'" accent="sun" />
                            <x-stat label="Beneficiaries" :value="number_format($preview['beneficiaries'])" accent="success" />
                        </div>

                        <!-- Alternative -->
                        <div class="rounded-button border border-border bg-surface p-3.5 text-xs dark:border-night-700 dark:bg-night-800">
                            <p class="font-semibold text-ink dark:text-white">2nd-Best Alternative: {{ $preview['alternative_solution_type']->label() }}</p>
                            <p class="mt-1 text-muted">{{ $preview['alternative_reason'] }}</p>
                        </div>

                        <!-- Optional Analyst Override -->
                        <div class="space-y-3 border-t border-border pt-4 dark:border-night-800">
                            <x-select label="Optional Analyst Solution Override" name="override_solution_type" wire:model.live="override_solution_type">
                                <option value="">Keep Engine Recommendation</option>
                                @foreach($solutionTypes as $type)
                                    <option value="{{ $type->value }}">{{ $type->label() }}</option>
                                @endforeach
                            </x-select>

                            @if($override_solution_type !== '')
                                <x-textarea label="Override Reason (Required) *" name="override_reason" wire:model="override_reason" placeholder="Document why you are overriding the engine recommendation..." required />
                            @endif
                        </div>

                        <div class="flex justify-end">
                            <x-button type="button" variant="accent" wire:click="confirm" wire:loading.attr="disabled">
                                Generate Recommendation + Cost Estimate
                            </x-button>
                        </div>
                    </div>
                </x-card>
            @else
                <x-empty-state
                    title="Select an Assessment to Preview"
                    description="Choose a calculated or approved community energy assessment on the left to evaluate system sizing and CAPEX."
                />
            @endif
        </div>
    </div>
</div>
