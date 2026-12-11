@props([
    'variant' => 'primary',
    'size' => 'md',
    'type' => 'button',
    'href' => null,
])

@php
    $variantClasses = match ($variant) {
        'accent', 'cta' => 'bg-sun-500 hover:bg-sun-400 text-night-900 font-semibold focus:ring-sun-500/50',
        'secondary' => 'border border-border bg-card text-ink hover:bg-surface dark:border-night-700 dark:bg-night-800 dark:text-white dark:hover:bg-night-700',
        'danger' => 'bg-danger hover:bg-danger/90 text-white focus:ring-danger/50',
        'ghost' => 'text-ink hover:bg-surface dark:text-white dark:hover:bg-night-800',
        default => 'bg-power-800 hover:bg-power-700 text-white focus:ring-power-600/50',
    };

    $sizeClasses = match ($size) {
        'sm' => 'px-3 py-1.5 text-xs',
        'lg' => 'px-5 py-3 text-base',
        default => 'px-4 py-2 text-sm',
    };

    $baseClasses = "inline-flex items-center justify-center gap-2 rounded-button font-medium transition-colors focus:outline-none focus:ring-2 disabled:opacity-50 disabled:cursor-not-allowed {$variantClasses} {$sizeClasses}";
@endphp

@if($href)
    <a href="{{ $href }}" {{ $attributes->merge(['class' => $baseClasses]) }}>
        {{ $slot }}
    </a>
@else
    <button type="{{ $type }}" {{ $attributes->merge(['class' => $baseClasses]) }}>
        {{ $slot }}
    </button>
@endif
