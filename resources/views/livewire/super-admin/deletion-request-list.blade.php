<div class="space-y-6">
    <x-page-header
        title="Data Deletion Requests"
        subtitle="Review user deletion requests and anonymise personal data while preserving planning audit records."
    />

    @if(session('status'))
        <div class="rounded-card border border-power-500/30 bg-power-50 px-4 py-3 text-sm text-power-800">
            {{ session('status') }}
        </div>
    @endif

    <x-card class="overflow-hidden p-0">
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-border text-sm">
                <thead class="bg-power-50 text-left text-xs font-semibold text-power-800 dark:bg-night-800 dark:text-power-100">
                    <tr>
                        <th class="px-4 py-3">Request ID</th>
                        <th class="px-4 py-3">User</th>
                        <th class="px-4 py-3">Workspace</th>
                        <th class="px-4 py-3">Reason</th>
                        <th class="px-4 py-3">Status</th>
                        <th class="px-4 py-3">Requested</th>
                        <th class="px-4 py-3 text-right">Action</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-border">
                    @forelse($requests as $req)
                        <tr>
                            <td class="px-4 py-3 font-display font-semibold">#{{ $req->id }}</td>
                            <td class="px-4 py-3">
                                <div class="font-medium text-ink dark:text-white">{{ $req->user->name ?? 'Deleted User' }}</div>
                                <div class="text-xs text-muted">{{ $req->user->email ?? '—' }}</div>
                            </td>
                            <td class="px-4 py-3 text-xs text-muted">{{ $req->tenant->name ?? 'Platform' }}</td>
                            <td class="px-4 py-3 text-xs text-muted">{{ $req->reason ?? 'No reason provided' }}</td>
                            <td class="px-4 py-3">
                                <x-badge :variant="$req->status === 'completed' ? 'success' : 'warning'">
                                    {{ ucfirst($req->status) }}
                                </x-badge>
                            </td>
                            <td class="px-4 py-3 text-xs text-muted">{{ $req->requested_at->format('Y-m-d H:i') }}</td>
                            <td class="px-4 py-3 text-right">
                                @if($req->status === 'pending')
                                    <x-button
                                        type="button"
                                        variant="danger"
                                        size="sm"
                                        wire:click="approveRequest({{ $req->id }})"
                                    >
                                        Approve and Anonymise
                                    </x-button>
                                @else
                                    <span class="text-xs text-muted">Completed {{ $req->completed_at?->format('Y-m-d') }}</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="px-4 py-8 text-center text-muted">No data deletion requests recorded.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </x-card>
</div>
