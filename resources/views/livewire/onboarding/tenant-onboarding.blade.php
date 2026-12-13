<div class="mx-auto max-w-3xl px-4 py-12 sm:px-6 lg:px-8 space-y-6">
    <div class="text-center space-y-2">
        <x-badge variant="sun">REMP v2.0 SaaS Onboarding</x-badge>
        <h1 class="font-display text-3xl font-bold text-ink dark:text-white">Register Your Electrification Workspace</h1>
        <p class="text-sm text-muted">Step {{ $step }} of 4 — Provision an isolated REMP workspace in minutes.</p>
    </div>

    <div class="grid grid-cols-4 gap-2">
        @foreach([1 => 'Organisation', 2 => 'Location & Plan', 3 => 'Verify Email', 4 => 'Setup'] as $num => $label)
            <div class="rounded-button px-3 py-2 text-center text-xs font-semibold {{ $step === $num ? 'bg-power-800 text-white' : ($step > $num ? 'bg-sun-500 text-night-900' : 'border border-border bg-card text-muted') }}">
                {{ $num }}. {{ $label }}
            </div>
        @endforeach
    </div>

    <x-card class="space-y-5">
        @if($step === 1)
            <div class="space-y-4">
                <div>
                    <label class="mb-1 block text-sm font-medium">Organisation Name</label>
                    <x-input type="text" wire:model.live.debounce.300ms="organisationName" placeholder="e.g. Kaduna State Rural Electrification Agency" required />
                    @if($previewSlug)
                        <p class="mt-1 text-xs text-muted">Workspace URL: <span class="font-mono text-power-700">{{ $previewSlug }}.remp.com.ng</span></p>
                    @endif
                    @error('organisationName') <p class="mt-1 text-xs text-danger">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label class="mb-1 block text-sm font-medium">
                        Organisation Type
                        <x-info-tooltip text="Partner accounts are for NGOs and mini-grid developers with read-only access to the anonymised Partner API." label="Organisation type help" />
                    </label>
                    <x-select wire:model.live="tenantType">
                        <option value="state">State Electrification Agency</option>
                        <option value="partner">Development Partner / NGO / Mini-Grid Developer</option>
                        <option value="lga">Local Government Area</option>
                        <option value="federal">Federal Agency</option>
                    </x-select>
                    @error('tenantType') <p class="mt-1 text-xs text-danger">{{ $message }}</p> @enderror
                </div>

                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                    <div>
                        <label class="mb-1 block text-sm font-medium">Contact Person Name</label>
                        <x-input type="text" wire:model="contactName" required />
                        @error('contactName') <p class="mt-1 text-xs text-danger">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label class="mb-1 block text-sm font-medium">Phone (Nigerian Format)</label>
                        <x-input type="text" wire:model="contactPhone" placeholder="+2348031234567" required />
                        @error('contactPhone') <p class="mt-1 text-xs text-danger">{{ $message }}</p> @enderror
                    </div>
                </div>

                <div>
                    <label class="mb-1 block text-sm font-medium">Work Email</label>
                    <x-input type="email" wire:model="contactEmail" required />
                    @error('contactEmail')
                        <p class="mt-1 text-xs text-danger">{{ $message }} <a href="{{ route('login') }}" class="underline">Sign in here</a></p>
                    @enderror
                </div>

                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                    <div>
                        <label class="mb-1 block text-sm font-medium">Password (min 8 chars)</label>
                        <x-input type="password" wire:model="password" required />
                        @error('password') <p class="mt-1 text-xs text-danger">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label class="mb-1 block text-sm font-medium">Confirm Password</label>
                        <x-input type="password" wire:model="passwordConfirmation" required />
                    </div>
                </div>

                <label for="onboarding_accept_terms" class="flex items-start gap-2 text-xs">
                    <input id="onboarding_accept_terms" type="checkbox" wire:model="acceptTerms" class="mt-0.5 rounded border-border text-power-800 focus:ring-2 focus:ring-power-600" />
                    <span>I agree to the <a href="{{ route('terms') }}" target="_blank" class="font-medium text-power-800 underline">Terms</a> and <a href="{{ route('privacy') }}" target="_blank" class="font-medium text-power-800 underline">Privacy Policy</a>.</span>
                </label>
                @error('acceptTerms') <p class="text-xs text-danger">{{ $message }}</p> @enderror

                <div class="flex justify-end">
                    <x-button type="button" wire:click="nextFromStep1" variant="primary">Continue to Location &amp; Plan</x-button>
                </div>
            </div>
        @elseif($step === 2)
            <div class="space-y-5">
                @if($tenantType === 'federal' && $federalExists)
                    <div class="rounded-card border border-danger/40 bg-danger/10 p-4 text-sm text-danger">
                        Federal tenant already exists — contact Super Admin to request access.
                    </div>
                @endif

                @if($tenantType === 'state')
                    <div>
                        <label class="mb-1 block text-sm font-medium">Select State</label>
                        <x-select wire:model.live="stateId">
                            <option value="">Choose State...</option>
                            @foreach($states as $st)
                                @php $taken = in_array($st->id, $takenStateIds, true); @endphp
                                <option value="{{ $st->id }}" @disabled($taken)>
                                    {{ $st->name }} ({{ $st->code }}){{ $taken ? ' — Already has a tenant' : '' }}
                                </option>
                            @endforeach
                        </x-select>
                        @error('stateId') <p class="mt-1 text-xs text-danger">{{ $message }}</p> @enderror
                    </div>
                @endif

                <div class="space-y-2">
                    <label class="block text-sm font-medium">Select Subscription Plan</label>
                    <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                        @foreach($plans as $plan)
                            @if($plan->slug === 'federal-enterprise' && $tenantType !== 'federal')
                                @continue
                            @endif
                            <label class="cursor-pointer rounded-card border p-4 transition-colors {{ $subscriptionPlanId === $plan->id ? 'border-power-800 bg-power-50 dark:bg-night-800' : 'border-border' }}">
                                <div class="flex items-start justify-between">
                                    <div>
                                        <p class="font-display font-bold text-ink dark:text-white">{{ $plan->name }}</p>
                                        <p class="font-display text-lg font-bold text-power-800 dark:text-power-100">{{ \App\Support\Money::formatNaira((float) $plan->price_ngn) }}</p>
                                        <p class="text-xs text-muted">{{ $plan->max_users }} users &middot; {{ $plan->max_communities === 0 ? 'Unlimited' : number_format($plan->max_communities) }} communities</p>
                                    </div>
                                    <input type="radio" wire:model.live="subscriptionPlanId" value="{{ $plan->id }}" class="mt-1 text-power-800" />
                                </div>
                            </label>
                        @endforeach
                    </div>
                    <p class="text-xs text-muted">Paid plans redirect to Paystack after email verification. Free Trial starts immediately for 14 days.</p>
                </div>

                <div class="flex justify-between">
                    <x-button type="button" wire:click="$set('step', 1)" variant="secondary">Back</x-button>
                    <x-button type="button" wire:click="submitOnboarding" variant="primary" :disabled="$tenantType === 'federal' && $federalExists">
                        Create Workspace &amp; Send Verification Email
                    </x-button>
                </div>
            </div>
        @elseif($step === 3)
            <div class="py-6 text-center space-y-4">
                <x-badge variant="success">Workspace Created</x-badge>
                <h2 class="font-display text-xl font-bold text-ink dark:text-white">Check Your Email</h2>
                <p class="text-sm text-muted">
                    We sent a 24-hour verification link to <strong>{{ $contactEmail }}</strong>.
                    Click the link in your inbox to verify your email and finish setting up <strong>{{ $organisationName }}</strong>.
                </p>
                <div class="pt-2">
                    <a href="{{ route('onboarding.success', ['tenant' => $createdTenantSlug]) }}" class="text-sm font-medium text-power-700 underline">
                        Continue to Login Summary
                    </a>
                </div>
            </div>
        @else
            <form wire:submit="finishWorkspaceSetup" class="space-y-5">
                <h2 class="font-display text-lg font-semibold">Workspace Setup</h2>

                <div>
                    <label class="mb-1 block text-sm font-medium">Organisation Logo (Optional, max 2MB)</label>
                    <input type="file" wire:model="logo" accept="image/*" class="text-sm" />
                    @error('logo') <p class="mt-1 text-xs text-danger">{{ $message }}</p> @enderror
                </div>

                <div class="space-y-3">
                    <p class="text-sm font-medium">Invite Team Members (Optional, up to 3)</p>
                    @foreach($invites as $idx => $inv)
                        <div class="grid grid-cols-1 gap-2 sm:grid-cols-3">
                            <x-input type="email" wire:model="invites.{{ $idx }}.email" placeholder="colleague@agency.gov.ng" class="sm:col-span-2" />
                            <x-select wire:model="invites.{{ $idx }}.role">
                                <option value="State Admin">State Admin</option>
                                <option value="Energy Analyst">Energy Analyst</option>
                                <option value="LGA Officer">LGA Officer</option>
                                <option value="Field Collector">Field Collector</option>
                            </x-select>
                        </div>
                    @endforeach
                </div>

                <div class="flex justify-end">
                    <x-button type="submit" variant="primary">Go to Dashboard</x-button>
                </div>
            </form>
        @endif
    </x-card>
</div>
