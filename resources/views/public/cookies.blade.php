<x-public-layout
    title="Cookie Policy — Rural Electrification Decision Support System"
    description="Essential cookies used by the Rural Electrification Decision Support System. Zero advertising cookies and zero third-party analytics."
>
    <section class="bg-white py-16 sm:py-20 dark:bg-night-950">
        <div class="mx-auto max-w-4xl px-4 sm:px-6 lg:px-8 space-y-10">
            <div class="space-y-3">
                <h1 class="font-display text-3xl font-bold text-night-900 dark:text-white sm:text-4xl">Cookie Policy</h1>
                <p class="text-sm text-muted">Last updated: December 2026</p>
                <p class="text-base text-muted">
                    The Rural Electrification Decision Support System uses Essential Cookies only to keep authenticated sessions secure and remember your theme and consent choices. We use no advertising cookies and we use no third-party analytics in v2.0.
                </p>
            </div>

            <div class="overflow-x-auto rounded-2xl border border-border dark:border-night-800">
                <table class="min-w-full divide-y divide-border text-sm dark:divide-night-800">
                    <thead class="bg-power-50 text-left text-xs font-semibold text-power-800 dark:bg-night-800 dark:text-power-100">
                        <tr>
                            <th class="px-4 py-3">Cookie / Storage Key</th>
                            <th class="px-4 py-3">Category</th>
                            <th class="px-4 py-3">Purpose</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-border bg-white dark:divide-night-800 dark:bg-night-900">
                        <tr>
                            <td class="px-4 py-3 font-semibold text-ink dark:text-white">laravel_session</td>
                            <td class="px-4 py-3 text-muted">Essential</td>
                            <td class="px-4 py-3 text-muted">Maintains your signed-in session and Livewire state.</td>
                        </tr>
                        <tr>
                            <td class="px-4 py-3 font-semibold text-ink dark:text-white">XSRF-TOKEN</td>
                            <td class="px-4 py-3 text-muted">Essential</td>
                            <td class="px-4 py-3 text-muted">Protects forms and requests against cross-site request forgery.</td>
                        </tr>
                        <tr>
                            <td class="px-4 py-3 font-semibold text-ink dark:text-white">remember_web_*</td>
                            <td class="px-4 py-3 text-muted">Essential</td>
                            <td class="px-4 py-3 text-muted">Keeps you signed in when you select Remember Me on login.</td>
                        </tr>
                        <tr>
                            <td class="px-4 py-3 font-semibold text-ink dark:text-white">remp_theme (localStorage)</td>
                            <td class="px-4 py-3 text-muted">Preference</td>
                            <td class="px-4 py-3 text-muted">Remembers your light or dark display preference.</td>
                        </tr>
                        <tr>
                            <td class="px-4 py-3 font-semibold text-ink dark:text-white">remp_consent / remp_cookie_consent</td>
                            <td class="px-4 py-3 text-muted">Essential</td>
                            <td class="px-4 py-3 text-muted">Records your cookie banner preference so the banner does not reappear.</td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <p class="text-sm text-muted">
                We use no advertising cookies and we use no third-party analytics in v2.0. See our <a href="{{ route('privacy') }}" class="font-medium text-power-800 underline dark:text-power-100">Privacy Policy</a> for full data handling details.
            </p>
        </div>
    </section>
</x-public-layout>
