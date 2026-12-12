<div x-data="{ open: false }" class="relative">
    <button type="button"
            @click="open = !open"
            @click.outside="open = false"
            aria-label="Notifications"
            class="relative inline-flex h-9 w-9 items-center justify-center rounded-button border border-border bg-card text-ink hover:bg-surface dark:border-night-700 dark:bg-night-800 dark:text-white">
        <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
            <path stroke-linecap="round" stroke-linejoin="round" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9" />
        </svg>
        @if($unreadCount > 0)
            <span class="absolute -right-1 -top-1 flex h-4 min-w-4 items-center justify-center rounded-full bg-danger px-1 font-display text-[10px] font-bold text-white">
                {{ $unreadCount > 99 ? '99+' : $unreadCount }}
            </span>
        @endif
    </button>

    <div x-show="open"
         x-transition
         style="display: none;"
         class="absolute right-0 z-50 mt-2 w-80 rounded-card border border-border bg-card shadow-card dark:border-night-700 dark:bg-night-900">
        <div class="flex items-center justify-between border-b border-border px-4 py-2.5 dark:border-night-800">
            <span class="font-display text-xs font-semibold uppercase tracking-wider text-ink dark:text-white">Notifications</span>
            @if($unreadCount > 0)
                <button type="button" wire:click="markAllRead" class="text-xs font-medium text-power-700 hover:underline dark:text-power-100">
                    Mark all read
                </button>
            @endif
        </div>
        <ul class="max-h-80 divide-y divide-border overflow-y-auto dark:divide-night-800">
            @forelse($recent as $n)
                <li class="px-4 py-2.5 hover:bg-surface/60 dark:hover:bg-night-800/60 {{ $n->read_at === null ? 'bg-power-50/40 dark:bg-night-800/40' : '' }}">
                    <button type="button" wire:click="markAsRead('{{ $n->id }}')" class="w-full text-left">
                        <p class="text-xs font-semibold text-ink dark:text-white">{{ $n->data['title'] ?? 'Notification' }}</p>
                        <p class="mt-0.5 text-xs text-muted line-clamp-2">{{ $n->data['message'] ?? '' }}</p>
                        <p class="mt-1 text-[10px] text-muted">{{ $n->created_at?->diffForHumans() }}</p>
                    </button>
                </li>
            @empty
                <li class="px-4 py-6 text-center text-xs text-muted">No notifications yet.</li>
            @endforelse
        </ul>
        <div class="border-t border-border px-4 py-2 text-center dark:border-night-800">
            <a href="{{ route('notifications.index') }}" class="text-xs font-medium text-power-700 hover:underline dark:text-power-100">
                View all &amp; Preferences
            </a>
        </div>
    </div>
</div>
