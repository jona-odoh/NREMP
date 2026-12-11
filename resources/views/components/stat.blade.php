@props([
    'label',
    'value',
    'helper' => null,
    'accent' => 'power',
])

@php
    $accentBorder = match ($accent) {
        'sun' => 'border-l-sun-500',
        'sky' => 'border-l-sky',
        'danger' => 'border-l-danger',
        'success' => 'border-l-success',
        default => 'border-l-power-700',
    };
@endphp

<div {{ $attributes->merge(['class' => "rounded-card border border-border border-l-4 {$accentBorder} bg-card p-5 shadow-card dark:border-night-800 dark:bg-night-900"]) }}>
    <p class="text-xs font-medium uppercase tracking-wider text-muted">{{ $label }}</p>
    <p class="mt-2 font-display text-3xl font-bold text-ink dark:text-white">{{ $value }}</p>
    @if($helper)
        <p class="mt-1.5 text-xs text-muted">{{ $helper }}</p>
    @endif
</div>
