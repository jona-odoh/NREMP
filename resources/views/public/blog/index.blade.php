<x-public-layout
    title="News and Insights â€” Rural Electrification Decision Support System"
    description="Updates, methodology notes, and field lessons from Nigeria's Rural Electrification Decision Support System."
    :showRssLink="true"
>
    <!-- Hero -->
    <section class="bg-white py-16 sm:py-20 dark:bg-night-950">
        <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8 space-y-6">
            <div class="max-w-2xl space-y-3">
                <h1 class="font-display text-4xl font-bold text-night-900 dark:text-white sm:text-5xl">News &amp; Insights</h1>
                <p class="text-base text-muted sm:text-lg">
                    Platform releases, methodology guides, and rural electrification field reports from across Nigeria.
                </p>
            </div>

            <!-- Plain text category links + Search -->
            <div class="flex flex-col gap-4 border-b border-border pb-6 sm:flex-row sm:items-center sm:justify-between dark:border-night-800">
                <nav aria-label="Blog categories" class="flex flex-wrap items-center gap-x-6 gap-y-2 text-sm">
                    <a href="{{ route('blog.index') }}" class="font-semibold text-power-800 underline dark:text-power-100">All</a>
                    @foreach($categories as $cat)
                        <a href="{{ route('blog.category', ['slug' => $cat->slug]) }}" class="font-medium text-ink transition hover:text-power-800 dark:text-white dark:hover:text-power-100">
                            {{ $cat->name }}
                        </a>
                    @endforeach
                </nav>

                <form method="GET" action="{{ route('blog.search') }}" class="flex items-center gap-2">
                    <label for="blog_public_search" class="sr-only">Search articles</label>
                    <input
                        id="blog_public_search"
                        name="q"
                        type="search"
                        placeholder="Search articles..."
                        class="w-56 rounded-button border border-border bg-white px-3 py-2 text-sm text-ink focus:border-power-600 focus:outline-none focus:ring-2 focus:ring-power-600 dark:border-night-700 dark:bg-night-900 dark:text-white"
                    >
                    <button type="submit" class="rounded-button bg-power-800 px-4 py-2 text-sm font-semibold text-white transition hover:bg-power-700 focus:outline-none focus:ring-2 focus:ring-power-600">
                        Search
                    </button>
                </form>
            </div>
        </div>
    </section>

    <!-- Featured Post -->
    @if($featured)
        <section class="bg-white pb-16 dark:bg-night-950">
            <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
                <div class="grid grid-cols-1 items-center gap-10 lg:grid-cols-2 lg:gap-14">
                    <div>
                        @if($featured->featured_image)
                            <figure class="space-y-2">
                                <img
                                    src="{{ asset('storage/' . $featured->featured_image) }}"
                                    alt="{{ $featured->featured_image_alt ?: $featured->title }}"
                                    loading="eager"
                                    class="w-full aspect-[16/10] rounded-2xl object-cover"
                                >
                                @if($featured->featured_image_credit)
                                    <figcaption class="text-xs text-muted">{{ $featured->featured_image_credit }}</figcaption>
                                @endif
                            </figure>
                        @else
                            <div class="flex aspect-[16/10] w-full flex-col justify-between rounded-2xl border border-border bg-surface p-8 dark:border-night-800 dark:bg-night-900">
                                <p class="text-xs font-semibold text-power-800 dark:text-power-100">Featured Briefing</p>
                                <p class="font-display text-2xl font-bold text-night-900 dark:text-white">{{ $featured->title }}</p>
                                <p class="text-xs text-muted">Rural Electrification Decision Support System Publication</p>
                            </div>
                        @endif
                    </div>

                    <div class="space-y-4">
                        <p class="text-xs font-semibold text-power-800 dark:text-power-100">
                            {{ $featured->category->name ?? 'News' }}, {{ $featured->reading_time_minutes }} min read
                        </p>
                        <h2 class="font-display text-3xl font-bold text-night-900 dark:text-white">
                            <a href="{{ route('blog.show', ['slug' => $featured->slug]) }}" class="transition hover:text-power-800 dark:hover:text-power-100">
                                {{ $featured->title }}
                            </a>
                        </h2>
                        <p class="text-base leading-relaxed text-muted">{{ $featured->excerpt }}</p>
                        <p class="text-xs text-muted">
                            By {{ $featured->author->name ?? 'Editorial Desk' }}, {{ $featured->published_at?->format('j F Y') }}
                        </p>
                        <div class="flex flex-wrap items-center justify-between gap-4 pt-2">
                            <a
                                href="{{ route('blog.show', ['slug' => $featured->slug]) }}"
                                class="inline-flex items-center gap-2 text-sm font-semibold text-power-800 underline transition hover:text-power-600 dark:text-power-100"
                            >
                                <span>Read article</span>
                                <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M13 7l5 5m0 0l-5 5m5-5H6" />
                                </svg>
                            </a>
                            <x-share-buttons
                                :url="rtrim((string) config('app.url'), '/') . '/blog/' . $featured->slug"
                                :title="$featured->title"
                                :excerpt="$featured->excerpt"
                            />
                        </div>
                    </div>
                </div>
            </div>
        </section>
    @endif

    <!-- Latest Posts (Mixed Layout: plain list rows + 3-col compact row) -->
    <section class="bg-white pb-20 dark:bg-night-950">
        <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8 space-y-12">
            @if($posts->count() > 0)
                @php
                    $items = collect($posts->items());
                    $leadItems = $items->take(2);
                    $restItems = $items->slice(2);
                @endphp

                <div class="space-y-10">
                    @foreach($leadItems as $post)
                        <article class="grid grid-cols-1 gap-6 border-t border-border pt-8 lg:grid-cols-12 dark:border-night-800">
                            <div class="lg:col-span-4">
                                @if($post->featured_image)
                                    <img src="{{ asset('storage/' . $post->featured_image) }}" alt="{{ $post->featured_image_alt ?: $post->title }}" loading="lazy" class="w-full aspect-[16/10] rounded-2xl object-cover">
                                @else
                                    <div class="space-y-1">
                                        <p class="text-xs font-semibold text-power-800 dark:text-power-100">{{ $post->category->name ?? 'News' }}</p>
                                        <p class="text-xs text-muted">{{ $post->published_at?->format('j F Y') }}, {{ $post->reading_time_minutes }} min read</p>
                                    </div>
                                @endif
                            </div>
                            <div class="space-y-2 lg:col-span-8">
                                @if($post->featured_image)
                                    <p class="text-xs font-semibold text-power-800 dark:text-power-100">
                                        {{ $post->category->name ?? 'News' }}, {{ $post->reading_time_minutes }} min read
                                    </p>
                                @endif
                                <h2 class="font-display text-2xl font-bold text-night-900 dark:text-white">
                                    <a href="{{ route('blog.show', ['slug' => $post->slug]) }}" class="transition hover:text-power-800 dark:hover:text-power-100">
                                        {{ $post->title }}
                                    </a>
                                </h2>
                                <p class="text-sm leading-relaxed text-muted">{{ $post->excerpt }}</p>
                                <p class="pt-1 text-xs text-muted">
                                    By {{ $post->author->name ?? 'Editorial Desk' }}, {{ $post->published_at?->format('j F Y') }}
                                </p>
                            </div>
                        </article>
                    @endforeach
                </div>

                @if($restItems->isNotEmpty())
                    <div class="grid grid-cols-1 gap-8 border-t border-border pt-10 md:grid-cols-3 dark:border-night-800">
                        @foreach($restItems as $post)
                            <article class="space-y-2">
                                <p class="text-xs font-semibold text-power-800 dark:text-power-100">
                                    {{ $post->category->name ?? 'News' }}, {{ $post->reading_time_minutes }} min read
                                </p>
                                <h3 class="font-display text-lg font-bold text-night-900 dark:text-white">
                                    <a href="{{ route('blog.show', ['slug' => $post->slug]) }}" class="transition hover:text-power-800 dark:hover:text-power-100">
                                        {{ $post->title }}
                                    </a>
                                </h3>
                                <p class="text-sm leading-relaxed text-muted">{{ $post->excerpt }}</p>
                                <p class="text-xs text-muted">{{ $post->published_at?->format('j M Y') }}</p>
                            </article>
                        @endforeach
                    </div>
                @endif

                @if($posts->hasPages())
                    <div class="flex items-center justify-between border-t border-border pt-6 text-sm dark:border-night-800">
                        <div>
                            @if($posts->previousPageUrl())
                                <a href="{{ $posts->previousPageUrl() }}" class="font-semibold text-power-800 underline dark:text-power-100">Previous</a>
                            @endif
                        </div>
                        <div>
                            @if($posts->nextPageUrl())
                                <a href="{{ $posts->nextPageUrl() }}" class="font-semibold text-power-800 underline dark:text-power-100">Next</a>
                            @endif
                        </div>
                    </div>
                @endif
            @elseif(! $featured)
                <p class="py-12 text-center text-sm text-muted">No published articles yet.</p>
            @endif
        </div>
    </section>
</x-public-layout>
