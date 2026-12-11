<div>
    <x-page-header
        title="Federal Platform Dashboard"
        subtitle="Manage onboarded state agencies, national geography, and multi-tenant isolation."
    >
        <x-slot:actions>
            <x-button variant="accent" :href="route('platform.tenants.create')">
                Onboard State Tenant
            </x-button>
        </x-slot:actions>
    </x-page-header>

    <!-- KPI Row -->
    <div class="mb-8 grid gap-5 sm:grid-cols-2 lg:grid-cols-4">
        <x-stat label="Total Tenants" :value="number_format($summary['total'])" :helper="$summary['active'] . ' active, ' . $summary['onboarding'] . ' onboarding'" accent="power" />
        <x-stat label="States & FCT" :value="number_format($national['states'])" helper="National gazette registry" accent="sun" />
        <x-stat label="LGAs Mapped" :value="number_format($national['lgas'])" helper="Across all 6 geopolitical zones" accent="sky" />
        <x-stat label="Wards Seeded" :value="number_format($national['wards'])" :helper="number_format($national['communities']) . ' communities recorded'" accent="success" />
    </div>

    <!-- Filters -->
    <x-card class="mb-6">
        <div class="grid gap-4 sm:grid-cols-3">
            <div class="sm:col-span-2">
                <x-input
                    label="Search Tenants"
                    name="search"
                    wire:model.live.debounce.300ms="search"
                    placeholder="Filter by agency name, slug, or contact email..."
                />
            </div>
            <div>
                <x-select label="Status" name="statusFilter" wire:model.live="statusFilter">
                    <option value="">All Statuses</option>
                    <option value="active">Active</option>
                    <option value="onboarding">Onboarding</option>
                    <option value="suspended">Suspended</option>
                </x-select>
            </div>
        </div>
    </x-card>

    <!-- Tenants Table -->
    @if($tenants->isEmpty())
        <x-empty-state
            title="No Tenants Match Your Filter"
            description="Onboard a state rural electrification agency to auto-seed its LGAs, wards, and tenant roles."
        >
            <x-slot:action>
                <x-button variant="accent" :href="route('platform.tenants.create')">Onboard State Tenant</x-button>
            </x-slot:action>
        </x-empty-state>
    @else
        <x-table>
            <x-slot:head>
                <tr>
                    <th class="px-5 py-3.5">Agency / Tenant</th>
                    <th class="px-5 py-3.5">State</th>
                    <th class="px-5 py-3.5">Portal Endpoints</th>
                    <th class="px-5 py-3.5">Geography</th>
                    <th class="px-5 py-3.5">Users</th>
                    <th class="px-5 py-3.5">Status</th>
                    <th class="px-5 py-3.5 text-right">Actions</th>
                </tr>
            </x-slot:head>
            @foreach($tenants as $tenant)
                <tr class="hover:bg-surface/60 dark:hover:bg-night-800/50">
                    <td class="px-5 py-4">
                        <p class="font-semibold text-ink dark:text-white">{{ $tenant->name }}</p>
                        <p class="text-xs text-muted">{{ $tenant->contact_email }}</p>
                    </td>
                    <td class="px-5 py-4 text-sm text-ink dark:text-white/90">
                        {{ $tenant->state?->name ?? 'Federal / National' }}
                    </td>
                    <td class="px-5 py-4 text-xs text-muted">
                        <p>{{ $tenant->slug }}.{{ config('app.domain', 'remp.com.ng') }}</p>
                        <p>/{{ $tenant->slug }}/dashboard</p>
                    </td>
                    <td class="px-5 py-4 text-xs text-ink dark:text-white/80">
                        {{ $tenant->lgas_count }} LGAs &middot; {{ $tenant->wards_count }} Wards
                    </td>
                    <td class="px-5 py-4 font-display font-semibold text-ink dark:text-white">
                        {{ $tenant->users_count }}
                    </td>
                    <td class="px-5 py-4">
                        <x-badge :variant="$tenant->status->badgeVariant()">{{ $tenant->status->label() }}</x-badge>
                    </td>
                    <td class="px-5 py-4 text-right">
                        <div class="flex justify-end gap-2">
                            <x-button size="sm" variant="secondary" :href="route('platform.tenants.show', ['tenant' => $tenant->id])">
                                Inspect
                            </x-button>
                            <x-button size="sm" :href="route('tenant.path.dashboard', ['tenantSlug' => $tenant->slug])">
                                Enter Portal
                            </x-button>
                        </div>
                    </td>
                </tr>
            @endforeach
        </x-table>
    @endif
</div>
