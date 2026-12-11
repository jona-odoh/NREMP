@props([
    'label' => null,
    'name' => null,
    'id' => null,
    'hint' => null,
    'error' => null,
])

@php
    $selectId = $id ?? $name ?? uniqid('select-');
    $errorMessage = $error ?? ($name && $errors->has($name) ? $errors->first($name) : null);
@endphp

<div class="space-y-1.5">
    @if($label)
        <label for="{{ $selectId }}" class="block text-sm font-medium text-ink dark:text-white/90">
            {{ $label }}
        </label>
    @endif

    <select id="{{ $selectId }}"
            name="{{ $name }}"
            {{ $attributes->merge([
                'class' => 'block w-full rounded-button border px-3.5 py-2 text-sm text-ink focus:outline-none focus:ring-2 dark:bg-night-800 dark:text-white '
                    . ($errorMessage
                        ? 'border-danger focus:border-danger focus:ring-danger/25'
                        : 'border-border bg-card focus:border-power-600 focus:ring-power-600/20 dark:border-night-700')
            ]) }}>
        {{ $slot }}
    </select>

    @if($hint && !$errorMessage)
        <p class="text-xs text-muted">{{ $hint }}</p>
    @endif

    @if($errorMessage)
        <p class="text-xs font-medium text-danger">{{ $errorMessage }}</p>
    @endif
</div>
