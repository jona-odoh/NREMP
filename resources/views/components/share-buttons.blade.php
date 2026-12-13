@props([
    'url',
    'title',
    'excerpt' => '',
])

@php
    $encodedUrl = rawurlencode($url);
    $encodedTitle = rawurlencode($title);
    $encodedWa = rawurlencode(trim($title . ' ' . $url));
    $encodedMailBody = rawurlencode(trim(($excerpt !== '' ? $excerpt . "\n\n" : '') . $url));
@endphp

<div class="flex flex-wrap items-center gap-3" aria-label="Share this article">
    <span class="text-xs font-semibold text-muted">Share:</span>

    <a
        href="https://twitter.com/intent/tweet?text={{ $encodedTitle }}&amp;url={{ $encodedUrl }}"
        target="_blank"
        rel="noopener"
        aria-label="Share on X"
        class="inline-flex h-8 w-8 items-center justify-center rounded-button text-night-900 transition hover:text-power-800 focus:outline-none focus:ring-2 focus:ring-power-600 dark:text-white dark:hover:text-power-100"
    >
        <svg class="h-5 w-5" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
            <path d="M18.244 2H21.5l-7.11 8.126L22.75 22h-6.56l-5.138-6.717L5.17 22H1.91l7.604-8.69L1.5 2h6.726l4.644 6.139L18.244 2zm-1.148 18.02h1.803L7.234 3.88H5.3L17.096 20.02z" />
        </svg>
    </a>

    <a
        href="https://www.linkedin.com/sharing/share-offsite/?url={{ $encodedUrl }}"
        target="_blank"
        rel="noopener"
        aria-label="Share on LinkedIn"
        class="inline-flex h-8 w-8 items-center justify-center rounded-button text-night-900 transition hover:text-power-800 focus:outline-none focus:ring-2 focus:ring-power-600 dark:text-white dark:hover:text-power-100"
    >
        <svg class="h-5 w-5" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
            <path d="M4.98 3.5C4.98 4.88 3.87 6 2.5 6S0 4.88 0 3.5 1.12 1 2.5 1 4.98 2.12 4.98 3.5zM.5 8.5h4V23h-4V8.5zm7.5 0h3.8v2h.05c.53-1 1.83-2.05 3.77-2.05 4.03 0 4.78 2.65 4.78 6.1V23h-4v-7.5c0-1.79-.03-4.1-2.5-4.1-2.5 0-2.88 1.95-2.88 3.97V23h-4V8.5z" />
        </svg>
    </a>

    <a
        href="https://www.facebook.com/sharer/sharer.php?u={{ $encodedUrl }}"
        target="_blank"
        rel="noopener"
        aria-label="Share on Facebook"
        class="inline-flex h-8 w-8 items-center justify-center rounded-button text-night-900 transition hover:text-power-800 focus:outline-none focus:ring-2 focus:ring-power-600 dark:text-white dark:hover:text-power-100"
    >
        <svg class="h-5 w-5" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
            <path d="M13.5 22v-8h2.7l.4-3h-3.1V9.1c0-.87.24-1.46 1.5-1.46h1.6V5c-.28-.04-1.24-.12-2.36-.12-2.34 0-3.94 1.43-3.94 4.05V11H7.7v3h2.6v8h3.2z" />
        </svg>
    </a>

    <a
        href="https://wa.me/?text={{ $encodedWa }}"
        target="_blank"
        rel="noopener"
        aria-label="Share on WhatsApp"
        class="inline-flex h-8 w-8 items-center justify-center rounded-button text-night-900 transition hover:text-power-800 focus:outline-none focus:ring-2 focus:ring-power-600 dark:text-white dark:hover:text-power-100"
    >
        <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
            <path stroke-linecap="round" stroke-linejoin="round" d="M20.5 11.8a8.5 8.5 0 01-12.6 7.4L3.5 20.5l1.3-4.2A8.5 8.5 0 1120.5 11.8z" />
            <path stroke-linecap="round" stroke-linejoin="round" d="M9.5 9.2c.2-.4.5-.5.8-.5h.5c.2 0 .4.1.5.4l.7 1.6c.1.2 0 .5-.1.6l-.5.6c.5.9 1.3 1.7 2.2 2.2l.6-.5c.2-.2.4-.2.6-.1l1.6.7c.3.1.4.3.4.5v.5c0 .3-.1.6-.5.8-.6.3-1.4.4-2.5 0-1.6-.6-3.7-2.4-4.5-4.3-.4-1-.3-1.9 0-2.5z" />
        </svg>
    </a>

    <a
        href="mailto:?subject={{ $encodedTitle }}&amp;body={{ $encodedMailBody }}"
        aria-label="Share via email"
        class="inline-flex h-8 w-8 items-center justify-center rounded-button text-night-900 transition hover:text-power-800 focus:outline-none focus:ring-2 focus:ring-power-600 dark:text-white dark:hover:text-power-100"
    >
        <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
            <path stroke-linecap="round" stroke-linejoin="round" d="M3 7l9 6 9-6M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z" />
        </svg>
    </a>

    <button
        type="button"
        x-data="{ copied: false }"
        @click="if (navigator.clipboard) { navigator.clipboard.writeText(@js($url)); } copied = true; setTimeout(() => copied = false, 2000)"
        aria-label="Copy link"
        class="inline-flex items-center gap-1.5 rounded-button border border-border px-2.5 py-1.5 text-xs font-medium text-night-900 transition hover:text-power-800 focus:outline-none focus:ring-2 focus:ring-power-600 dark:border-night-700 dark:text-white dark:hover:text-power-100"
    >
        <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
            <path stroke-linecap="round" stroke-linejoin="round" d="M13.828 10.172a4 4 0 00-5.656 0l-3 3a4 4 0 105.656 5.656l1.5-1.5m-.656-4.172a4 4 0 005.656 0l3-3a4 4 0 10-5.656-5.656l-1.5 1.5" />
        </svg>
        <span x-text="copied ? 'Copied' : 'Copy link'">Copy link</span>
    </button>
</div>
