<div class="space-y-6">
    <x-page-header
        title="Field Verification Queue"
        subtitle="Review submitted field collector visits within your assigned LGAs."
    />

    @if($isUnassignedLgaOfficer)
        <x-card class="border-warning bg-sun-50 text-sm text-ink dark:border-night-700 dark:bg-night-800 dark:text-white">
            You have no assigned LGAs. Contact your State Admin.
        </x-card>
    @endif

    <div class="grid grid-cols-2 gap-4 lg:grid-cols-4">
        <x-stat label="Awaiting Verification" :value="number_format($stats['pending'])" accent="sun" />
        <x-stat label="Verified Today" :value="number_format($stats['verified_today'])" accent="power" />
        <x-stat label="Rejected" :value="number_format($stats['rejected'])" accent="danger" />
        <x-stat label="Avg Turnaround" :value="$stats['avg_verification_hours'] . ' hrs'" accent="sky" />
    </div>

    <x-card class="grid grid-cols-1 gap-4 sm:grid-cols-3">
        <x-input label="Search Community" name="search" wire:model.live.debounce.300ms="search" placeholder="Community name..." />
        <x-select label="Status" name="status" wire:model.live="status">
            <option value="all">All Statuses</option>
            @foreach($statuses as $st)
                <option value="{{ $st->value }}">{{ ucfirst($st->value) }}</option>
            @endforeach
        </x-select>
        <x-select label="LGA" name="lgaFilter" wire:model.live="lgaFilter">
            <option value="">All Assigned LGAs</option>
            @foreach($lgas as $lga)
                <option value="{{ $lga->id }}">{{ $lga->name }}</option>
            @endforeach
        </x-select>
    </x-card>

    <x-card class="overflow-hidden p-0">
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-border text-sm">
                <thead class="bg-power-50 text-left text-xs font-semibold text-power-800 dark:bg-night-800 dark:text-power-100">
                    <tr>
                        <th class="px-4 py-3">Community</th>
                        <th class="px-4 py-3">LGA</th>
                        <th class="px-4 py-3">Collector</th>
                        <th class="px-4 py-3">Visit Date</th>
                        <th class="px-4 py-3 text-right">Households</th>
                        <th class="px-4 py-3">Status</th>
                        <th class="px-4 py-3 text-right">Action</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-border">
                    @forelse($visits as $visit)
                        <tr>
                            <td class="px-4 py-3 font-medium text-ink dark:text-white">{{ $visit->community->name ?? 'Community' }}</td>
                            <td class="px-4 py-3 text-xs text-muted">{{ $visit->lga->name ?? '—' }}</td>
                            <td class="px-4 py-3 text-xs text-muted">{{ $visit->collector->name ?? '—' }}</td>
                            <td class="px-4 py-3 text-xs text-muted">{{ $visit->visit_date->format('Y-m-d') }}</td>
                            <td class="px-4 py-3 text-right font-display">{{ number_format((int) $visit->households_counted) }}</td>
                            <td class="px-4 py-3">
                                <x-badge :variant="$visit->visit_status->value === 'verified' ? 'success' : ($visit->visit_status->value === 'rejected' ? 'danger' : 'warning')">
                                    {{ ucfirst($visit->visit_status->value) }}
                                </x-badge>
                            </td>
                            <td class="px-4 py-3 text-right">
                                @if($tenant)
                                    <a href="{{ route('tenant.path.field.visits.show', ['tenantSlug' => $tenant->slug, 'visit' => $visit->id]) }}" class="text-xs font-semibold text-power-800 underline dark:text-power-100">
                                        Inspect Visit
                                    </a>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="px-4 py-8 text-center text-muted">No field visits match the selected filters.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($visits->hasPages())
            <div class="border-t border-border px-4 py-3">{{ $visits->links() }}</div>
        @endif
    </x-card>
</div>
