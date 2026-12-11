@props([
    'variant' => 'neutral',
])

@php
    $classes = match ($variant) {
        'power' => 'bg-power-100 text-power-900 dark:bg-power-900/60 dark:text-power-100',
        'sun', 'warning' => 'bg-sun-100 text-earth-700 dark:bg-sun-600/25 dark:text-sun-400',
        'success', 'low' => 'bg-success/15 text-power-900 dark:bg-success/20 dark:text-success',
        'danger', 'critical' => 'bg-danger/15 text-danger dark:bg-danger/25 dark:text-danger',
        'high' => 'bg-warning/20 text-earth-700 dark:bg-warning/25 dark:text-warning',
        'moderate' => 'bg-sun-400/25 text-earth-700 dark:bg-sun-400/20 dark:text-sun-400',
        'verified', 'sky' => 'bg-sky/15 text-sky ring-1 ring-sky',
        'unverified' => 'border border-dashed border-muted bg-surface text-muted dark:bg-night-800',
        default => 'bg-surface text-muted dark:bg-night-800 dark:text-white/70',
    };
@endphp

<span {{ $attributes->merge(['class' => "inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-semibold {$classes}"]) }}>
    {{ $slot }}
</span>
