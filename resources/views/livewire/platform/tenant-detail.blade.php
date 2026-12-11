<div>
    <x-page-header
        :title="$tenant->name"
        :subtitle="($tenant->state?->name ?? 'National') . ' · ' . $tenant->slug . '.' . config('app.domain', 'remp.com.ng')"
    >
        <x-slot:actions>
            <x-button variant="secondary" :href="route('platform.dashboard')">All Tenants</x-button>
            <x-button variant="accent" :href="route('tenant.path.dashboard', ['tenantSlug' => $tenant->slug])">
                Open State Portal
            </x-button>
        </x-slot:actions>
    </x-page-header>

    <!-- Metrics -->
    <div class="mb-8 grid gap-5 sm:grid-cols-2 lg:grid-cols-4">
        <x-stat label="State" :value="$tenant->state?->code ?? 'FED'" :helper="$tenant->state?->name . ' (' . ($tenant->state?->capital ?? 'Abuja') . ')'" accent="power" />
        <x-stat label="LGAs Seeded" :value="number_format($metrics['lgas_count'])" helper="Official gazette LGAs" accent="sun" />
        <x-stat label="Wards Seeded" :value="number_format($metrics['wards_count'])" :helper="number_format($metrics['communities_count']) . ' communities'" accent="sky" />
        <x-stat label="Tenant Users" :value="number_format($metrics['users_count'])" helper="Scoped via Spatie Teams" accent="success" />
    </div>

    <div class="grid gap-6 lg:grid-cols-3">
        <!-- LGAs List -->
        <div class="lg:col-span-2">
            <x-card title="Seeded Local Government Areas" :padding="false">
                <x-table class="border-0 shadow-none">
                    <x-slot:head>
                        <tr>
                            <th class="px-5 py-3">LGA Name</th>
                            <th class="px-5 py-3">Headquarters</th>
                            <th class="px-5 py-3 text-right">Wards</th>
                            <th class="px-5 py-3 text-right">Communities</th>
                        </tr>
                    </x-slot:head>
                    @foreach($lgas as $lga)
                        <tr>
                            <td class="px-5 py-3 font-medium text-ink dark:text-white">{{ $lga->name }}</td>
                            <td class="px-5 py-3 text-muted">{{ $lga->headquarters ?? '-' }}</td>
                            <td class="px-5 py-3 text-right font-display font-semibold">{{ $lga->wards_count }}</td>
                            <td class="px-5 py-3 text-right font-display font-semibold">{{ $lga->communities_count }}</td>
                        </tr>
                    @endforeach
                </x-table>
            </x-card>
        </div>

        <!-- Tenant Metadata & Users -->
        <div class="space-y-6">
            <x-card title="Portal Routing & Status">
                <dl class="space-y-3 text-sm">
                    <div class="flex justify-between">
                        <dt class="text-muted">Status</dt>
                        <dd><x-badge :variant="$tenant->status->badgeVariant()">{{ $tenant->status->label() }}</x-badge></dd>
                    </div>
                    <div class="flex justify-between">
                        <dt class="text-muted">Plan</dt>
                        <dd class="font-medium text-ink dark:text-white">{{ $tenant->plan->label() }}</dd>
                    </div>
                    <div class="flex justify-between">
                        <dt class="text-muted">Subdomain</dt>
                        <dd class="font-mono text-xs text-ink dark:text-white">{{ $tenant->slug }}.{{ config('app.domain', 'remp.com.ng') }}</dd>
                    </div>
                    <div class="flex justify-between">
                        <dt class="text-muted">Path URL</dt>
                        <dd class="font-mono text-xs text-ink dark:text-white">/{{ $tenant->slug }}</dd>
                    </div>
                    <div class="flex justify-between">
                        <dt class="text-muted">Contact Email</dt>
                        <dd class="text-ink dark:text-white">{{ $tenant->contact_email }}</dd>
                    </div>
                </dl>
            </x-card>

            <x-card title="Tenant Users">
                <ul class="divide-y divide-border text-sm dark:divide-night-800">
                    @forelse($users as $user)
                        <li class="flex items-center justify-between py-2.5">
                            <div>
                                <p class="font-medium text-ink dark:text-white">{{ $user->name }}</p>
                                <p class="text-xs text-muted">{{ $user->email }}</p>
                            </div>
                            <x-badge :variant="$user->status->badgeVariant()">{{ $user->status->label() }}</x-badge>
                        </li>
                    @empty
                        <li class="py-4 text-xs text-muted">No users provisioned yet.</li>
                    @endforelse
                </ul>
            </x-card>
        </div>
    </div>
</div>
