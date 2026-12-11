<div>
    <x-page-header
        :title="'Report ' . $report->tracking_code"
        :subtitle="($report->state?->name ?? '') . ' > ' . ($report->lga?->name ?? '') . ($report->ward ? ' > ' . $report->ward->name : '') . ' > ' . $report->resolvedCommunityName()"
    >
        <x-slot:actions>
            @if($tenant)
                <x-button variant="secondary" :href="route('tenant.path.field.queue', ['tenantSlug' => $tenant->slug])">
                    Back to Queue
                </x-button>
            @endif
            <x-badge :variant="$report->status->badgeVariant()" class="px-3 py-1 text-sm">
                {{ $report->status->label() }}
            </x-badge>
        </x-slot:actions>
    </x-page-header>

    <div class="grid gap-6 lg:grid-cols-3">
        <!-- Main Report Details -->
        <div class="space-y-6 lg:col-span-2">
            <x-card title="Community &amp; Power Situation">
                <dl class="grid gap-4 text-sm sm:grid-cols-2">
                    <div>
                        <dt class="text-xs text-muted">Community</dt>
                        <dd class="mt-0.5 font-semibold text-ink dark:text-white">{{ $report->resolvedCommunityName() }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs text-muted">Reporter</dt>
                        <dd class="mt-0.5 text-ink dark:text-white">{{ $report->reporter_name }} ({{ $report->reporter_type->label() }})</dd>
                    </div>
                    <div>
                        <dt class="text-xs text-muted">Phone / Email</dt>
                        <dd class="mt-0.5 text-ink dark:text-white">{{ $report->reporter_phone ?? 'Not provided' }} {{ $report->reporter_email ? ' · ' . $report->reporter_email : '' }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs text-muted">Electricity Source</dt>
                        <dd class="mt-0.5 text-ink dark:text-white">{{ $report->electricity_source->label() }} ({{ $report->hours_per_day ?? 0 }} hrs/day)</dd>
                    </div>
                    <div>
                        <dt class="text-xs text-muted">Priority Need</dt>
                        <dd class="mt-0.5 text-ink dark:text-white">{{ $report->priority_need->label() }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs text-muted">Households Affected</dt>
                        <dd class="mt-0.5 font-display font-semibold text-ink dark:text-white">{{ number_format($report->households_affected ?? 0) }}</dd>
                    </div>
                    <div class="sm:col-span-2">
                        <dt class="text-xs text-muted">Main Challenge</dt>
                        <dd class="mt-1 rounded-button bg-surface p-3 text-sm text-ink dark:bg-night-800 dark:text-white">{{ $report->main_challenge }}</dd>
                    </div>
                    @if($report->latitude && $report->longitude)
                        <div class="sm:col-span-2">
                            <dt class="text-xs text-muted">GPS Coordinates</dt>
                            <dd class="mt-1 flex items-center gap-3 font-mono text-xs text-ink dark:text-white">
                                <span>{{ $report->latitude }}, {{ $report->longitude }}</span>
                                <a href="https://www.openstreetmap.org/?mlat={{ $report->latitude }}&mlon={{ $report->longitude }}#map=14/{{ $report->latitude }}/{{ $report->longitude }}"
                                   target="_blank"
                                   rel="noopener noreferrer"
                                   class="font-sans font-semibold text-power-700 underline hover:text-power-600 dark:text-sun-400">
                                    View Static Map Pin
                                </a>
                            </dd>
                        </div>
                    @endif
                </dl>
            </x-card>

            @if($report->photo_path)
                <x-card title="Submitted Photo Evidence">
                    <img src="{{ asset('storage/' . $report->photo_path) }}" alt="Community evidence" class="max-h-80 rounded-button object-cover">
                </x-card>
            @endif

            <x-card title="Verification Audit Trail">
                <ol class="space-y-3">
                    @forelse($report->verificationLogs as $log)
                        <li class="flex items-start justify-between gap-4 border-b border-border pb-3 text-sm last:border-0 last:pb-0 dark:border-night-800">
                            <div>
                                <p class="font-semibold text-ink dark:text-white">
                                    {{ $log->action->label() }}
                                    <span class="font-normal text-muted">({{ $log->from_status }} to {{ $log->to_status }})</span>
                                </p>
                                @if($log->note)
                                    <p class="mt-0.5 text-xs text-muted">{{ $log->note }}</p>
                                @endif
                            </div>
                            <div class="text-right text-xs text-muted">
                                <p class="font-medium text-ink dark:text-white">{{ $log->actor?->name ?? 'System' }}</p>
                                <p>{{ $log->created_at?->format('d M Y, H:i') }}</p>
                            </div>
                        </li>
                    @empty
                        <li class="text-xs text-muted">No verification actions recorded yet.</li>
                    @endforelse
                </ol>
            </x-card>
        </div>

        <!-- Action Panel -->
        <div class="space-y-6">
            @can('verify', $report)
                <x-card title="Verification Actions">
                    <div class="space-y-3">
                        @if($report->status->value === 'pending')
                            <x-button type="button" class="w-full" x-on:click="$dispatch('open-modal', 'verify-report-modal')">
                                Verify Report
                            </x-button>
                            <x-button type="button" variant="danger" class="w-full" x-on:click="$dispatch('open-modal', 'reject-report-modal')">
                                Reject Report
                            </x-button>
                            <x-button type="button" variant="secondary" class="w-full" x-on:click="$dispatch('open-modal', 'changes-report-modal')">
                                Request Changes
                            </x-button>
                        @elseif($report->status->value === 'rejected')
                            @can('reopen', $report)
                                <x-button type="button" variant="accent" class="w-full" x-on:click="$dispatch('open-modal', 'reopen-report-modal')">
                                    Reopen to Pending
                                </x-button>
                            @endcan
                        @else
                            <p class="text-xs text-muted">This report has already been finalized ({{ $report->status->label() }}).</p>
                        @endif
                    </div>
                </x-card>
            @endcan

            @can('assign', $report)
                <x-card title="Assign LGA Officer">
                    <form wire:submit="assign" class="space-y-3">
                        <x-select label="Assigned Officer" name="assigned_to" wire:model="assigned_to" required>
                            <option value="">Select Officer...</option>
                            @foreach($officers as $officer)
                                <option value="{{ $officer->id }}">{{ $officer->name }}</option>
                            @endforeach
                        </x-select>
                        <x-button type="submit" variant="secondary" class="w-full">Save Assignment</x-button>
                    </form>
                </x-card>
            @endcan
        </div>
    </div>

    <!-- Verify Modal -->
    <x-modal name="verify-report-modal" title="Verify Community Report">
        <form wire:submit="verify" class="space-y-4">
            <x-textarea label="Verification Note *" name="verification_note" wire:model="verification_note" placeholder="Record confirmation details from LGA officer review..." required />
            <div class="flex justify-end gap-2">
                <x-button type="button" variant="secondary" x-on:click="$dispatch('close-modal', 'verify-report-modal')">Cancel</x-button>
                <x-button type="submit">Confirm Verification</x-button>
            </div>
        </form>
    </x-modal>

    <!-- Reject Modal -->
    <x-modal name="reject-report-modal" title="Reject Community Report">
        <form wire:submit="reject" class="space-y-4">
            <x-textarea label="Rejection Reason *" name="rejection_reason" wire:model="rejection_reason" placeholder="Provide clear reason for rejection..." required />
            <div class="flex justify-end gap-2">
                <x-button type="button" variant="secondary" x-on:click="$dispatch('close-modal', 'reject-report-modal')">Cancel</x-button>
                <x-button type="submit" variant="danger">Confirm Rejection</x-button>
            </div>
        </form>
    </x-modal>

    <!-- Request Changes Modal -->
    <x-modal name="changes-report-modal" title="Request Clarification / Changes">
        <form wire:submit="requestChanges" class="space-y-4">
            <x-textarea label="Clarification Note *" name="changes_note" wire:model="changes_note" placeholder="Describe what additional information is needed..." required />
            <div class="flex justify-end gap-2">
                <x-button type="button" variant="secondary" x-on:click="$dispatch('close-modal', 'changes-report-modal')">Cancel</x-button>
                <x-button type="submit">Send Request</x-button>
            </div>
        </form>
    </x-modal>

    <!-- Reopen Modal -->
    <x-modal name="reopen-report-modal" title="Reopen Rejected Report">
        <form wire:submit="reopen" class="space-y-4">
            <x-textarea label="Reopen Audit Note *" name="reopen_note" wire:model="reopen_note" placeholder="Explain why this rejected report is being reopened..." required />
            <div class="flex justify-end gap-2">
                <x-button type="button" variant="secondary" x-on:click="$dispatch('close-modal', 'reopen-report-modal')">Cancel</x-button>
                <x-button type="submit" variant="accent">Reopen to Pending</x-button>
            </div>
        </form>
    </x-modal>
</div>
