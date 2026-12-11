@props([
    'title' => 'No records found',
    'description' => 'There are currently no items matching your criteria.',
])

<div {{ $attributes->merge(['class' => 'flex flex-col items-center justify-center rounded-card border border-dashed border-border bg-card/60 px-6 py-12 text-center dark:border-night-700 dark:bg-night-900/50']) }}>
    <div class="flex h-12 w-12 items-center justify-center rounded-full bg-power-50 text-power-700 dark:bg-night-800 dark:text-power-500">
        <svg class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75">
            <path stroke-linecap="round" stroke-linejoin="round" d="M20 13V6a2 2 0 00-2-2H6a2 2 0 00-2 2v7m16 0v5a2 2 0 01-2 2H6a2 2 0 01-2-2v-5m16 0h-2.586a1 1 0 00-.707.293l-2.414 2.414a1 1 0 01-.707.293h-3.172a1 1 0 01-.707-.293l-2.414-2.414A1 1 0 006.586 13H4" />
        </svg>
    </div>
    <h3 class="mt-4 font-display text-base font-semibold text-ink dark:text-white">{{ $title }}</h3>
    <p class="mt-1 max-w-md text-sm text-muted">{{ $description }}</p>
    @if(isset($action))
        <div class="mt-5">
            {{ $action }}
        </div>
    @endif
</div>
