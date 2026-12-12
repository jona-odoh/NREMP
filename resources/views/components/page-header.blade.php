@props([
    'title',
    'subtitle' => null,
    'breadcrumbs' => [],
])

<div {{ $attributes->merge(['class' => 'mb-6 flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between']) }}>
    <div>
        @if(! empty($breadcrumbs))
            <nav aria-label="Breadcrumb" class="mb-1 flex flex-wrap items-center gap-1.5 text-xs text-muted">
                @foreach($breadcrumbs as $idx => $crumb)
                    @if($idx > 0)
                        <span aria-hidden="true">/</span>
                    @endif
                    @if(! empty($crumb['url']))
                        <a href="{{ $crumb['url'] }}" class="hover:text-power-700 dark:hover:text-power-100">{{ $crumb['label'] }}</a>
                    @else
                        <span class="font-medium text-ink dark:text-white">{{ $crumb['label'] }}</span>
                    @endif
                @endforeach
            </nav>
        @endif
        <h1 class="font-display text-2xl font-bold tracking-tight text-ink dark:text-white">{{ $title }}</h1>
        @if($subtitle)
            <p class="mt-1 text-sm text-muted">{{ $subtitle }}</p>
        @endif
    </div>
    @if(isset($actions))
        <div class="flex flex-wrap items-center gap-3">
            {{ $actions }}
        </div>
    @endif
</div>
