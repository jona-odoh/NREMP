<div class="space-y-6">
    <x-page-header title="Notifications &amp; Email Preferences" subtitle="Review your in-app alerts and configure which events send email notifications.">
        <x-slot:actions>
            <x-button type="button" wire:click="markAllRead" variant="secondary">Mark All Read</x-button>
        </x-slot:actions>
    </x-page-header>

    @if(session('status'))
        <div class="rounded-card border border-power-500/30 bg-power-50 px-4 py-3 text-sm text-power-800">{{ session('status') }}</div>
    @endif

    <div class="grid grid-cols-1 gap-6 lg:grid-cols-12">
        <x-card class="lg:col-span-8 space-y-4">
            <div class="flex items-center gap-2">
                <button type="button" wire:click="$set('filter', 'all')" class="rounded-button px-3 py-1.5 text-xs font-medium {{ $filter === 'all' ? 'bg-power-800 text-white' : 'border border-border' }}">All</button>
                <button type="button" wire:click="$set('filter', 'unread')" class="rounded-button px-3 py-1.5 text-xs font-medium {{ $filter === 'unread' ? 'bg-power-800 text-white' : 'border border-border' }}">Unread Only</button>
            </div>

            <ul class="divide-y divide-border">
                @forelse($notifications as $n)
                    <li class="flex items-start justify-between gap-4 py-3">
                        <div>
                            <p class="text-sm font-semibold text-ink dark:text-white">{{ $n->data['title'] ?? 'Alert' }}</p>
                            <p class="mt-0.5 text-xs text-muted">{{ $n->data['message'] ?? '' }}</p>
                            <p class="mt-1 text-[11px] text-muted">{{ $n->created_at?->diffForHumans() }}</p>
                        </div>
                        <div class="flex items-center gap-2 shrink-0">
                            @if($n->read_at === null)
                                <button type="button" wire:click="markRead('{{ $n->id }}')" class="text-xs font-medium text-power-700 hover:underline">Mark read</button>
                            @endif
                            @if(! empty($n->data['url']))
                                <a href="{{ $n->data['url'] }}" class="text-xs font-medium text-sky hover:underline">Open</a>
                            @endif
                        </div>
                    </li>
                @empty
                    <li class="py-6 text-center text-sm text-muted">No notifications found.</li>
                @endforelse
            </ul>
            {{ $notifications->links() }}
        </x-card>

        <x-card class="lg:col-span-4 space-y-4 h-fit">
            <h2 class="font-display text-base font-semibold">Email Preferences</h2>
            <p class="text-xs text-muted">In-app database notifications are always recorded. Toggle email delivery per event:</p>
            <form wire:submit="savePreferences" class="space-y-3">
                @foreach($preferenceLabels as $key => $label)
                    <label class="flex items-center justify-between text-xs">
                        <span>{{ $label }}</span>
                        <input type="checkbox" wire:model="preferences.{{ $key }}" class="rounded border-border text-power-800" />
                    </label>
                @endforeach
                <x-button type="submit" variant="primary" class="w-full">Save Preferences</x-button>
            </form>
        </x-card>
    </div>
</div>
