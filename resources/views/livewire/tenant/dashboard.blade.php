<div>
    <x-page-header
        :title="$tenant->name"
        :subtitle="'State Electrification Planning Workspace · ' . ($tenant->state?->name ?? 'State Portal')"
    >
        <x-slot:actions>
            <x-button variant="secondary" :href="route('tenant.path.geography', ['tenantSlug' => $tenant->slug])">
                Explore Geography
            </x-button>
            @can('create', \App\Models\User::class)
                <x-button variant="accent" :href="route('tenant.path.users.invite', ['tenantSlug' => $tenant->slug])">
                    Invite Team Member
                </x-button>
            @endcan
        </x-slot:actions>
    </x-page-header>

    <div class="mb-8 grid gap-5 sm:grid-cols-2 lg:grid-cols-4">
        <x-stat label="LGAs" :value="number_format($metrics['lgas_count'])" helper="Scoped to this state tenant" accent="power" />
        <x-stat label="Wards" :value="number_format($metrics['wards_count'])" helper="Administrative subdivisions" accent="sun" />
        <x-stat label="Communities" :value="number_format($metrics['communities_count'])" helper="Registered rural settlements" accent="sky" />
        <x-stat label="Team Users" :value="number_format($metrics['users_count'])" helper="Active and invited accounts" accent="success" />
    </div>

    <x-card title="Local Government Areas" :padding="false">
        <x-table class="border-0 shadow-none">
            <x-slot:head>
                <tr>
                    <th class="px-5 py-3">LGA</th>
                    <th class="px-5 py-3">Headquarters</th>
                    <th class="px-5 py-3 text-right">Wards</th>
                    <th class="px-5 py-3 text-right">Communities</th>
                </tr>
            </x-slot:head>
            @forelse($lgas as $lga)
                <tr>
                    <td class="px-5 py-3 font-medium text-ink dark:text-white">{{ $lga->name }}</td>
                    <td class="px-5 py-3 text-muted">{{ $lga->headquarters ?? '-' }}</td>
                    <td class="px-5 py-3 text-right font-display font-semibold">{{ $lga->wards_count }}</td>
                    <td class="px-5 py-3 text-right font-display font-semibold">{{ $lga->communities_count }}</td>
                </tr>
            @empty
                <tr>
                    <td colspan="4" class="px-5 py-8 text-center text-sm text-muted">No LGAs found for this tenant.</td>
                </tr>
            @endforelse
        </x-table>
    </x-card>
</div>
