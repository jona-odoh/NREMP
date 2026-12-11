<div class="mx-auto max-w-3xl px-4 py-12 sm:px-6 lg:px-8">
    @php
        $reportUrl = $isPathTenant && $tenantSlug
            ? route('tenant.path.report', ['tenantSlug' => $tenantSlug])
            : route('public.report');
        $trackUrl = $isPathTenant && $tenantSlug
            ? route('tenant.path.track', ['tenantSlug' => $tenantSlug])
            : route('public.track');
    @endphp

    @if(!$report)
        <x-empty-state
            title="Report Not Found"
            :description="'No community report matched tracking code ' . $trackingCode . '. Please verify the code or submit a new community power report.'"
        >
            <x-slot:action>
                <div class="flex flex-wrap justify-center gap-3">
                    <x-button variant="secondary" :href="$trackUrl">Try Another Code</x-button>
                    <x-button variant="accent" :href="$reportUrl">Report Power Need</x-button>
                </div>
            </x-slot:action>
        </x-empty-state>
    @else
        <div class="mb-6 flex flex-wrap items-center justify-between gap-4">
            <div>
                <p class="text-xs font-semibold uppercase tracking-wider text-muted">Tracking Code</p>
                <h1 class="font-display text-2xl font-bold text-ink dark:text-white sm:text-3xl">
                    {{ $report->tracking_code }}
                </h1>
            </div>
            <x-badge :variant="$report->status->badgeVariant()" class="px-3.5 py-1 text-sm">
                {{ $report->status->label() }}
            </x-badge>
        </div>

        @if($report->duplicateOf)
            @php
                $origTrackUrl = $isPathTenant && $tenantSlug
                    ? route('tenant.path.track.show', ['tenantSlug' => $tenantSlug, 'tracking_code' => $report->duplicateOf->tracking_code])
                    : route('public.track.show', ['tracking_code' => $report->duplicateOf->tracking_code]);
            @endphp
            <div class="mb-6 rounded-card border border-sun-500/40 bg-sun-50 px-4 py-3 text-sm text-earth-700 dark:bg-sun-600/20 dark:text-sun-400">
                This submission was linked as a duplicate of an earlier report.
                <a href="{{ $origTrackUrl }}" class="font-semibold underline hover:text-night-900 dark:hover:text-white">
                    View original report ({{ $report->duplicateOf->tracking_code }})
                </a>
            </div>
        @endif

        <x-card title="Community &amp; Submission Summary" class="mb-6">
            <dl class="grid gap-4 text-sm sm:grid-cols-2">
                <div>
                    <dt class="text-xs text-muted">Community</dt>
                    <dd class="mt-0.5 font-semibold text-ink dark:text-white">{{ $report->resolvedCommunityName() }}</dd>
                </div>
                <div>
                    <dt class="text-xs text-muted">Location</dt>
                    <dd class="mt-0.5 font-medium text-ink dark:text-white">
                        {{ $report->ward?->name ? $report->ward->name . ', ' : '' }}{{ $report->lga?->name }}, {{ $report->state?->name }}
                    </dd>
                </div>
                <div>
                    <dt class="text-xs text-muted">Submitted On</dt>
                    <dd class="mt-0.5 text-ink dark:text-white">{{ $report->created_at?->format('d M Y, H:i') }} WAT</dd>
                </div>
                <div>
                    <dt class="text-xs text-muted">Priority Need</dt>
                    <dd class="mt-0.5 text-ink dark:text-white">{{ $report->priority_need->label() }}</dd>
                </div>
                <div>
                    <dt class="text-xs text-muted">Submission Channel</dt>
                    <dd class="mt-0.5 text-ink dark:text-white">{{ $report->source->label() }}</dd>
                </div>
                <div>
                    <dt class="text-xs text-muted">Power Status</dt>
                    <dd class="mt-0.5 text-ink dark:text-white">{{ $report->electricity_source->label() }}</dd>
                </div>
            </dl>
        </x-card>

        <!-- What Happens Next Timeline -->
        @php
            $stageIndex = match ($report->status->value) {
                'pending' => 1,
                'verified' => 2,
                'assessed' => 3,
                default => 0,
            };
            $timeline = [
                0 => ['title' => 'Submitted', 'desc' => 'Report logged and assigned an official tracking code.'],
                1 => ['title' => 'Under Review', 'desc' => 'Queued for LGA Officer verification and community checks.'],
                2 => ['title' => 'Verified', 'desc' => 'Confirmed by assigned LGA or State electrification officer.'],
                3 => ['title' => 'Assessed', 'desc' => 'Technical demand and infrastructure assessment completed.'],
                4 => ['title' => 'Prioritised', 'desc' => 'Included in state/federal rural electrification investment plan.'],
            ];
        @endphp

        <x-card title="What Happens Next">
            <ol class="space-y-4">
                @foreach($timeline as $idx => $stage)
                    @php
                        $completed = $idx <= $stageIndex;
                    @endphp
                    <li class="flex items-start gap-3">
                        <span class="mt-0.5 flex h-6 w-6 shrink-0 items-center justify-center rounded-full text-xs font-bold
                            {{ $completed ? 'bg-power-800 text-white' : 'border border-border bg-surface text-muted dark:border-night-700 dark:bg-night-800' }}">
                            {{ $idx + 1 }}
                        </span>
                        <div>
                            <p class="text-sm font-semibold {{ $completed ? 'text-ink dark:text-white' : 'text-muted' }}">
                                {{ $stage['title'] }}
                            </p>
                            <p class="text-xs text-muted">{{ $stage['desc'] }}</p>
                        </div>
                    </li>
                @endforeach
            </ol>
        </x-card>

        <div class="mt-6 flex flex-wrap justify-between gap-3">
            <x-button variant="secondary" :href="$trackUrl">Track Another Report</x-button>
            <x-button variant="accent" :href="$reportUrl">Submit Another Report</x-button>
        </div>
    @endif
</div>
