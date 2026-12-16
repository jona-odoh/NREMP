@php
    $seoTitle = ($post->meta_title ?: $post->title) . ' — Rural Electrification Decision Support System';
    $seoDescription = $post->meta_description ?: $post->excerpt;
    $ogImage = $post->featured_image ? asset('storage/' . $post->featured_image) : null;
@endphp

<x-public-layout
    :title="$seoTitle"
    :description="$seoDescription"
    :ogImage="$ogImage"
    :showRssLink="true"
>
    <article class="bg-white py-12 sm:py-16 dark:bg-night-950">
        <div class="mx-auto max-w-3xl px-4 sm:px-6 lg:px-8 space-y-8">
            <div>
                <a href="{{ route('blog.index') }}" class="text-sm font-semibold text-power-800 underline transition hover:text-power-600 dark:text-power-100">
                    Back to News
                </a>
            </div>

            <header class="space-y-4">
                <p class="text-xs font-semibold text-power-800 dark:text-power-100">
                    <a href="{{ route('blog.category', ['slug' => $post->category->slug ?? 'news']) }}" class="hover:underline">
                        {{ $post->category->name ?? 'News' }}
                    </a>
                </p>

                <h1 class="font-display text-3xl font-bold leading-tight text-night-900 dark:text-white sm:text-4xl">
                    {{ $post->title }}
                </h1>

                <p class="text-sm text-muted">
                    {{ $post->author->name ?? 'Editorial Desk' }}, {{ $post->published_at?->format('j F Y') }}, {{ $post->reading_time_minutes }} min read, {{ number_format($views) }} views
                </p>

                <div class="pt-2">
                    <x-share-buttons :url="$canonicalUrl" :title="$post->title" :excerpt="$post->excerpt" />
                </div>
            </header>

            @if($post->featured_image)
                <figure class="space-y-2">
                    <img
                        src="{{ asset('storage/' . $post->featured_image) }}"
                        alt="{{ $post->featured_image_alt ?: $post->title }}"
                        loading="eager"
                        class="w-full aspect-[16/9] rounded-2xl object-cover"
                    >
                    @if($post->featured_image_credit)
                        <figcaption class="text-xs text-muted">{{ $post->featured_image_credit }}</figcaption>
                    @endif
                </figure>
            @endif

            <div class="space-y-4 text-base leading-relaxed text-ink dark:text-white [&_h2]:mt-8 [&_h2]:font-display [&_h2]:text-2xl [&_h2]:font-bold [&_h3]:mt-6 [&_h3]:font-display [&_h3]:text-xl [&_h3]:font-bold [&_ul]:list-disc [&_ul]:pl-6 [&_ol]:list-decimal [&_ol]:pl-6 [&_a]:text-power-800 [&_a]:underline">
                {!! $renderedHtml !!}
            </div>

            @if($post->tags->isNotEmpty())
                <div class="flex flex-wrap items-center gap-4 pt-4 text-xs text-muted">
                    <span class="font-semibold text-ink dark:text-white">Topics:</span>
                    @foreach($post->tags as $tag)
                        <a href="{{ route('blog.tag', ['slug' => $tag->slug]) }}" class="font-medium text-power-800 underline transition hover:text-power-600 dark:text-power-100">
                            {{ $tag->name }}
                        </a>
                    @endforeach
                </div>
            @endif

            <div class="border-t border-b border-border py-5 dark:border-night-800">
                <x-share-buttons :url="$canonicalUrl" :title="$post->title" :excerpt="$post->excerpt" />
            </div>

            <!-- Plain Author Box -->
            <div class="space-y-1">
                <p class="font-display text-sm font-bold text-night-900 dark:text-white">{{ $post->author->name ?? 'Editorial Desk' }}</p>
                <p class="text-xs text-muted">Rural Electrification Decision Support System</p>
            </div>

            @if($related->isNotEmpty())
                <section class="space-y-4 pt-4">
                    <h2 class="font-display text-xl font-bold text-night-900 dark:text-white">Related articles</h2>
                    <ul class="space-y-3">
                        @foreach($related as $rel)
                            <li class="flex flex-col justify-between gap-1 sm:flex-row sm:items-baseline">
                                <a href="{{ route('blog.show', ['slug' => $rel->slug]) }}" class="font-display text-sm font-semibold text-power-800 underline transition hover:text-power-600 dark:text-power-100">
                                    {{ $rel->title }}
                                </a>
                                <span class="text-xs text-muted shrink-0">{{ $rel->published_at?->format('j M Y') }}</span>
                            </li>
                        @endforeach
                    </ul>
                </section>
            @endif
        </div>
    </article>

    <!-- Solid CTA Banner -->
    <section class="bg-white pb-20 dark:bg-night-950">
        <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
            <div class="rounded-3xl bg-night-900 px-6 py-14 text-center text-white sm:px-12">
                <h2 class="font-display text-2xl font-bold sm:text-4xl">Start planning for your State</h2>
                <p class="mx-auto mt-3 max-w-xl text-sm text-white">Request a guided walkthrough and discuss a tailored deployment for your agency.</p>
                <div class="mt-8 flex flex-wrap justify-center gap-4">
                    <a href="{{ route('contact', ['subject' => 'Pricing Negotiation / Demo Request']) }}" class="rounded-button bg-sun-500 px-5 py-3 text-base font-semibold text-night-900 transition hover:bg-sun-400">
                        Request a Demo
                    </a>
                    <a href="{{ route('contact') }}" class="rounded-button border border-white bg-night-900 px-5 py-3 text-base font-semibold text-white transition hover:bg-night-800">
                        Contact Us
                    </a>
                </div>
            </div>
        </div>
    </section>
</x-public-layout>
