<div>
    <!-- Hero -->
    <section class="relative overflow-hidden bg-night-900 text-white">
        <div class="pointer-events-none absolute inset-0 bg-gradient-to-br from-night-950 via-night-900 to-sun-600/20"></div>
        <div class="relative mx-auto max-w-5xl px-4 py-12 sm:px-6 lg:px-8">
            <x-badge variant="sun" class="mb-3">
                {{ $activeTenant ? $activeTenant->name : 'National Public Reporting Portal' }}
            </x-badge>
            <h1 class="font-display text-2xl font-bold tracking-tight text-white sm:text-4xl">
                Report Power Need in Your Community
            </h1>
            <p class="mt-3 max-w-2xl text-sm leading-relaxed text-white/80 sm:text-base">
                Submit verified local electricity challenges directly to federal and state rural electrification planners. No login required.
            </p>
            <div class="mt-6 flex flex-wrap gap-3">
                <x-button variant="accent" href="#report-form-card">Start Report</x-button>
                <x-button variant="secondary" :href="$isPathTenant && $tenantSlug ? route('tenant.path.track', ['tenantSlug' => $tenantSlug]) : route('public.track')">
                    Track Existing Report
                </x-button>
            </div>
        </div>
    </section>

    <!-- Multi-Step Form -->
    <section id="report-form-card" class="mx-auto max-w-3xl px-4 py-10 sm:px-6 lg:px-8">
        <!-- Step Indicator -->
        <nav aria-label="Report progress" class="mb-6">
            <ol class="grid grid-cols-3 gap-3">
                @php
                    $steps = [
                        1 => 'Where',
                        2 => 'Power',
                        3 => 'Community',
                    ];
                @endphp
                @foreach($steps as $num => $label)
                    @php
                        $isActive = $step === $num;
                        $isDone = $step > $num;
                    @endphp
                    <li aria-current="{{ $isActive ? 'step' : 'false' }}"
                        class="flex items-center gap-2.5 rounded-card px-3 py-3 text-xs font-semibold transition-colors sm:px-4 sm:text-sm
                            {{ $isActive ? 'bg-power-800 text-white shadow-card' : ($isDone ? 'bg-sun-500 text-night-900' : 'border border-border bg-surface text-muted dark:border-night-700 dark:bg-night-900') }}">
                        <span class="flex h-6 w-6 shrink-0 items-center justify-center rounded-full font-display text-xs
                            {{ $isActive ? 'bg-white/20 text-white' : ($isDone ? 'bg-night-900/15 text-night-900' : 'bg-card text-muted dark:bg-night-800') }}">
                            {{ $num }}
                        </span>
                        <span class="truncate">{{ $num }}. {{ $label }}</span>
                    </li>
                @endforeach
            </ol>
        </nav>

        <x-card>
            <form wire:submit="submit" class="space-y-6" novalidate>
                {{-- STEP 1: WHERE --}}
                @if($step === 1)
                    <div class="space-y-5"
                         x-data="{
                             gpsLoading: false,
                             gpsStatus: '',
                             gpsError: '',
                             captureLocation() {
                                 this.gpsError = '';
                                 this.gpsStatus = '';
                                 if (!navigator.geolocation) {
                                     this.gpsError = 'GPS is not supported on this browser. Please select your location manually.';
                                     return;
                                 }
                                 this.gpsLoading = true;
                                 navigator.geolocation.getCurrentPosition(
                                     (pos) => {
                                         const lat = pos.coords.latitude;
                                         const lng = pos.coords.longitude;
                                         const acc = Math.round(pos.coords.accuracy || 0);
                                         const suggested = window.rempGeography ? window.rempGeography.suggestStateFromCoords(lat, lng) : null;
                                         $wire.applyGpsLocation(lat, lng, acc, suggested ? suggested.code : null);
                                         this.gpsLoading = false;
                                         this.gpsStatus = suggested
                                             ? `Location captured (${lat.toFixed(4)}, ${lng.toFixed(4)}). Suggested state: ${suggested.name}.`
                                             : `Coordinates captured (${lat.toFixed(4)}, ${lng.toFixed(4)}).`;
                                     },
                                     () => {
                                         this.gpsLoading = false;
                                         this.gpsError = 'Location permission was declined or unavailable. You can still submit using manual selection below.';
                                     },
                                     { enableHighAccuracy: true, timeout: 10000 }
                                 );
                             }
                         }">
                        <div class="flex flex-col gap-3 rounded-card border border-border bg-surface p-4 dark:border-night-700 dark:bg-night-800 sm:flex-row sm:items-center sm:justify-between">
                            <div>
                                <p class="text-sm font-semibold text-ink dark:text-white">Optional GPS Coordinates</p>
                                <p class="text-xs text-muted">Helps engineers pinpoint your community. Submission is never blocked if declined.</p>
                            </div>
                            <button type="button"
                                    @click="captureLocation()"
                                    :disabled="gpsLoading"
                                    class="inline-flex shrink-0 items-center justify-center rounded-button bg-power-800 px-4 py-2 text-xs font-semibold text-white hover:bg-power-700 disabled:opacity-50 transition-colors">
                                <span x-show="!gpsLoading">Use my location</span>
                                <span x-show="gpsLoading" style="display: none;">Locating...</span>
                            </button>
                        </div>

                        <p x-show="gpsStatus" x-text="gpsStatus" style="display: none;" class="rounded-button bg-power-50 px-3 py-2 text-xs font-medium text-power-800 dark:bg-power-900/40 dark:text-power-100"></p>
                        <p x-show="gpsError" x-text="gpsError" style="display: none;" class="rounded-button bg-sun-50 px-3 py-2 text-xs font-medium text-earth-700 dark:bg-sun-600/20 dark:text-sun-400"></p>
                        @if($gpsSuggestionMessage)
                            <p class="rounded-button bg-power-50 px-3 py-2 text-xs font-medium text-power-800 dark:bg-power-900/40 dark:text-power-100">
                                {{ $gpsSuggestionMessage }}
                            </p>
                        @endif

                        <input type="hidden" wire:model="latitude" name="latitude">
                        <input type="hidden" wire:model="longitude" name="longitude">
                        <input type="hidden" wire:model="location_accuracy_m" name="location_accuracy_m">

                        <div class="grid gap-4 sm:grid-cols-2">
                            <div>
                                <x-select label="State *" name="state_id" wire:model.live="state_id" required>
                                    <option value="">Select State...</option>
                                    @foreach($states as $state)
                                        <option value="{{ $state['id'] }}">{{ $state['name'] }} ({{ $state['code'] }})</option>
                                    @endforeach
                                </x-select>
                            </div>

                            <div>
                                <x-select label="Local Government Area (LGA) *" name="lga_id" wire:model.live="lga_id" :disabled="!$state_id" required>
                                    <option value="">{{ $state_id ? 'Select LGA...' : 'Select a State first' }}</option>
                                    @foreach($lgas as $lga)
                                        <option value="{{ $lga['id'] }}">{{ $lga['name'] }}</option>
                                    @endforeach
                                </x-select>
                                <p wire:loading wire:target="state_id" class="mt-1 text-xs text-muted">Loading LGAs...</p>
                            </div>

                            <div>
                                <x-select label="Ward" name="ward_id" wire:model.live="ward_id" :disabled="!$lga_id">
                                    <option value="">{{ $lga_id ? 'Select Ward...' : 'Select an LGA first' }}</option>
                                    @foreach($wards as $ward)
                                        <option value="{{ $ward['id'] }}">{{ $ward['name'] }}</option>
                                    @endforeach
                                </x-select>
                                <p wire:loading wire:target="lga_id" class="mt-1 text-xs text-muted">Loading Wards...</p>
                            </div>

                            <div>
                                @if(!$communityNotListed)
                                    <x-select label="Community *" name="community_id" wire:model.live="community_id" :disabled="!$ward_id">
                                        <option value="">{{ $ward_id ? 'Select Community...' : 'Select a Ward first' }}</option>
                                        @foreach($communities as $community)
                                            <option value="{{ $community['id'] }}">{{ $community['name'] }}</option>
                                        @endforeach
                                    </x-select>
                                    <p wire:loading wire:target="ward_id" class="mt-1 text-xs text-muted">Loading Communities...</p>
                                @else
                                    <x-input
                                        label="Community Name *"
                                        name="community_name"
                                        wire:model.live="community_name"
                                        placeholder="Enter your community or village name"
                                        required
                                    />
                                @endif
                            </div>
                        </div>

                        <label class="inline-flex items-center gap-2.5 text-sm font-medium text-ink dark:text-white/90">
                            <input type="checkbox" wire:model.live="communityNotListed" class="h-4 w-4 rounded border-border text-power-800 focus:ring-power-600">
                            <span>My community is not listed</span>
                        </label>
                    </div>
                @endif

                {{-- STEP 2: POWER SITUATION --}}
                @if($step === 2)
                    <div class="space-y-5">
                        <div>
                            <span class="block text-sm font-medium text-ink dark:text-white/90">Does your community currently have electricity?</span>
                            <div class="mt-2 grid grid-cols-2 gap-3">
                                <label class="flex cursor-pointer items-center justify-center rounded-button border px-4 py-3 text-sm font-semibold transition-colors
                                    {{ !$has_electricity ? 'border-power-800 bg-power-50 text-power-800 dark:bg-power-900/40 dark:text-power-100' : 'border-border bg-card text-muted dark:border-night-700 dark:bg-night-800' }}">
                                    <input type="radio" wire:model.live="has_electricity" value="0" class="sr-only">
                                    <span>No Electricity</span>
                                </label>
                                <label class="flex cursor-pointer items-center justify-center rounded-button border px-4 py-3 text-sm font-semibold transition-colors
                                    {{ $has_electricity ? 'border-power-800 bg-power-50 text-power-800 dark:bg-power-900/40 dark:text-power-100' : 'border-border bg-card text-muted dark:border-night-700 dark:bg-night-800' }}">
                                    <input type="radio" wire:model.live="has_electricity" value="1" class="sr-only">
                                    <span>Yes, Partial / Unreliable</span>
                                </label>
                            </div>
                        </div>

                        <div>
                            <span class="block text-sm font-medium text-ink dark:text-white/90">Primary Electricity Source *</span>
                            <div class="mt-2 grid gap-2.5 sm:grid-cols-2">
                                @foreach($electricitySources as $source)
                                    <label class="flex cursor-pointer items-center gap-3 rounded-button border px-3.5 py-2.5 text-sm transition-colors
                                        {{ $electricity_source === $source->value ? 'border-power-800 bg-power-50 font-semibold text-power-800 dark:bg-power-900/40 dark:text-power-100' : 'border-border bg-card text-ink hover:bg-surface dark:border-night-700 dark:bg-night-800 dark:text-white/80' }}">
                                        <input type="radio" wire:model.live="electricity_source" value="{{ $source->value }}" class="text-power-800 focus:ring-power-600">
                                        <span>{{ $source->label() }}</span>
                                    </label>
                                @endforeach
                            </div>
                            @error('electricity_source')
                                <p class="mt-1 text-xs font-medium text-danger">{{ $message }}</p>
                            @enderror
                        </div>

                        <div class="grid gap-4 sm:grid-cols-2">
                            <div class="space-y-1.5">
                                <label for="hours_per_day" class="flex items-center justify-between text-sm font-medium text-ink dark:text-white/90">
                                    <span>Average Hours of Power / Day</span>
                                    <span class="font-display text-base font-bold text-power-800 dark:text-sun-400">{{ $hours_per_day }} hrs</span>
                                </label>
                                <input id="hours_per_day"
                                       type="range"
                                       min="0"
                                       max="24"
                                       wire:model.live="hours_per_day"
                                       class="w-full accent-power-800">
                                <div class="flex justify-between text-[11px] text-muted">
                                    <span>0 hrs</span>
                                    <span>12 hrs</span>
                                    <span>24 hrs</span>
                                </div>
                            </div>

                            <x-select label="Outage Frequency *" name="outage_frequency" wire:model.live="outage_frequency" required>
                                @foreach($outageFrequencies as $freq)
                                    <option value="{{ $freq->value }}">{{ $freq->label() }}</option>
                                @endforeach
                            </x-select>
                        </div>

                        <x-select label="Highest Priority Need *" name="priority_need" wire:model.live="priority_need" required>
                            @foreach($priorityNeeds as $need)
                                <option value="{{ $need->value }}">{{ $need->label() }}</option>
                            @endforeach
                        </x-select>

                        <x-textarea
                            label="Describe the Main Power Challenge *"
                            name="main_challenge"
                            wire:model.live="main_challenge"
                            rows="4"
                            placeholder="Explain how lack of reliable electricity affects households, clinics, schools, or local businesses..."
                            required
                        />
                    </div>
                @endif

                {{-- STEP 3: COMMUNITY & REPORTER --}}
                @if($step === 3)
                    <div class="space-y-5">
                        <div class="grid gap-4 sm:grid-cols-2">
                            <x-input
                                label="Estimated Households Affected"
                                name="households_affected"
                                type="number"
                                min="1"
                                wire:model.live="households_affected"
                                placeholder="e.g. 350"
                            />
                            <x-select label="Your Role in Community *" name="reporter_type" wire:model.live="reporter_type" required>
                                @foreach($reporterTypes as $type)
                                    <option value="{{ $type->value }}">{{ $type->label() }}</option>
                                @endforeach
                            </x-select>
                        </div>

                        <div>
                            <span class="block text-sm font-medium text-ink dark:text-white/90">Public Facilities Present in Community</span>
                            <div class="mt-2 grid grid-cols-2 gap-3 sm:grid-cols-4">
                                <label class="flex cursor-pointer items-center gap-2 rounded-button border border-border bg-surface px-3 py-2.5 text-xs font-medium dark:border-night-700 dark:bg-night-800">
                                    <input type="checkbox" wire:model="has_school" class="rounded border-border text-power-800">
                                    <span>School</span>
                                </label>
                                <label class="flex cursor-pointer items-center gap-2 rounded-button border border-border bg-surface px-3 py-2.5 text-xs font-medium dark:border-night-700 dark:bg-night-800">
                                    <input type="checkbox" wire:model="has_health_centre" class="rounded border-border text-power-800">
                                    <span>Health Centre</span>
                                </label>
                                <label class="flex cursor-pointer items-center gap-2 rounded-button border border-border bg-surface px-3 py-2.5 text-xs font-medium dark:border-night-700 dark:bg-night-800">
                                    <input type="checkbox" wire:model="has_water_pump" class="rounded border-border text-power-800">
                                    <span>Water Pump</span>
                                </label>
                                <label class="flex cursor-pointer items-center gap-2 rounded-button border border-border bg-surface px-3 py-2.5 text-xs font-medium dark:border-night-700 dark:bg-night-800">
                                    <input type="checkbox" wire:model="has_market" class="rounded border-border text-power-800">
                                    <span>Market</span>
                                </label>
                            </div>
                        </div>

                        <div class="grid gap-4 sm:grid-cols-2">
                            <x-input
                                label="Your Full Name *"
                                name="reporter_name"
                                wire:model.live="reporter_name"
                                placeholder="Full name"
                                required
                            />
                            <x-input
                                label="Phone Number (Recommended for updates)"
                                name="reporter_phone"
                                wire:model.live="reporter_phone"
                                placeholder="+2348030000000"
                            />
                        </div>

                        <div class="grid gap-4 sm:grid-cols-2">
                            <x-input
                                label="Email Address (Optional)"
                                name="reporter_email"
                                type="email"
                                wire:model.live="reporter_email"
                                placeholder="name@example.com"
                            />
                            <div class="space-y-1.5">
                                <label for="photo" class="block text-sm font-medium text-ink dark:text-white/90">
                                    Community Photo (Optional, JPG/PNG, max 2MB)
                                </label>
                                <input id="photo"
                                       type="file"
                                       wire:model="photo"
                                       accept="image/jpeg,image/png"
                                       class="block w-full rounded-button border border-border bg-card px-3 py-1.5 text-xs text-ink dark:border-night-700 dark:bg-night-800 dark:text-white">
                                @error('photo')
                                    <p class="text-xs font-medium text-danger">{{ $message }}</p>
                                @enderror
                            </div>
                        </div>

                        <div class="rounded-card border border-border bg-surface p-4 dark:border-night-700 dark:bg-night-800">
                            <label for="report_consent" class="flex items-start gap-3 text-sm text-ink dark:text-white">
                                <input id="report_consent" type="checkbox" wire:model="consent" class="mt-0.5 h-4 w-4 rounded border-border text-power-800 focus:ring-2 focus:ring-power-600" required>
                                <span>
                                    I agree to the <a href="{{ route('terms') }}" target="_blank" class="font-medium text-power-800 underline dark:text-power-100">Terms</a> and <a href="{{ route('privacy') }}" target="_blank" class="font-medium text-power-800 underline dark:text-power-100">Privacy Policy</a>, and I consent to my report (without my phone or email) being used for electrification planning and anonymised partner exports.
                                </span>
                            </label>
                            @error('consent')
                                <p class="mt-1.5 text-xs font-medium text-danger">{{ $message }}</p>
                            @enderror
                        </div>
                    </div>
                @endif

                <!-- Step Navigation -->
                <div class="flex items-center justify-between border-t border-border pt-5 dark:border-night-800">
                    <div>
                        @if($step > 1)
                            <x-button type="button" variant="secondary" wire:click="previousStep">
                                Previous Step
                            </x-button>
                        @endif
                    </div>

                    <div>
                        @if($step < 3)
                            <x-button type="button" wire:click="nextStep" wire:loading.attr="disabled">
                                Continue to Step {{ $step + 1 }}
                            </x-button>
                        @else
                            <x-button type="submit" variant="accent" wire:loading.attr="disabled" wire:target="submit">
                                <span wire:loading.remove wire:target="submit">Submit Community Report</span>
                                <span wire:loading wire:target="submit">Submitting Report...</span>
                            </x-button>
                        @endif
                    </div>
                </div>
            </form>
        </x-card>
    </section>
</div>
