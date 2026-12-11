@props([
    'label' => null,
    'name' => null,
    'id' => null,
    'type' => 'text',
    'hint' => null,
    'error' => null,
])

@php
    $inputId = $id ?? $name ?? uniqid('input-');
    $errorMessage = $error ?? ($name && $errors->has($name) ? $errors->first($name) : null);
@endphp

<div class="space-y-1.5">
    @if($label)
        <label for="{{ $inputId }}" class="block text-sm font-medium text-ink dark:text-white/90">
            {{ $label }}
        </label>
    @endif

    <input id="{{ $inputId }}"
           name="{{ $name }}"
           type="{{ $type }}"
           {{ $attributes->merge([
               'class' => 'block w-full rounded-button border px-3.5 py-2 text-sm text-ink placeholder:text-muted/70 focus:outline-none focus:ring-2 dark:bg-night-800 dark:text-white '
                   . ($errorMessage
                       ? 'border-danger focus:border-danger focus:ring-danger/25'
                       : 'border-border bg-card focus:border-power-600 focus:ring-power-600/20 dark:border-night-700')
           ]) }}>

    @if($hint && !$errorMessage)
        <p class="text-xs text-muted">{{ $hint }}</p>
    @endif

    @if($errorMessage)
        <p class="text-xs font-medium text-danger">{{ $errorMessage }}</p>
    @endif
</div>
