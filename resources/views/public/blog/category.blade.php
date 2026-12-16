<x-public-layout
    :title="$category->name . ' â€” News and Insights â€” Rural Electrification Decision Support System'"
    :description="$category->description ?: 'Articles in ' . $category->name . ' on Rural Electrification Decision Support System.'"
    :showRssLink="true"
>
    <section class="bg-white py-16 sm:py-20 dark:bg-night-950">
        <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8 space-y-8">
            <div class="space-y-3">
                <a href="{{ route('blog.index') }}" class="text-sm font-semibold text-power-800 underline dark:text-power-100">Back to News</a>
                <h1 class="font-display text-4xl font-bold text-night-900 dark:text-white">{{ $category->name }}</h1>
                <p class="text-sm text-muted">{{ $totalCount }} {{ \Illuminate\Support\Str::plural('article', $totalCount) }}</p>
            </div>

            <nav aria-label="Blog categories" class="flex flex-wrap items-center gap-x-6 gap-y-2 border-b border-border pb-4 text-sm dark:border-night-800">
                <a href="{{ route('blog.index') }}" class="font-medium text-ink hover:text-power-800 dark:text-white">All</a>
                @foreach($categories as $cat)
                    <a href="{{ route('blog.category', ['slug' => $cat->slug]) }}" class="{{ $cat->id === $category->id ? 'font-semibold text-power-800 underline dark:text-power-100' : 'font-medium text-ink hover:text-power-800 dark:text-white' }}">
                        {{ $cat->name }}
                    </a>
                @endforeach
            </nav>

            <div class="space-y-8">
                @forelse($posts as $post)
                    <article class="space-y-2 border-b border-border pb-6 dark:border-night-800">
                        <p class="text-xs font-semibold text-power-800 dark:text-power-100">{{ $post->published_at?->format('j F Y') }}, {{ $post->reading_time_minutes }} min read</p>
                        <h2 class="font-display text-2xl font-bold text-night-900 dark:text-white">
                            <a href="{{ route('blog.show', ['slug' => $post->slug]) }}" class="transition hover:text-power-800 dark:hover:text-power-100">{{ $post->title }}</a>
                        </h2>
                        <p class="text-sm text-muted">{{ $post->excerpt }}</p>
                    </article>
                @empty
                    <p class="text-sm text-muted">No articles in this category yet.</p>
                @endforelse
            </div>

            @if($posts->hasPages())
                <div class="flex items-center justify-between pt-4 text-sm">
                    <div>@if($posts->previousPageUrl()) <a href="{{ $posts->previousPageUrl() }}" class="font-semibold text-power-800 underline">Previous</a> @endif</div>
                    <div>@if($posts->nextPageUrl()) <a href="{{ $posts->nextPageUrl() }}" class="font-semibold text-power-800 underline">Next</a> @endif</div>
                </div>
            @endif
        </div>
    </section>
</x-public-layout>
