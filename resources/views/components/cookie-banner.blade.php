<div
    x-data="{
        open: false,
        init() {
            try {
                if (!localStorage.getItem('remp_cookie_consent')) {
                    this.open = true;
                }
            } catch (e) {
                this.open = false;
            }
        },
        choose(mode) {
            try {
                localStorage.setItem('remp_cookie_consent', mode);
                document.cookie = 'remp_consent=' + encodeURIComponent(mode + ';ad=false') + '; path=/; max-age=31536000; SameSite=Lax';
            } catch (e) {}
            this.open = false;
        }
    }"
    x-show="open"
    x-cloak
    role="dialog"
    aria-label="Cookie consent"
    aria-live="polite"
    class="fixed inset-x-0 bottom-0 z-50 border-t border-border bg-white px-4 py-4 shadow-lg dark:border-night-800 dark:bg-night-900"
>
    <div class="mx-auto flex max-w-7xl flex-col items-start justify-between gap-4 sm:flex-row sm:items-center sm:px-6 lg:px-8">
        <p class="text-sm text-ink dark:text-white">
            We use essential cookies to keep you logged in. We use no advertising cookies.
            <a href="{{ route('cookies') }}" class="ml-1 font-semibold text-power-800 underline hover:text-power-600 focus:outline-none focus:ring-2 focus:ring-power-600 dark:text-power-100">
                Learn more
            </a>
        </p>
        <div class="flex flex-wrap items-center gap-2 shrink-0">
            <button
                type="button"
                @click="choose('essential')"
                class="rounded-button bg-power-800 px-4 py-2 text-xs font-semibold text-white transition hover:bg-power-700 focus:outline-none focus:ring-2 focus:ring-power-600"
            >
                Accept essential only
            </button>
            <button
                type="button"
                @click="choose('all')"
                class="rounded-button border border-border bg-white px-4 py-2 text-xs font-semibold text-ink transition hover:bg-surface focus:outline-none focus:ring-2 focus:ring-power-600 dark:border-night-700 dark:bg-night-800 dark:text-white"
            >
                Accept all
            </button>
        </div>
    </div>
</div>
