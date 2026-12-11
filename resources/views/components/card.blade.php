@props([
    'title' => null,
    'subtitle' => null,
    'padding' => true,
])

<div {{ $attributes->merge(['class' => 'rounded-card border border-border bg-card shadow-card dark:border-night-800 dark:bg-night-900']) }}>
    @if($title || isset($header))
        <div class="flex items-center justify-between border-b border-border px-5 py-4 dark:border-night-800">
            <div>
                @if($title)
                    <h2 class="font-display text-base font-semibold text-ink dark:text-white">{{ $title }}</h2>
                @endif
                @if($subtitle)
                    <p class="mt-0.5 text-xs text-muted">{{ $subtitle }}</p>
                @endif
            </div>
            @if(isset($header))
                <div>{{ $header }}</div>
            @endif
        </div>
    @endif

    <div @class(['p-5' => $padding])>
        {{ $slot }}
    </div>
</div>
