<div>
    <x-page-header
        title="New Energy Needs Assessment"
        subtitle="Configure community households, household appliances, and institutional loads to compute diversified demand and FRD score."
    >
        <x-slot:actions>
            @if($tenant)
                <x-button variant="secondary" :href="route('tenant.path.assessments.index', ['tenantSlug' => $tenant->slug])">
                    Back to Assessments
                </x-button>
            @endif
        </x-slot:actions>
    </x-page-header>

    <!-- 4-Step Indicator -->
    <ol class="mb-6 grid grid-cols-2 gap-3 sm:grid-cols-4">
        @foreach([1 => 'Community', 2 => 'Appliances', 3 => 'Institutions', 4 => 'Review & Calculate'] as $num => $label)
            <li class="rounded-card px-4 py-3 text-xs font-semibold sm:text-sm
                {{ $step === $num ? 'bg-power-800 text-white' : ($step > $num ? 'bg-sun-500 text-night-900' : 'border border-border bg-surface text-muted dark:border-night-700 dark:bg-night-900') }}">
                {{ $num }}. {{ $label }}
            </li>
        @endforeach
    </ol>

    <x-card>
        <div class="space-y-6">
            {{-- STEP 1: COMMUNITY --}}
            @if($step === 1)
                <div class="rounded-card border border-border bg-surface p-4 dark:border-night-700 dark:bg-night-800">
                    <p class="text-xs font-semibold uppercase tracking-wider text-muted">Optional: Auto-Fill from Verified Report / Field Visit</p>
                    <div class="mt-2 flex gap-2">
                        <div class="flex-1">
                            <x-input name="trackingSearch" wire:model="trackingSearch" placeholder="Enter tracking code (e.g. NG-KG-2026-000001)" />
                        </div>
                        <x-button type="button" variant="secondary" wire:click="linkReportByTrackingCode">Auto-Fill</x-button>
                    </div>
                </div>

                <div class="grid gap-4 sm:grid-cols-2">
                    <x-select label="State *" name="state_id" wire:model.live="state_id" required>
                        <option value="">Select State...</option>
                        @foreach($states as $st)
                            <option value="{{ $st->id }}">{{ $st->name }}</option>
                        @endforeach
                    </x-select>
                    <x-select label="LGA *" name="lga_id" wire:model.live="lga_id" :disabled="!$state_id" required>
                        <option value="">Select LGA...</option>
                        @foreach($lgas as $lga)
                            <option value="{{ $lga->id }}">{{ $lga->name }}</option>
                        @endforeach
                    </x-select>
                    <x-select label="Ward" name="ward_id" wire:model.live="ward_id" :disabled="!$lga_id">
                        <option value="">Select Ward...</option>
                        @foreach($wards as $ward)
                            <option value="{{ $ward->id }}">{{ $ward->name }}</option>
                        @endforeach
                    </x-select>
                    <x-select label="Community *" name="community_id" wire:model.live="community_id" :disabled="!$lga_id" required>
                        <option value="">Select Community...</option>
                        @foreach($communities as $c)
                            <option value="{{ $c->id }}">{{ $c->name }}</option>
                        @endforeach
                    </x-select>
                    <x-input label="Households *" name="households" type="number" min="1" wire:model.live="households" required />
                    <x-select label="Settlement Density *" name="settlement_density" wire:model.live="settlement_density">
                        <option value="dense">Dense</option>
                        <option value="clustered">Clustered</option>
                        <option value="dispersed">Dispersed</option>
                        <option value="riverside">Riverside</option>
                    </x-select>
                </div>
            @endif

            {{-- STEP 2: APPLIANCES --}}
            @if($step === 2)
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <p class="text-sm text-muted">
                        Per-household connected load:
                        <span class="font-display font-bold text-ink dark:text-white">{{ number_format($preview['household_connected_load_watts']) }} W</span>
                        &middot; Total connected:
                        <span class="font-display font-bold text-power-800 dark:text-sun-400">{{ number_format($preview['total_connected_load_kw'], 2) }} kW</span>
                    </p>
                    <x-button type="button" size="sm" variant="secondary" wire:click="loadLibraryDefaults">Reset to Defaults</x-button>
                </div>

                @error('appliances')
                    <p class="text-xs font-medium text-danger">{{ $message }}</p>
                @enderror

                <x-table>
                    <x-slot:head>
                        <tr>
                            <th class="px-4 py-3 w-12">Use</th>
                            <th class="px-4 py-3">Appliance</th>
                            <th class="px-4 py-3">Wattage (W)</th>
                            <th class="px-4 py-3">Qty / HH</th>
                            <th class="px-4 py-3">Hours / Day</th>
                        </tr>
                    </x-slot:head>
                    @foreach($appliances as $idx => $app)
                        <tr>
                            <td class="px-4 py-2.5">
                                <input type="checkbox" wire:model.live="appliances.{{ $idx }}.selected" class="rounded border-border text-power-800">
                            </td>
                            <td class="px-4 py-2.5 font-medium text-ink dark:text-white">{{ $app['name'] }}</td>
                            <td class="px-4 py-2.5 font-display text-sm">{{ $app['wattage'] }} W</td>
                            <td class="px-4 py-2.5">
                                <input type="number" min="1" max="100" wire:model.live="appliances.{{ $idx }}.quantity_per_household" class="w-20 rounded-button border border-border bg-card px-2 py-1 text-xs dark:border-night-700 dark:bg-night-800">
                            </td>
                            <td class="px-4 py-2.5">
                                <input type="number" step="0.5" min="0" max="24" wire:model.live="appliances.{{ $idx }}.hours_per_day" class="w-20 rounded-button border border-border bg-card px-2 py-1 text-xs dark:border-night-700 dark:bg-night-800">
                            </td>
                        </tr>
                    @endforeach
                </x-table>

                <!-- Add Custom Appliance -->
                <div class="rounded-card border border-border bg-surface p-4 dark:border-night-700 dark:bg-night-800">
                    <p class="text-xs font-semibold uppercase tracking-wider text-muted">Add Custom Appliance (This Assessment Only)</p>
                    <div class="mt-3 grid gap-3 sm:grid-cols-5">
                        <div class="sm:col-span-2">
                            <x-input label="Name" name="customName" wire:model="customName" placeholder="e.g. Tailoring Machine" />
                        </div>
                        <x-input label="Watts" name="customWattage" type="number" wire:model="customWattage" />
                        <x-input label="Qty/HH" name="customQty" type="number" wire:model="customQty" />
                        <div class="flex items-end">
                            <x-button type="button" variant="secondary" class="w-full" wire:click="addCustomAppliance">Add</x-button>
                        </div>
                    </div>
                </div>
            @endif

            {{-- STEP 3: INSTITUTIONS --}}
            @if($step === 3)
                <div class="flex items-center justify-between">
                    <p class="text-sm text-muted">Add schools, health centres, water pumps, or markets separately from household load.</p>
                    <x-button type="button" size="sm" variant="secondary" wire:click="addInstitution">Add Institution</x-button>
                </div>

                @foreach($institutions as $idx => $inst)
                    <div class="grid gap-3 rounded-card border border-border bg-surface p-4 sm:grid-cols-6 dark:border-night-700 dark:bg-night-800">
                        <x-select label="Type" name="institutions.{{ $idx }}.institution_type" wire:model.live="institutions.{{ $idx }}.institution_type">
                            @foreach($institutionTypes as $t)
                                <option value="{{ $t->value }}">{{ $t->label() }}</option>
                            @endforeach
                        </x-select>
                        <x-input label="Name" name="institutions.{{ $idx }}.name" wire:model="institutions.{{ $idx }}.name" placeholder="Facility name" />
                        <x-input label="Qty" name="institutions.{{ $idx }}.quantity" type="number" min="1" wire:model.live="institutions.{{ $idx }}.quantity" />
                        <x-input label="Load (kW)" name="institutions.{{ $idx }}.load_kw" type="number" step="0.1" min="0" wire:model.live="institutions.{{ $idx }}.load_kw" />
                        <x-input label="Daily kWh" name="institutions.{{ $idx }}.daily_energy_kwh" type="number" step="0.1" min="0" wire:model.live="institutions.{{ $idx }}.daily_energy_kwh" />
                        <div class="flex items-end">
                            <x-button type="button" size="sm" variant="danger" wire:click="removeInstitution({{ $idx }})">Remove</x-button>
                        </div>
                    </div>
                @endforeach
            @endif

            {{-- STEP 4: REVIEW & CALCULATE --}}
            @if($step === 4)
                <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
                    <x-stat label="Connected Load" :value="number_format($preview['total_connected_load_kw'], 2) . ' kW'" accent="power" />
                    <x-stat label="Diversified Demand" :value="number_format($preview['diversified_demand_kw'], 2) . ' kW'" :helper="'CF ' . $preview['coincidence_factor_used'] . ' (' . $settlement_density . ')'" accent="sky" />
                    <x-stat label="Total Demand (+Loss)" :value="number_format($preview['total_demand_kw'], 2) . ' kW'" :helper="'Loss ' . ($preview['distribution_loss_margin_used'] * 100) . '%'" accent="sun" />
                    <x-stat label="Daily Energy" :value="number_format($preview['daily_energy_kwh'], 1) . ' kWh'" :helper="number_format($preview['yearly_energy_kwh'], 1) . ' kWh/yr'" accent="success" />
                </div>

                <div class="rounded-card border border-border bg-surface p-4 text-xs text-muted dark:border-night-700 dark:bg-night-800">
                    <p class="font-semibold text-ink dark:text-white">Parameters Snapshot (Frozen on Calculation)</p>
                    <p class="mt-1">
                        Solar PSH: <span class="font-display font-semibold text-ink dark:text-white">{{ $preview['solar_psh_used'] }} hrs</span> &middot;
                        Loss Margin: <span class="font-display font-semibold text-ink dark:text-white">{{ $preview['distribution_loss_margin_used'] * 100 }}%</span> &middot;
                        Coincidence Factor: <span class="font-display font-semibold text-ink dark:text-white">{{ $preview['coincidence_factor_used'] }}</span>
                        @if($tenant)
                            &middot; <a href="{{ route('tenant.path.settings.parameters', ['tenantSlug' => $tenant->slug]) }}" class="underline text-power-700 dark:text-sun-400">Configure Parameters</a>
                        @endif
                    </p>
                </div>

                <x-textarea label="Assessment Notes" name="notes" wire:model="notes" rows="3" />
            @endif

            <!-- Navigation -->
            <div class="flex items-center justify-between border-t border-border pt-5 dark:border-night-800">
                <div>
                    @if($step > 1)
                        <x-button type="button" variant="secondary" wire:click="previousStep">Previous</x-button>
                    @endif
                </div>
                <div class="flex gap-3">
                    @if($step < 4)
                        <x-button type="button" wire:click="nextStep">Continue</x-button>
                    @else
                        <x-button type="button" variant="secondary" wire:click="saveDraft">Save as Draft</x-button>
                        <x-button type="button" variant="accent" wire:click="calculateAndSave">Calculate &amp; Save</x-button>
                    @endif
                </div>
            </div>
        </div>
    </x-card>
</div>
