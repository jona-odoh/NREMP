<div>
    <x-page-header
        title="Verification Queue"
        subtitle="Review, assign, and verify community power reports within your assigned jurisdiction."
    >
        <x-slot:actions>
            <x-button variant="secondary" wire:click="exportExcel">
                Export Filtered Excel
            </x-button>
            @if($tenant)
                <x-button variant="accent" :href="route('tenant.path.field.visits.create', ['tenantSlug' => $tenant->slug])">
                    Log Field Visit
                </x-button>
            @endif
        </x-slot:actions>
    </x-page-header>

    <!-- Stats Row -->
    <div class="mb-6 grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
        <x-stat label="Pending Review" :value="number_format($stats['pending'])" helper="Awaiting officer verification" accent="sun" />
        <x-stat label="Verified Today" :value="number_format($stats['verified_today'])" helper="Confirmed today" accent="power" />
        <x-stat label="Rejected" :value="number_format($stats['rejected'])" helper="Flagged invalid or incomplete" accent="danger" />
        <x-stat label="Avg Verification Time" :value="$stats['avg_verification_hours'] . ' hrs'" helper="From submission to review" accent="sky" />
    </div>

    @if($isUnassignedOfficer)
        <x-empty-state
            title="No Assigned LGAs"
            description="You have no assigned LGAs. Contact your State Admin."
        />
    @else
        <!-- Filters -->
        <x-card class="mb-6">
            <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-6">
                <div class="lg:col-span-2">
                    <x-input label="Search" name="search" wire:model.live.debounce.300ms="search" placeholder="Tracking code or community..." />
                </div>
                <x-select label="Status" name="status" wire:model.live="status">
                    <option value="">All Statuses</option>
                    @foreach($statuses as $st)
                        <option value="{{ $st->value }}">{{ $st->label() }}</option>
                    @endforeach
                </x-select>
                <x-select label="LGA" name="lga_id" wire:model.live="lga_id">
                    <option value="">All Scoped LGAs</option>
                    @foreach($lgas as $lga)
                        <option value="{{ $lga->id }}">{{ $lga->name }}</option>
                    @endforeach
                </x-select>
                <x-select label="Ward" name="ward_id" wire:model.live="ward_id" :disabled="!$lga_id">
                    <option value="">All Wards</option>
                    @foreach($wards as $ward)
                        <option value="{{ $ward->id }}">{{ $ward->name }}</option>
                    @endforeach
                </x-select>
                <x-select label="Source" name="source" wire:model.live="source">
                    <option value="">All Channels</option>
                    @foreach($sources as $src)
                        <option value="{{ $src->value }}">{{ $src->label() }}</option>
                    @endforeach
                </x-select>
            </div>

            <div class="mt-4 grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
                <x-input label="From Date" name="date_from" type="date" wire:model.live="date_from" />
                <x-input label="To Date" name="date_to" type="date" wire:model.live="date_to" />
                @if($canAssign && count($selectedIds) > 0)
                    <div class="flex items-end gap-2 lg:col-span-2">
                        <div class="flex-1">
                            <x-select label="Bulk Assign Selected ({{ count($selectedIds) }})" name="bulkAssigneeId" wire:model="bulkAssigneeId">
                                <option value="">Select Officer...</option>
                                @foreach($officers as $officer)
                                    <option value="{{ $officer->id }}">{{ $officer->name }}</option>
                                @endforeach
                            </x-select>
                        </div>
                        <x-button type="button" wire:click="bulkAssign">Assign</x-button>
                    </div>
                @endif
            </div>
        </x-card>

        <!-- Reports Table -->
        @if($reports->isEmpty())
            <x-empty-state
                title="No Reports in Queue"
                description="There are no community power reports matching your current filters."
            />
        @else
            <x-table>
                <x-slot:head>
                    <tr>
                        @if($canAssign)
                            <th class="px-4 py-3.5 w-10">Sel</th>
                        @endif
                        <th class="px-4 py-3.5">Tracking Code</th>
                        <th class="px-4 py-3.5">Community</th>
                        <th class="px-4 py-3.5">Ward / LGA</th>
                        <th class="px-4 py-3.5">Reporter</th>
                        <th class="px-4 py-3.5">Submitted</th>
                        <th class="px-4 py-3.5">Status</th>
                        <th class="px-4 py-3.5">Assigned To</th>
                        <th class="px-4 py-3.5 text-right">Actions</th>
                    </tr>
                </x-slot:head>
                @foreach($reports as $report)
                    <tr class="hover:bg-surface/60 dark:hover:bg-night-800/40">
                        @if($canAssign)
                            <td class="px-4 py-3.5">
                                <input type="checkbox" wire:model.live="selectedIds" value="{{ $report->id }}" class="rounded border-border text-power-800">
                            </td>
                        @endif
                        <td class="px-4 py-3.5 font-mono text-xs font-semibold text-ink dark:text-white">
                            {{ $report->tracking_code }}
                        </td>
                        <td class="px-4 py-3.5 font-medium text-ink dark:text-white">
                            {{ $report->resolvedCommunityName() }}
                        </td>
                        <td class="px-4 py-3.5 text-xs text-muted">
                            {{ $report->ward?->name ? $report->ward->name . ' · ' : '' }}{{ $report->lga?->name }}
                        </td>
                        <td class="px-4 py-3.5 text-xs text-ink dark:text-white/80">
                            {{ $report->reporter_name }}
                        </td>
                        <td class="px-4 py-3.5 text-xs text-muted">
                            {{ $report->created_at?->format('d M Y') }}
                        </td>
                        <td class="px-4 py-3.5">
                            <x-badge :variant="$report->status->badgeVariant()">{{ $report->status->label() }}</x-badge>
                        </td>
                        <td class="px-4 py-3.5 text-xs text-muted">
                            {{ $report->assignee?->name ?? 'Unassigned' }}
                        </td>
                        <td class="px-4 py-3.5 text-right">
                            @if($tenant)
                                <x-button size="sm" variant="secondary" :href="route('tenant.path.field.reports.show', ['tenantSlug' => $tenant->slug, 'report' => $report->id])">
                                    Review
                                </x-button>
                            @endif
                        </td>
                    </tr>
                @endforeach
            </x-table>

            <div class="mt-4">
                {{ $reports->links() }}
            </div>
        @endif
    @endif
</div>
