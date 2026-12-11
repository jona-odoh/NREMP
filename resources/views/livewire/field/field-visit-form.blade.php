<div x-data="{
         tenantSlug: '{{ $tenant?->slug ?? 'national' }}',
         userId: {{ auth()->id() ?? 0 }},
         draftUuid: '{{ $draftKey }}',
         lastSavedLabel: '',
         saveTimer: null,
         persistLocal() {
             if (!window.rempFieldDrafts) return;
             window.rempFieldDrafts.saveLocalDraft(this.tenantSlug, this.userId, this.draftUuid, {
                 tenant_id: {{ $tenant?->id ?? 'null' }},
                 state_id: $wire.state_id,
                 community_id: $wire.community_id,
                 public_report_id: $wire.public_report_id,
                 payload: {
                     state_id: $wire.state_id,
                     lga_id: $wire.lga_id,
                     ward_id: $wire.ward_id,
                     community_id: $wire.community_id,
                     visit_date: $wire.visit_date,
                     households_counted: $wire.households_counted,
                     notes: $wire.notes,
                 }
             });
             this.lastSavedLabel = 'Draft saved locally at ' + new Date().toLocaleTimeString();
             if (navigator.onLine) {
                 $wire.autoSaveDraft();
             }
         }
     }"
     x-init="saveTimer = setInterval(() => persistLocal(), 30000)"
     @input.debounce.2000ms="persistLocal()">
    <x-page-header
        :title="$visit ? 'Edit Field Visit' : 'New Field Visit'"
        subtitle="Record on-site community verification data. Drafts auto-save locally every 30 seconds for offline resilience."
    >
        <x-slot:actions>
            <span x-show="lastSavedLabel" x-text="lastSavedLabel" style="display: none;" class="text-xs font-medium text-muted"></span>
            @if($tenant)
                <x-button variant="secondary" :href="route('tenant.path.field.visits', ['tenantSlug' => $tenant->slug])">
                    Back to Visits
                </x-button>
            @endif
        </x-slot:actions>
    </x-page-header>

    <!-- 2-Step Indicator -->
    <ol class="mb-6 grid grid-cols-2 gap-3 max-w-3xl">
        <li class="rounded-card px-4 py-3 text-sm font-semibold {{ $step === 1 ? 'bg-power-800 text-white' : 'bg-sun-500 text-night-900' }}">
            1. Where &amp; When
        </li>
        <li class="rounded-card px-4 py-3 text-sm font-semibold {{ $step === 2 ? 'bg-power-800 text-white' : 'border border-border bg-surface text-muted dark:border-night-700 dark:bg-night-900' }}">
            2. Field Findings
        </li>
    </ol>

    <x-card class="max-w-3xl">
        <div class="space-y-6">
            @if($step === 1)
                <!-- Optional Public Report Link -->
                <div class="rounded-card border border-border bg-surface p-4 dark:border-night-700 dark:bg-night-800">
                    <p class="text-xs font-semibold uppercase tracking-wider text-muted">Optional: Link Existing Public Report</p>
                    <div class="mt-2 flex gap-2">
                        <div class="flex-1">
                            <x-input name="reportSearchCode" wire:model="reportSearchCode" placeholder="Enter tracking code (e.g. NG-KG-2026-000001)" />
                        </div>
                        <x-button type="button" variant="secondary" wire:click="linkReportByCode">Auto-Fill</x-button>
                    </div>
                    @if($linkedReportSummary)
                        <p class="mt-2 text-xs font-semibold text-power-700 dark:text-power-100">{{ $linkedReportSummary }}</p>
                    @endif
                </div>

                <!-- Geography -->
                <div class="grid gap-4 sm:grid-cols-2">
                    <x-select label="State *" name="state_id" wire:model.live="state_id" required>
                        <option value="">Select State...</option>
                        @foreach($states as $state)
                            <option value="{{ $state->id }}">{{ $state->name }}</option>
                        @endforeach
                    </x-select>

                    <x-select label="Assigned LGA *" name="lga_id" wire:model.live="lga_id" :disabled="!$state_id" required>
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
                        @foreach($communities as $community)
                            <option value="{{ $community->id }}">{{ $community->name }}</option>
                        @endforeach
                    </x-select>
                </div>

                <div class="grid gap-4 sm:grid-cols-2"
                     x-data="{
                         locating: false,
                         gpsMessage: '',
                         capture() {
                             if (!navigator.geolocation) {
                                 this.gpsMessage = 'Geolocation unavailable on this device.';
                                 return;
                             }
                             this.locating = true;
                             navigator.geolocation.getCurrentPosition(
                                 (pos) => {
                                     $wire.captureGps(pos.coords.latitude, pos.coords.longitude, Math.round(pos.coords.accuracy || 0));
                                     this.locating = false;
                                     this.gpsMessage = `Captured: ${pos.coords.latitude.toFixed(5)}, ${pos.coords.longitude.toFixed(5)} (±${Math.round(pos.coords.accuracy || 0)}m)`;
                                 },
                                 () => {
                                     this.locating = false;
                                     this.gpsMessage = 'Location permission denied.';
                                 },
                                 { enableHighAccuracy: true, timeout: 10000 }
                             );
                         }
                     }">
                    <x-input label="Visit Date *" name="visit_date" type="date" wire:model="visit_date" max="{{ now()->toDateString() }}" required />

                    <div class="flex flex-col justify-end space-y-1.5">
                        <x-button type="button" variant="secondary" @click="capture()">
                            <span x-show="!locating">Capture GPS Location</span>
                            <span x-show="locating" style="display: none;">Capturing...</span>
                        </x-button>
                        <p x-show="gpsMessage" x-text="gpsMessage" style="display: none;" class="text-xs text-power-700 dark:text-power-100"></p>
                    </div>
                </div>
            @endif

            @if($step === 2)
                <div class="grid gap-4 sm:grid-cols-2">
                    <x-input label="Households Counted" name="households_counted" type="number" min="0" wire:model="households_counted" />

                    <x-select label="Settlement Density *" name="settlement_density" wire:model="settlement_density" required>
                        @foreach($densities as $d)
                            <option value="{{ $d->value }}">{{ $d->label() }}</option>
                        @endforeach
                    </x-select>

                    <x-select label="Terrain *" name="terrain" wire:model="terrain" required>
                        @foreach($terrains as $t)
                            <option value="{{ $t->value }}">{{ $t->label() }}</option>
                        @endforeach
                    </x-select>

                    <x-select label="Access Road *" name="access_road" wire:model="access_road" required>
                        @foreach($accessRoads as $road)
                            <option value="{{ $road->value }}">{{ $road->label() }}</option>
                        @endforeach
                    </x-select>
                </div>

                <div>
                    <span class="block text-sm font-medium text-ink dark:text-white/90">Verified Public Facilities</span>
                    <div class="mt-2 grid grid-cols-2 gap-3 sm:grid-cols-4">
                        <label class="flex items-center gap-2 rounded-button border border-border bg-surface px-3 py-2 text-xs dark:border-night-700 dark:bg-night-800">
                            <input type="checkbox" wire:model="has_school_verified" class="rounded border-border text-power-800">
                            <span>School</span>
                        </label>
                        <label class="flex items-center gap-2 rounded-button border border-border bg-surface px-3 py-2 text-xs dark:border-night-700 dark:bg-night-800">
                            <input type="checkbox" wire:model="has_health_centre_verified" class="rounded border-border text-power-800">
                            <span>Health Centre</span>
                        </label>
                        <label class="flex items-center gap-2 rounded-button border border-border bg-surface px-3 py-2 text-xs dark:border-night-700 dark:bg-night-800">
                            <input type="checkbox" wire:model="has_water_pump_verified" class="rounded border-border text-power-800">
                            <span>Water Pump</span>
                        </label>
                        <label class="flex items-center gap-2 rounded-button border border-border bg-surface px-3 py-2 text-xs dark:border-night-700 dark:bg-night-800">
                            <input type="checkbox" wire:model="has_market_verified" class="rounded border-border text-power-800">
                            <span>Market</span>
                        </label>
                    </div>
                </div>

                <div class="grid gap-4 sm:grid-cols-2">
                    <label class="flex items-center gap-2.5 text-sm font-medium text-ink dark:text-white/90">
                        <input type="checkbox" wire:model.live="has_grid_nearby" class="rounded border-border text-power-800">
                        <span>Existing National Grid Nearby</span>
                    </label>

                    @if($has_grid_nearby)
                        <x-input label="Distance to Nearest Grid (km)" name="grid_distance_km" type="number" step="0.1" min="0" wire:model="grid_distance_km" />
                    @endif
                </div>

                <div class="grid gap-4 sm:grid-cols-2">
                    <x-select label="Security Status *" name="security_status" wire:model.live="security_status" required>
                        @foreach($securityStatuses as $sec)
                            <option value="{{ $sec->value }}">{{ $sec->label() }}</option>
                        @endforeach
                    </x-select>

                    @if($security_status !== 'safe')
                        <x-input label="Security Note (Required) *" name="security_note" wire:model="security_note" placeholder="Specify caution or restriction details..." required />
                    @endif
                </div>

                <x-textarea label="Field Observation Notes" name="notes" wire:model="notes" rows="4" />

                <div class="space-y-2">
                    <label class="block text-sm font-medium text-ink dark:text-white/90">Evidence Photos (up to 5, max 2MB each)</label>
                    <input type="file" wire:model="newPhotos" multiple accept="image/jpeg,image/png" class="block w-full rounded-button border border-border bg-card px-3 py-2 text-xs dark:border-night-700 dark:bg-night-800">
                    @error('newPhotos.*')
                        <p class="text-xs font-medium text-danger">{{ $message }}</p>
                    @enderror
                </div>

                @if($visit && $visit->visit_status->value === 'verified')
                    <x-textarea label="State Admin Post-Verification Audit Note *" name="audit_note" wire:model="audit_note" placeholder="Explain reason for editing a verified field visit..." required />
                @endif
            @endif

            <!-- Navigation & Submit -->
            <div class="flex flex-wrap items-center justify-between gap-3 border-t border-border pt-5 dark:border-night-800">
                <div>
                    @if($step === 2)
                        <x-button type="button" variant="secondary" wire:click="previousStep">Previous Step</x-button>
                    @endif
                </div>
                <div class="flex flex-wrap gap-3">
                    @if($step === 1)
                        <x-button type="button" wire:click="nextStep">Continue to Field Findings</x-button>
                    @else
                        <x-button type="button" variant="secondary" wire:click="saveDraft" wire:loading.attr="disabled">
                            Save as Draft
                        </x-button>
                        <x-button type="button" variant="accent" wire:click="submitVisit" wire:loading.attr="disabled">
                            Submit for Verification
                        </x-button>
                    @endif
                </div>
            </div>
        </div>
    </x-card>
</div>
