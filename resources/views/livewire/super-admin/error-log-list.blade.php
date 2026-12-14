<div class="space-y-6">
    <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
        <div class="space-y-1">
            <div class="flex flex-wrap items-center gap-3">
                <h1 class="font-display text-2xl font-bold text-ink dark:text-white">Error Logs &amp; Discord Monitor</h1>
                @if($webhookConfigured)
                    <x-badge variant="success">Connected</x-badge>
                @else
                    <x-badge variant="warning">Not configured — set DISCORD_ERRORS_WEBHOOK_URL</x-badge>
                @endif
            </div>
            <p class="text-sm text-muted">Real-time application errors, failed jobs, and webhook alerts mirrored to Discord.</p>
        </div>

        <div class="flex flex-wrap items-center gap-2">
            <x-button type="button" variant="primary" wire:click="sendTest">Send Test to Discord</x-button>
            <x-button type="button" variant="secondary" wire:click="clearResolved">Clear Resolved (90+ days)</x-button>
        </div>
    </div>

    @if(session('status'))
        <div class="rounded-card border border-power-600 bg-power-50 px-4 py-3 text-sm text-power-800">
            {{ session('status') }}
        </div>
    @endif
    @if(session('error'))
        <div class="rounded-card border border-danger bg-surface px-4 py-3 text-sm text-danger">
            {{ session('error') }}
        </div>
    @endif

    <!-- Plain Stats Row (No Cards) -->
    <div class="grid grid-cols-2 gap-6 border-y border-border py-4 lg:grid-cols-4 dark:border-night-800">
        <div>
            <p class="font-display text-3xl font-bold text-ink dark:text-white">{{ number_format($stats['total_today']) }}</p>
            <p class="text-xs text-muted">Total Today</p>
        </div>
        <div>
            <p class="font-display text-3xl font-bold text-danger">{{ number_format($stats['unresolved']) }}</p>
            <p class="text-xs text-muted">Unresolved</p>
        </div>
        <div>
            <p class="font-display text-3xl font-bold text-ink dark:text-white">{{ number_format($stats['critical']) }}</p>
            <p class="text-xs text-muted">Critical</p>
        </div>
        <div>
            <p class="font-display text-3xl font-bold text-power-800 dark:text-power-100">{{ number_format($stats['resolved_week']) }}</p>
            <p class="text-xs text-muted">Resolved This Week</p>
        </div>
    </div>

    <!-- Filters -->
    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-5">
        <div>
            <label for="err_search" class="mb-1 block text-xs font-medium text-muted">Search Message / File</label>
            <x-input id="err_search" type="search" wire:model.live.debounce.300ms="search" placeholder="Filter errors..." />
        </div>
        <div>
            <label for="err_level" class="mb-1 block text-xs font-medium text-muted">Level</label>
            <x-select id="err_level" wire:model.live="levelFilter">
                <option value="">All Levels</option>
                <option value="error">Error</option>
                <option value="critical">Critical</option>
                <option value="alert">Alert</option>
                <option value="emergency">Emergency</option>
            </x-select>
        </div>
        <div>
            <label for="err_status" class="mb-1 block text-xs font-medium text-muted">Status</label>
            <x-select id="err_status" wire:model.live="statusFilter">
                <option value="all">All</option>
                <option value="unresolved">Unresolved</option>
                <option value="resolved">Resolved</option>
            </x-select>
        </div>
        <div>
            <label for="err_date" class="mb-1 block text-xs font-medium text-muted">Date Range</label>
            <x-select id="err_date" wire:model.live="dateFilter">
                <option value="all">All Time</option>
                <option value="today">Today</option>
                <option value="7d">Last 7 days</option>
                <option value="30d">Last 30 days</option>
            </x-select>
        </div>
        <div>
            <label for="err_tenant" class="mb-1 block text-xs font-medium text-muted">Tenant</label>
            <x-select id="err_tenant" wire:model.live="tenantFilter">
                <option value="">All Tenants</option>
                <option value="platform">Platform / Global</option>
                @foreach($tenants as $t)
                    <option value="{{ $t->id }}">{{ $t->name }}</option>
                @endforeach
            </x-select>
        </div>
    </div>

    @if($viewingLog)
        <div class="rounded-card border border-border bg-card p-5 space-y-3 dark:border-night-800 dark:bg-night-900">
            <div class="flex items-center justify-between">
                <h2 class="font-display text-base font-bold text-ink dark:text-white">Error #{{ $viewingLog->id }} Details</h2>
                <button type="button" wire:click="viewLog({{ $viewingLog->id }})" class="text-xs font-semibold text-power-800 underline">Close</button>
            </div>
            <p class="text-sm text-ink dark:text-white">{{ $viewingLog->message }}</p>
            <p class="text-xs text-muted">
                File: {{ $viewingLog->file ?? 'N/A' }}:{{ $viewingLog->line ?? '-' }} |
                URL: {{ $viewingLog->method }} {{ $viewingLog->url ?? 'Console' }} |
                User: {{ $viewingLog->user->email ?? 'Guest' }} |
                IP: {{ $viewingLog->ip ?? 'N/A' }}
            </p>
            @if($viewingLog->stack_trace)
                <pre class="max-h-64 overflow-auto rounded-button bg-night-900 p-3 font-mono text-xs text-white">{{ $viewingLog->stack_trace }}</pre>
            @endif
        </div>
    @endif

    <!-- Table -->
    <div class="overflow-x-auto rounded-card border border-border bg-card dark:border-night-800 dark:bg-night-900">
        <table class="min-w-full divide-y divide-border text-sm dark:divide-night-800">
            <thead class="bg-power-50 text-left text-xs font-semibold text-power-800 dark:bg-night-800 dark:text-power-100">
                <tr>
                    <th class="px-4 py-3">Level</th>
                    <th class="px-4 py-3">Message</th>
                    <th class="px-4 py-3">File:Line</th>
                    <th class="px-4 py-3">URL</th>
                    <th class="px-4 py-3">User / Tenant</th>
                    <th class="px-4 py-3 text-right">Count</th>
                    <th class="px-4 py-3">First / Last Seen</th>
                    <th class="px-4 py-3">Status</th>
                    <th class="px-4 py-3 text-right">Actions</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-border dark:divide-night-800">
                @forelse($logs as $log)
                    <tr>
                        <td class="px-4 py-3 align-top">
                            <x-badge :variant="in_array($log->level, ['critical', 'alert', 'emergency'], true) ? 'danger' : 'warning'">
                                {{ strtoupper($log->level) }}
                            </x-badge>
                        </td>
                        <td class="px-4 py-3 align-top max-w-sm">
                            <details class="group">
                                <summary class="cursor-pointer font-medium text-ink dark:text-white">
                                    {{ \Illuminate\Support\Str::limit($log->message, 120) }}
                                </summary>
                                <div class="mt-2 space-y-2 text-xs text-muted">
                                    <p class="whitespace-pre-wrap text-ink dark:text-white">{{ $log->message }}</p>
                                    @if($log->stack_trace)
                                        <pre class="max-h-48 overflow-auto rounded bg-night-900 p-2 font-mono text-[11px] text-white">{{ $log->stack_trace }}</pre>
                                    @endif
                                </div>
                            </details>
                        </td>
                        <td class="px-4 py-3 align-top text-xs text-muted">
                            {{ $log->file ? \Illuminate\Support\Str::limit($log->file, 45) . ($log->line ? ':' . $log->line : '') : 'N/A' }}
                        </td>
                        <td class="px-4 py-3 align-top text-xs text-muted">
                            {{ $log->url ? ($log->method ? $log->method . ' ' : '') . \Illuminate\Support\Str::limit($log->url, 40) : 'Console / Queue' }}
                        </td>
                        <td class="px-4 py-3 align-top text-xs">
                            <div class="text-ink dark:text-white">{{ $log->user->email ?? 'Guest' }}</div>
                            <div class="text-muted">{{ $log->tenant->name ?? 'Platform' }}</div>
                        </td>
                        <td class="px-4 py-3 align-top text-right font-display font-semibold">
                            x{{ $log->occurrence_count }}
                        </td>
                        <td class="px-4 py-3 align-top text-xs text-muted whitespace-nowrap">
                            <div>{{ $log->first_seen_at->format('Y-m-d H:i') }}</div>
                            <div>{{ $log->last_seen_at->format('Y-m-d H:i') }}</div>
                        </td>
                        <td class="px-4 py-3 align-top">
                            <x-badge :variant="$log->is_resolved ? 'success' : 'danger'">
                                {{ $log->is_resolved ? 'Resolved' : 'Unresolved' }}
                            </x-badge>
                        </td>
                        <td class="px-4 py-3 align-top text-right">
                            <div class="flex flex-wrap justify-end gap-2 text-xs">
                                <button type="button" wire:click="viewLog({{ $log->id }})" class="font-medium text-ink underline dark:text-white">View</button>
                                @if(! $log->is_resolved)
                                    <button type="button" wire:click="markResolved({{ $log->id }})" class="font-medium text-power-800 underline dark:text-power-100">Mark Resolved</button>
                                @endif
                                <button type="button" wire:click="resendToDiscord({{ $log->id }})" class="font-medium text-muted underline">Resend to Discord</button>
                                <button type="button" wire:click="deleteLog({{ $log->id }})" wire:confirm="Delete this error log permanently?" class="font-medium text-danger underline">Delete</button>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="9" class="px-4 py-10 text-center text-sm text-muted">
                            No errors — your app is healthy.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>

        @if($logs->hasPages())
            <div class="border-t border-border px-4 py-3 dark:border-night-800">
                {{ $logs->links() }}
            </div>
        @endif
    </div>
</div>
