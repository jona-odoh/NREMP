@props([
    'name' => 'modal',
    'title' => null,
    'maxWidth' => 'lg',
])

@php
    $widthClass = match ($maxWidth) {
        'sm' => 'max-w-sm',
        'md' => 'max-w-md',
        'xl' => 'max-w-xl',
        '2xl' => 'max-w-2xl',
        default => 'max-w-lg',
    };
@endphp

<div x-data="{ open: false }"
     x-on:open-modal.window="if ($event.detail === '{{ $name }}') open = true"
     x-on:close-modal.window="if ($event.detail === '{{ $name }}') open = false"
     x-on:keydown.escape.window="open = false"
     x-show="open"
     style="display: none;"
     class="fixed inset-0 z-50 flex items-center justify-center p-4">
    <div x-show="open"
         x-transition.opacity
         @click="open = false"
         class="fixed inset-0 bg-night-950/70"></div>

    <div x-show="open"
         x-transition
         class="relative z-10 w-full {{ $widthClass }} rounded-card border border-border bg-card shadow-card dark:border-night-700 dark:bg-night-900">
        @if($title)
            <div class="flex items-center justify-between border-b border-border px-5 py-4 dark:border-night-800">
                <h3 class="font-display text-base font-semibold text-ink dark:text-white">{{ $title }}</h3>
                <button type="button" @click="open = false" class="text-muted hover:text-ink dark:hover:text-white" aria-label="Close modal">
                    <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                    </svg>
                </button>
            </div>
        @endif

        <div class="p-5">
            {{ $slot }}
        </div>
    </div>
</div>
