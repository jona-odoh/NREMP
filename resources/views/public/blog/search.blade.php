<x-public-layout
    :title="'Search results for ' . $query . ' â€” Rural Electrification Decision Support System'"
    description="Search published Rural Electrification Decision Support System news and rural electrification insights."
    :showRssLink="true"
>
    <section class="bg-white py-16 sm:py-20 dark:bg-night-950">
        <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8 space-y-8">
            <div class="space-y-3">
                <a href="{{ route('blog.index') }}" class="text-sm font-semibold text-power-800 underline dark:text-power-100">Back to News</a>
                <h1 class="font-display text-3xl font-bold text-night-900 dark:text-white sm:text-4xl">
                    Search results for '{{ $query }}'
                </h1>
            </div>

            <form method="GET" action="{{ route('blog.search') }}" class="flex max-w-md items-center gap-2">
                <label for="blog_search_again" class="sr-only">Search articles</label>
                <input
                    id="blog_search_again"
                    name="q"
                    type="search"
                    value="{{ $query }}"
                    placeholder="Search articles..."
                    class="flex-1 rounded-button border border-border bg-white px-3 py-2 text-sm text-ink focus:border-power-600 focus:outline-none focus:ring-2 focus:ring-power-600 dark:border-night-700 dark:bg-night-900 dark:text-white"
                >
                <button type="submit" class="rounded-button bg-power-800 px-4 py-2 text-sm font-semibold text-white transition hover:bg-power-700">
                    Search
                </button>
            </form>

            <div class="space-y-8">
                @forelse($posts as $post)
                    <article class="space-y-2 border-b border-border pb-6 dark:border-night-800">
                        <p class="text-xs font-semibold text-power-800 dark:text-power-100">{{ $post->category->name ?? 'News' }}, {{ $post->published_at?->format('j F Y') }}</p>
                        <h2 class="font-display text-2xl font-bold text-night-900 dark:text-white">
                            <a href="{{ route('blog.show', ['slug' => $post->slug]) }}" class="transition hover:text-power-800 dark:hover:text-power-100">{{ $post->title }}</a>
                        </h2>
                        <p class="text-sm text-muted">{{ $post->excerpt }}</p>
                    </article>
                @empty
                    <div class="space-y-2 py-8">
                        <p class="text-base text-muted">No articles found â€” try another term.</p>
                        <a href="{{ route('blog.index') }}" class="text-sm font-semibold text-power-800 underline dark:text-power-100">Browse all articles</a>
                    </div>
                @endforelse
            </div>
        </div>
    </section>
</x-public-layout>
