@props([
    'text',
    'label' => 'More information',
])

<span x-data="{ open: false }" class="relative inline-flex items-center align-middle ml-1">
    <button type="button"
            @mouseenter="open = true"
            @mouseleave="open = false"
            @focus="open = true"
            @blur="open = false"
            @click="open = !open"
            aria-label="{{ $label }}"
            class="inline-flex h-4 w-4 items-center justify-center rounded-full border border-border bg-surface text-[10px] font-bold text-muted hover:border-power-600 hover:text-power-800 focus:outline-none focus:ring-2 focus:ring-power-600 dark:border-night-700 dark:bg-night-800 dark:text-white/80">
        ?
    </button>
    <span x-show="open"
          x-transition
          style="display: none;"
          role="tooltip"
          class="pointer-events-none absolute bottom-full left-1/2 z-50 mb-2 w-60 -translate-x-1/2 rounded-button border border-night-700 bg-night-900 px-3 py-2 text-left text-xs font-normal leading-relaxed text-white shadow-card">
        {{ $text }}
    </span>
</span>
