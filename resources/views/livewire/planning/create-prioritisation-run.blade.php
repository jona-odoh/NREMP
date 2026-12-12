<div class="space-y-6">
    <x-page-header
        title="New Prioritisation Run"
        subtitle="Configure scoring criteria weights and scope to rank eligible communities."
    />

    <form wire:submit="submit" class="space-y-6">
        <div class="grid grid-cols-1 gap-6 lg:grid-cols-3">
            <x-card class="lg:col-span-2 space-y-5">
                <h2 class="font-display text-lg font-semibold text-ink dark:text-white">Run Configuration</h2>

                <div>
                    <label class="mb-1 block text-sm font-medium text-ink dark:text-white">Run Name</label>
                    <x-input type="text" wire:model="name" required />
                    @error('name') <p class="mt-1 text-xs text-danger">{{ $message }}</p> @enderror
                </div>

                <div class="grid grid-cols-1 gap-4 sm:grid-cols-3">
                    <div>
                        <label class="mb-1 block text-sm font-medium text-ink dark:text-white">Scope</label>
                        <x-select wire:model.live="scope">
                            <option value="state">State</option>
                            <option value="lga">LGA</option>
                            @if($isSuperAdmin && $currentTenant === null)
                                <option value="national">National (Federal)</option>
                            @endif
                        </x-select>
                    </div>

                    @if($scope !== 'national')
                        <div>
                            <label class="mb-1 block text-sm font-medium text-ink dark:text-white">State</label>
                            <x-select wire:model.live="stateId">
                                <option value="">Select State</option>
                                @foreach($states as $st)
                                    <option value="{{ $st->id }}">{{ $st->name }}</option>
                                @endforeach
                            </x-select>
                        </div>
                    @endif

                    @if($scope === 'lga')
                        <div>
                            <label class="mb-1 block text-sm font-medium text-ink dark:text-white">LGA</label>
                            <x-select wire:model.live="lgaId">
                                <option value="">Select LGA</option>
                                @foreach($lgas as $lga)
                                    <option value="{{ $lga->id }}">{{ $lga->name }}</option>
                                @endforeach
                            </x-select>
                        </div>
                    @endif
                </div>

                <div class="border-t border-border pt-4 space-y-4">
                    <div class="flex items-center justify-between">
                        <h3 class="font-display text-base font-semibold text-ink dark:text-white">
                            Criteria Weights (Must Sum to 100%)
                            <x-info-tooltip text="Must sum to 100 — higher weight = more influence on ranking." label="Weights help" />
                        </h3>
                        <span class="font-display text-sm font-bold {{ $this->weightSum === 100 ? 'text-power-700' : 'text-danger' }}">
                            Total: {{ $this->weightSum }}%
                        </span>
                    </div>
                    @error('weights') <p class="text-xs text-danger">{{ $message }}</p> @enderror

                    <div class="space-y-3">
                        @foreach([
                            ['prop' => 'weightNeed', 'label' => 'Need (FRD Score)', 'val' => $weightNeed],
                            ['prop' => 'weightPopulation', 'label' => 'Population / Households', 'val' => $weightPopulation],
                            ['prop' => 'weightInstitutions', 'label' => 'Institutions (Schools, Health, Water, Market)', 'val' => $weightInstitutions],
                            ['prop' => 'weightCostEffectiveness', 'label' => 'Cost-Effectiveness (Inverse Cost/HH)', 'val' => $weightCostEffectiveness],
                            ['prop' => 'weightFeasibility', 'label' => 'Technical & Security Feasibility', 'val' => $weightFeasibility],
                        ] as $slider)
                            <div>
                                <div class="flex justify-between text-xs font-medium">
                                    <span class="text-ink dark:text-white">{{ $slider['label'] }}</span>
                                    <span class="font-display font-semibold text-power-800 dark:text-power-100">{{ $slider['val'] }}%</span>
                                </div>
                                <input type="range" min="0" max="100" step="1" wire:model.live="{{ $slider['prop'] }}"
                                       class="mt-1 w-full accent-power-800" />
                            </div>
                        @endforeach
                    </div>
                </div>

                @if($scope === 'national' && $isSuperAdmin)
                    <div class="rounded-card border border-sun-500/40 bg-sun-50 p-4 space-y-3 dark:bg-night-800">
                        <label class="flex items-center gap-3 text-sm font-medium text-ink dark:text-white">
                            <input type="checkbox" wire:model.live="equityModifierEnabled" class="rounded border-border text-power-800 focus:ring-power-600" />
                            <span>
                                Enable National Equity Modifier (boost lowest-electrification quartile States)
                                <x-info-tooltip text="Adds +5 points to lowest-electrification States in national runs only." label="Equity modifier help" />
                            </span>
                        </label>
                        @if($equityModifierEnabled)
                            <div>
                                <div class="flex justify-between text-xs font-medium">
                                    <span>Equity Boost Points (0–10)</span>
                                    <span class="font-display font-semibold">+{{ number_format($equityBoostValue, 1) }} pts</span>
                                </div>
                                <input type="range" min="0" max="10" step="0.5" wire:model.live="equityBoostValue" class="mt-1 w-full accent-sun-500" />
                            </div>
                        @endif
                    </div>
                @endif

                <div>
                    <label class="mb-1 block text-sm font-medium text-ink dark:text-white">Notes (Optional)</label>
                    <x-textarea wire:model="notes" rows="3" placeholder="Policy rationale or planning cycle notes..." />
                </div>
            </x-card>

            <div class="space-y-4">
                <x-card class="space-y-4">
                    <h3 class="font-display text-base font-semibold text-ink dark:text-white">Run Preview</h3>
                    <div class="rounded-card bg-power-50 p-4 dark:bg-night-800">
                        <p class="text-xs uppercase tracking-wider text-muted">Eligible Communities</p>
                        <p class="mt-1 font-display text-3xl font-bold text-power-800 dark:text-power-100">
                            {{ number_format($eligibleCount) }}
                        </p>
                        <p class="mt-1 text-xs text-muted">
                            Communities with active assessment, recommendation, and cost estimate in this scope.
                        </p>
                    </div>

                    <button type="submit"
                            @disabled($this->weightSum !== 100)
                            class="w-full rounded-button bg-power-800 px-4 py-2.5 text-sm font-semibold text-white hover:bg-power-700 disabled:opacity-50 transition-colors">
                        <span wire:loading.remove wire:target="submit">Run Prioritisation</span>
                        <span wire:loading wire:target="submit">Processing...</span>
                    </button>
                </x-card>
            </div>
        </div>
    </form>
</div>
