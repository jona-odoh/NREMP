@props(['striped' => false])

<div {{ $attributes->merge(['class' => 'overflow-x-auto rounded-card border border-border bg-card shadow-card dark:border-night-800 dark:bg-night-900']) }}>
    <table class="min-w-full divide-y divide-border text-left text-sm dark:divide-night-800">
        @if(isset($head))
            <thead class="bg-power-50 text-xs font-semibold uppercase tracking-wider text-power-800 dark:bg-night-800 dark:text-power-100">
                {{ $head }}
            </thead>
        @endif
        <tbody class="divide-y divide-border bg-card dark:divide-night-800 dark:bg-night-900 {{ $striped ? '[&>tr:nth-child(even)]:bg-surface/60 dark:[&>tr:nth-child(even)]:bg-night-800/40' : '' }}">
            {{ $slot }}
        </tbody>
    </table>
</div>
