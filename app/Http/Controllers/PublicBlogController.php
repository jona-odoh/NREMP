<?php

namespace App\Http\Controllers;

use App\Models\BlogCategory;
use App\Models\BlogPost;
use App\Models\BlogPostTag;
use App\Scopes\TenantScope;
use App\Services\BlogService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class PublicBlogController extends Controller
{
    public function __construct(
        private readonly BlogService $blogService,
    ) {}

    public function index(): View
    {
        $categories = BlogCategory::query()
            ->where('is_active', true)
            ->orderBy('sort_order')
            ->get(['id', 'name', 'slug']);

        $featured = BlogPost::withoutGlobalScope(TenantScope::class)
            ->published()
            ->where('is_featured', true)
            ->with(['category:id,name,slug', 'author:id,name'])
            ->latest('published_at')
            ->first();

        $posts = BlogPost::withoutGlobalScope(TenantScope::class)
            ->published()
            ->when($featured !== null, fn ($q) => $q->where('id', '!=', $featured->id))
            ->with(['category:id,name,slug', 'author:id,name'])
            ->latest('published_at')
            ->simplePaginate(9);

        return view('public.blog.index', [
            'categories' => $categories,
            'featured' => $featured,
            'posts' => $posts,
        ]);
    }

    public function show(string $slug): View
    {
        $post = BlogPost::withoutGlobalScope(TenantScope::class)
            ->published()
            ->where('slug', $slug)
            ->with(['category:id,name,slug', 'author:id,name', 'tags:id,name,slug'])
            ->firstOrFail();

        $views = $this->blogService->incrementViews($post);
        $renderedHtml = $this->blogService->renderMarkdown($post->content);

        $related = BlogPost::withoutGlobalScope(TenantScope::class)
            ->published()
            ->where('category_id', $post->category_id)
            ->where('id', '!=', $post->id)
            ->latest('published_at')
            ->limit(3)
            ->get(['id', 'title', 'slug', 'published_at']);

        $canonicalUrl = rtrim((string) config('app.url'), '/').'/blog/'.$post->slug;

        return view('public.blog.show', [
            'post' => $post,
            'views' => $views,
            'renderedHtml' => $renderedHtml,
            'related' => $related,
            'canonicalUrl' => $canonicalUrl,
        ]);
    }

    public function category(string $slug): View
    {
        $category = BlogCategory::query()->where('slug', $slug)->where('is_active', true)->firstOrFail();
        $categories = BlogCategory::query()->where('is_active', true)->orderBy('sort_order')->get(['id', 'name', 'slug']);

        $totalCount = BlogPost::withoutGlobalScope(TenantScope::class)
            ->published()
            ->where('category_id', $category->id)
            ->count();

        $posts = BlogPost::withoutGlobalScope(TenantScope::class)
            ->published()
            ->where('category_id', $category->id)
            ->with(['category:id,name,slug', 'author:id,name'])
            ->latest('published_at')
            ->simplePaginate(9);

        return view('public.blog.category', [
            'category' => $category,
            'categories' => $categories,
            'totalCount' => $totalCount,
            'posts' => $posts,
        ]);
    }

    public function tag(string $slug): View
    {
        $tag = BlogPostTag::query()->where('slug', $slug)->firstOrFail();
        $categories = BlogCategory::query()->where('is_active', true)->orderBy('sort_order')->get(['id', 'name', 'slug']);

        $base = BlogPost::withoutGlobalScope(TenantScope::class)
            ->published()
            ->whereHas('tags', fn ($q) => $q->where('blog_post_tags.id', $tag->id));

        $totalCount = (clone $base)->count();

        $posts = $base
            ->with(['category:id,name,slug', 'author:id,name'])
            ->latest('published_at')
            ->simplePaginate(9);

        return view('public.blog.tag', [
            'tag' => $tag,
            'categories' => $categories,
            'totalCount' => $totalCount,
            'posts' => $posts,
        ]);
    }

    public function search(Request $request): View
    {
        $query = trim((string) $request->query('q', ''));
        $categories = BlogCategory::query()->where('is_active', true)->orderBy('sort_order')->get(['id', 'name', 'slug']);

        $posts = BlogPost::withoutGlobalScope(TenantScope::class)
            ->published()
            ->when($query !== '', function ($q) use ($query): void {
                $term = '%'.$query.'%';
                $q->where(function ($sub) use ($term): void {
                    $sub->where('title', 'like', $term)
                        ->orWhere('excerpt', 'like', $term)
                        ->orWhere('content', 'like', $term);
                });
            }, fn ($q) => $q->whereRaw('1 = 0'))
            ->with(['category:id,name,slug', 'author:id,name'])
            ->latest('published_at')
            ->simplePaginate(9)
            ->withQueryString();

        return view('public.blog.search', [
            'query' => $query,
            'categories' => $categories,
            'posts' => $posts,
        ]);
    }

    public function feed(): Response
    {
        $posts = BlogPost::withoutGlobalScope(TenantScope::class)
            ->published()
            ->latest('published_at')
            ->limit(20)
            ->get(['title', 'slug', 'excerpt', 'published_at', 'updated_at']);

        $appUrl = rtrim((string) config('app.url'), '/');
        $xml = view('public.blog.feed', [
            'posts' => $posts,
            'appUrl' => $appUrl,
        ])->render();

        return response($xml, 200, ['Content-Type' => 'application/rss+xml; charset=UTF-8']);
    }

    public function sitemap(): Response
    {
        $appUrl = rtrim((string) config('app.url'), '/');
        $staticPaths = [
            '/',
            '/how-it-works',
            '/features',
            '/blog',
            '/pricing',
            '/api-docs',
            '/contact',
            '/terms',
            '/privacy',
            '/cookies',
            '/refund-policy',
            '/report',
            '/track',
            '/register-tenant',
        ];

        $posts = BlogPost::withoutGlobalScope(TenantScope::class)
            ->published()
            ->latest('published_at')
            ->get(['slug', 'updated_at']);

        $xml = view('public.sitemap', [
            'appUrl' => $appUrl,
            'staticPaths' => $staticPaths,
            'posts' => $posts,
        ])->render();

        return response($xml, 200, ['Content-Type' => 'application/xml; charset=UTF-8']);
    }
}
