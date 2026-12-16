<div class="space-y-6">
    <x-page-header title="Partner &amp; Developer API Tokens" subtitle="Create scoped, read-only Sanctum tokens for the Decision Support System Partner API.">
        <x-slot:actions>
            <a href="{{ route('api-docs') }}" target="_blank" class="rounded-button border border-border bg-card px-3.5 py-2 text-sm font-medium text-ink hover:bg-surface">View API Docs</a>
        </x-slot:actions>
    </x-page-header>

    @if(session('status'))
        <div class="rounded-card border border-power-500/30 bg-power-50 px-4 py-3 text-sm text-power-800">{{ session('status') }}</div>
    @endif

    @if($plainTextToken)
        <x-card class="border-sun-500 bg-sun-50 space-y-2 dark:bg-night-800">
            <p class="text-xs font-semibold uppercase text-sun-600">Copy Your New API Token Now (Shown Once Only)</p>
            <code class="block break-all rounded-button bg-night-900 p-3 font-mono text-xs text-white">{{ $plainTextToken }}</code>
        </x-card>
    @endif

    <x-card>
        <form wire:submit="createToken" class="space-y-4">
            <h2 class="font-display text-base font-semibold">Create New Read-Only Token</h2>
            <div>
                <label class="mb-1 block text-sm font-medium">Token Name</label>
                <x-input type="text" wire:model="tokenName" placeholder="e.g. World Bank Data Pipeline" required />
                @error('tokenName') <p class="mt-1 text-xs text-danger">{{ $message }}</p> @enderror
            </div>
            <div>
                <label class="mb-2 block text-sm font-medium">
                    Scopes
                    <x-info-tooltip text="Tokens are strictly read-only. Partner tokens also round coordinates to 2 decimals and exclude personal data." label="API scopes help" />
                </label>
                <div class="grid grid-cols-1 gap-2 sm:grid-cols-2">
                    @foreach($scopes as $scopeKey => $desc)
                        <label class="flex items-start gap-2 rounded-button border border-border p-2.5 text-xs">
                            <input type="checkbox" value="{{ $scopeKey }}" wire:model="selectedScopes" class="mt-0.5 rounded border-border text-power-800" />
                            <span><strong class="font-mono">{{ $scopeKey }}</strong> â€” {{ $desc }}</span>
                        </label>
                    @endforeach
                </div>
                @error('selectedScopes') <p class="mt-1 text-xs text-danger">{{ $message }}</p> @enderror
            </div>
            <x-button type="submit" variant="primary">Generate Token</x-button>
        </form>
    </x-card>

    <x-card class="overflow-hidden p-0">
        <table class="min-w-full divide-y divide-border text-sm">
            <thead class="bg-power-50 text-left text-xs font-semibold uppercase text-power-800 dark:bg-night-800 dark:text-power-100">
                <tr>
                    <th class="px-4 py-3">Name</th>
                    <th class="px-4 py-3">Scopes</th>
                    <th class="px-4 py-3">Last Used</th>
                    <th class="px-4 py-3">Created</th>
                    <th class="px-4 py-3 text-right">Action</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-border">
                @forelse($tokens as $token)
                    <tr>
                        <td class="px-4 py-3 font-medium">{{ $token->name }}</td>
                        <td class="px-4 py-3 font-mono text-xs">{{ implode(', ', $token->abilities ?? []) }}</td>
                        <td class="px-4 py-3 text-xs text-muted">{{ $token->last_used_at?->diffForHumans() ?? 'Never' }}</td>
                        <td class="px-4 py-3 text-xs text-muted">{{ $token->created_at?->format('Y-m-d') }}</td>
                        <td class="px-4 py-3 text-right">
                            <button type="button" wire:click="revokeToken({{ $token->id }})" class="text-xs font-medium text-danger hover:underline">Revoke</button>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="px-4 py-6 text-center text-muted">No active API tokens.</td></tr>
                @endforelse
            </tbody>
        </table>
    </x-card>
</div>
