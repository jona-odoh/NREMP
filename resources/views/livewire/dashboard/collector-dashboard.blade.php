<div class="space-y-6">
    <x-page-header
        title="Field Collector Dashboard"
        subtitle="Your assigned LGAs, field visits, offline drafts, and verification progress."
        :breadcrumbs="[['label' => 'Home', 'url' => route('home')], ['label' => 'Collector Dashboard']]"
    >
        @if($currentTenant)
            <x-slot:actions>
                <a href="{{ route('tenant.path.field.visits.create', ['tenantSlug' => $currentTenant->slug]) }}"
                   class="rounded-button bg-power-800 px-3.5 py-2 text-sm font-medium text-white hover:bg-power-700 transition-colors">
                    New Field Visit
                </a>
                <a href="{{ route('tenant.path.field.import', ['tenantSlug' => $currentTenant->slug]) }}"
                   class="rounded-button border border-border bg-card px-3.5 py-2 text-sm font-medium text-ink hover:bg-surface dark:bg-night-800 dark:text-white">
                    Bulk Import
                </a>
            </x-slot:actions>
        @endif
    </x-page-header>

    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">
        <x-stat label="My Visits" :value="number_format($data['kpis']['my_visits'])" />
        <x-stat label="Drafts / Unsynced" :value="number_format($data['kpis']['drafts'])" />
        <x-stat label="Submitted" :value="number_format($data['kpis']['submitted'])" />
        <x-stat label="Verified" :value="number_format($data['kpis']['verified'])" :hint="number_format($data['kpis']['verification_rate'], 1) . '% rate'" />
    </div>

    <div class="grid grid-cols-1 gap-6 lg:grid-cols-12">
        <x-card class="lg:col-span-7 overflow-hidden p-0">
            <div class="border-b border-border px-4 py-3">
                <h2 class="font-display text-base font-semibold text-ink dark:text-white">My Recent Visits</h2>
            </div>
            <table class="min-w-full divide-y divide-border text-sm">
                <thead class="bg-power-50 text-left text-xs font-semibold uppercase text-power-800 dark:bg-night-800 dark:text-power-100">
                    <tr>
                        <th class="px-4 py-2.5">Community</th>
                        <th class="px-4 py-2.5">Visit Date</th>
                        <th class="px-4 py-2.5">Status</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-border bg-card dark:bg-night-900">
                    @forelse($data['recent_visits'] as $v)
                        <tr>
                            <td class="px-4 py-2.5 font-medium">{{ $v['community'] }}</td>
                            <td class="px-4 py-2.5 text-muted">{{ $v['visit_date'] }}</td>
                            <td class="px-4 py-2.5 uppercase text-xs font-semibold">{{ $v['status'] }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="3" class="px-4 py-6 text-center text-muted">No field visits recorded yet.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </x-card>

        <div class="lg:col-span-5 space-y-6">
            <x-card class="space-y-3">
                <h2 class="font-display text-base font-semibold text-ink dark:text-white">My Assigned LGAs</h2>
                @if(empty($data['assigned_lgas']))
                    <p class="text-xs text-muted">No LGAs assigned yet. Contact your State Admin.</p>
                @else
                    <div class="flex flex-wrap gap-2">
                        @foreach($data['assigned_lgas'] as $lga)
                            <x-badge variant="info">{{ $lga['name'] }}</x-badge>
                        @endforeach
                    </div>
                @endif
            </x-card>

            <x-card class="space-y-2">
                <h2 class="font-display text-base font-semibold text-ink dark:text-white">How to Collect Quality Field Data</h2>
                <ul class="list-disc space-y-1.5 pl-4 text-xs text-muted">
                    <li>Capture GPS coordinates outdoors near the community centre for highest accuracy.</li>
                    <li>Verify schools, health centres, water pumps, and markets in person before checking boxes.</li>
                    <li>Estimate household counts with community leaders rather than guessing from the road.</li>
                    <li>Record grid distance accurately in kilometres whenever overhead lines are within sight.</li>
                    <li>Save offline drafts when network signal is weak and sync once back in coverage.</li>
                </ul>
            </x-card>
        </div>
    </div>
</div>
