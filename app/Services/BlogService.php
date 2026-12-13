<?php

namespace App\Services;

use App\Models\BlogCategory;
use App\Models\BlogPost;
use App\Models\BlogPostTag;
use App\Models\User;
use App\Scopes\TenantScope;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class BlogService
{
    public const CACHE_LANDING_LATEST = 'public:landing:latest_posts';

    public const CACHE_DIRTY_VIEWS_KEY = 'blog:views:dirty_ids';

    public function calculateReadingTime(string $content): int
    {
        $words = str_word_count(strip_tags($content));

        return max(1, (int) ceil($words / 200));
    }

    public function generateSlug(string $title, ?int $ignorePostId = null): string
    {
        $base = Str::slug($title);
        if ($base === '') {
            $base = 'article';
        }

        $candidate = $base;
        $counter = 2;

        while (
            BlogPost::withoutGlobalScope(TenantScope::class)
                ->where('slug', $candidate)
                ->when($ignorePostId !== null, fn ($q) => $q->where('id', '!=', $ignorePostId))
                ->exists()
        ) {
            $candidate = "{$base}-{$counter}";
            $counter++;
        }

        return $candidate;
    }

    /**
     * @param  array<string, mixed>  $data
     * @param  list<string>  $tagNames
     */
    public function createPost(User $author, array $data, array $tagNames = []): BlogPost
    {
        /** @var BlogPost $post */
        $post = DB::transaction(function () use ($author, $data, $tagNames): BlogPost {
            $tenantId = array_key_exists('tenant_id', $data) ? $data['tenant_id'] : $author->tenant_id;
            $rawSlug = isset($data['slug']) && trim((string) $data['slug']) !== ''
                ? trim((string) $data['slug'])
                : (string) $data['title'];

            $slug = $this->generateSlug($rawSlug);
            $status = (string) ($data['status'] ?? BlogPost::STATUS_DRAFT);
            $publishedAt = isset($data['published_at']) && $data['published_at'] !== ''
                ? Carbon::parse((string) $data['published_at'])
                : null;

            // Scheduled posts stay draft until published_at arrives
            if ($status === BlogPost::STATUS_PUBLISHED && $publishedAt !== null && $publishedAt->isFuture()) {
                $status = BlogPost::STATUS_DRAFT;
            } elseif ($status === BlogPost::STATUS_PUBLISHED && $publishedAt === null) {
                $publishedAt = now();
            }

            $isFeatured = (bool) ($data['is_featured'] ?? false);
            if ($isFeatured) {
                $this->clearFeaturedForTenant($tenantId);
            }

            $post = BlogPost::withoutGlobalScope(TenantScope::class)->create([
                'tenant_id' => $tenantId,
                'author_id' => $author->id,
                'category_id' => (int) $data['category_id'],
                'title' => trim((string) $data['title']),
                'slug' => $slug,
                'excerpt' => Str::limit(trim((string) $data['excerpt']), 200, ''),
                'content' => (string) $data['content'],
                'featured_image' => $data['featured_image'] ?? null,
                'featured_image_alt' => trim((string) ($data['featured_image_alt'] ?? '')),
                'featured_image_credit' => isset($data['featured_image_credit']) && trim((string) $data['featured_image_credit']) !== ''
                    ? trim((string) $data['featured_image_credit'])
                    : null,
                'status' => $status,
                'published_at' => $publishedAt,
                'is_featured' => $isFeatured,
                'meta_title' => isset($data['meta_title']) && trim((string) $data['meta_title']) !== '' ? trim((string) $data['meta_title']) : null,
                'meta_description' => isset($data['meta_description']) && trim((string) $data['meta_description']) !== '' ? trim((string) $data['meta_description']) : null,
                'reading_time_minutes' => $this->calculateReadingTime((string) $data['content']),
                'allow_comments' => false,
            ]);

            $this->syncTags($post, $tagNames);

            return $post;
        });

        $this->clearPublicCaches($post->tenant_id);

        activity('blog')
            ->causedBy($author)
            ->performedOn($post)
            ->withProperties(['tenant_id' => $post->tenant_id, 'status' => $post->status])
            ->log('Blog post created');

        return $post;
    }

    /**
     * @param  array<string, mixed>  $data
     * @param  list<string>  $tagNames
     */
    public function updatePost(BlogPost $post, User $actor, array $data, array $tagNames = []): BlogPost
    {
        $oldImage = $post->featured_image;
        $newImage = $data['featured_image'] ?? $oldImage;

        DB::transaction(function () use ($post, $data, $tagNames, $newImage): void {
            $rawSlug = isset($data['slug']) && trim((string) $data['slug']) !== ''
                ? trim((string) $data['slug'])
                : (string) $data['title'];

            $slug = $rawSlug === $post->slug
                ? $post->slug
                : $this->generateSlug($rawSlug, $post->id);

            $status = (string) ($data['status'] ?? $post->status);
            $publishedAt = isset($data['published_at']) && $data['published_at'] !== ''
                ? Carbon::parse((string) $data['published_at'])
                : $post->published_at;

            if ($status === BlogPost::STATUS_PUBLISHED && $publishedAt !== null && $publishedAt->isFuture()) {
                $status = BlogPost::STATUS_DRAFT;
            } elseif ($status === BlogPost::STATUS_PUBLISHED && $publishedAt === null) {
                $publishedAt = now();
            }

            $isFeatured = (bool) ($data['is_featured'] ?? false);
            if ($isFeatured) {
                $this->clearFeaturedForTenant($post->tenant_id, $post->id);
            }

            $post->forceFill([
                'category_id' => (int) $data['category_id'],
                'title' => trim((string) $data['title']),
                'slug' => $slug,
                'excerpt' => Str::limit(trim((string) $data['excerpt']), 200, ''),
                'content' => (string) $data['content'],
                'featured_image' => $newImage,
                'featured_image_alt' => trim((string) ($data['featured_image_alt'] ?? '')),
                'featured_image_credit' => isset($data['featured_image_credit']) && trim((string) $data['featured_image_credit']) !== ''
                    ? trim((string) $data['featured_image_credit'])
                    : null,
                'status' => $status,
                'published_at' => $publishedAt,
                'is_featured' => $isFeatured,
                'meta_title' => isset($data['meta_title']) && trim((string) $data['meta_title']) !== '' ? trim((string) $data['meta_title']) : null,
                'meta_description' => isset($data['meta_description']) && trim((string) $data['meta_description']) !== '' ? trim((string) $data['meta_description']) : null,
                'reading_time_minutes' => $this->calculateReadingTime((string) $data['content']),
            ])->save();

            $this->syncTags($post, $tagNames);
        });

        if ($oldImage !== null && $oldImage !== '' && $newImage !== $oldImage && Storage::disk('public')->exists($oldImage)) {
            Storage::disk('public')->delete($oldImage);
        }

        $this->clearPublicCaches($post->tenant_id);

        activity('blog')
            ->causedBy($actor)
            ->performedOn($post)
            ->withProperties(['tenant_id' => $post->tenant_id, 'status' => $post->status])
            ->log('Blog post updated');

        return $post->fresh() ?? $post;
    }

    public function publishPost(BlogPost $post, User $actor): BlogPost
    {
        $post->forceFill([
            'status' => BlogPost::STATUS_PUBLISHED,
            'published_at' => $post->published_at !== null && $post->published_at->isPast() ? $post->published_at : now(),
        ])->save();

        $this->clearPublicCaches($post->tenant_id);

        activity('blog')
            ->causedBy($actor)
            ->performedOn($post)
            ->withProperties(['tenant_id' => $post->tenant_id])
            ->log('Blog post published');

        return $post;
    }

    public function unpublishPost(BlogPost $post, User $actor): BlogPost
    {
        $post->forceFill([
            'status' => BlogPost::STATUS_DRAFT,
        ])->save();

        $this->clearPublicCaches($post->tenant_id);

        activity('blog')
            ->causedBy($actor)
            ->performedOn($post)
            ->withProperties(['tenant_id' => $post->tenant_id])
            ->log('Blog post unpublished');

        return $post;
    }

    public function archivePost(BlogPost $post, User $actor): BlogPost
    {
        $post->forceFill([
            'status' => BlogPost::STATUS_ARCHIVED,
            'is_featured' => false,
        ])->save();

        $this->clearPublicCaches($post->tenant_id);

        activity('blog')
            ->causedBy($actor)
            ->performedOn($post)
            ->withProperties(['tenant_id' => $post->tenant_id])
            ->log('Blog post archived');

        return $post;
    }

    public function deletePost(BlogPost $post, User $actor): void
    {
        $tenantId = $post->tenant_id;
        $image = $post->featured_image;
        $title = $post->title;

        $post->delete();

        if ($image !== null && $image !== '' && Storage::disk('public')->exists($image)) {
            Storage::disk('public')->delete($image);
        }

        $this->clearPublicCaches($tenantId);

        activity('blog')
            ->causedBy($actor)
            ->withProperties(['tenant_id' => $tenantId, 'title' => $title])
            ->log('Blog post deleted');
    }

    public function incrementViews(BlogPost $post): int
    {
        $key = "blog:views:{$post->id}";
        $current = (int) Cache::get($key, 0);
        Cache::put($key, $current + 1, now()->addHours(24));

        /** @var list<int> $dirty */
        $dirty = Cache::get(self::CACHE_DIRTY_VIEWS_KEY, []);
        if (! in_array($post->id, $dirty, true)) {
            $dirty[] = $post->id;
            Cache::put(self::CACHE_DIRTY_VIEWS_KEY, $dirty, now()->addHours(24));
        }

        return $post->views_count + $current + 1;
    }

    public function effectiveViews(BlogPost $post): int
    {
        return $post->views_count + (int) Cache::get("blog:views:{$post->id}", 0);
    }

    public function syncCachedViews(): int
    {
        /** @var list<int> $dirty */
        $dirty = Cache::get(self::CACHE_DIRTY_VIEWS_KEY, []);
        $synced = 0;

        foreach ($dirty as $postId) {
            $key = "blog:views:{$postId}";
            $delta = (int) Cache::pull($key, 0);
            if ($delta > 0) {
                BlogPost::withoutGlobalScope(TenantScope::class)
                    ->where('id', $postId)
                    ->increment('views_count', $delta);
                $synced += $delta;
            }
        }

        Cache::forget(self::CACHE_DIRTY_VIEWS_KEY);

        return $synced;
    }

    public function publishScheduledPosts(): int
    {
        $count = BlogPost::withoutGlobalScope(TenantScope::class)
            ->where('status', BlogPost::STATUS_DRAFT)
            ->whereNotNull('published_at')
            ->where('published_at', '<=', now())
            ->update(['status' => BlogPost::STATUS_PUBLISHED]);

        if ($count > 0) {
            Cache::forget(self::CACHE_LANDING_LATEST);
        }

        return $count;
    }

    public function renderMarkdown(string $content): string
    {
        return Str::markdown($content, [
            'html_input' => 'strip',
            'allow_unsafe_links' => false,
        ]);
    }

    /**
     * @return list<array{id: int, title: string, slug: string, excerpt: string, published_at: string, category_name: string}>
     */
    public function getLatestPublishedForLanding(int $limit = 3): array
    {
        /** @var list<array{id: int, title: string, slug: string, excerpt: string, published_at: string, category_name: string}> */
        return Cache::remember(self::CACHE_LANDING_LATEST, now()->addMinutes(10), static function () use ($limit): array {
            return BlogPost::withoutGlobalScope(TenantScope::class)
                ->published()
                ->with('category:id,name')
                ->latest('published_at')
                ->limit($limit)
                ->get(['id', 'category_id', 'title', 'slug', 'excerpt', 'published_at'])
                ->map(static fn (BlogPost $p): array => [
                    'id' => $p->id,
                    'title' => $p->title,
                    'slug' => $p->slug,
                    'excerpt' => $p->excerpt,
                    'published_at' => $p->published_at?->format('j M Y') ?? '',
                    'category_name' => $p->category->name ?? 'News',
                ])
                ->all();
        });
    }

    public function getDraftCount(?int $tenantId = null): int
    {
        $key = 'blog:drafts:'.($tenantId === null ? 'all' : (string) $tenantId);

        return (int) Cache::remember($key, now()->addMinutes(5), static function () use ($tenantId): int {
            return BlogPost::withoutGlobalScope(TenantScope::class)
                ->where('status', BlogPost::STATUS_DRAFT)
                ->when($tenantId !== null, fn ($q) => $q->where('tenant_id', $tenantId))
                ->count();
        });
    }

    public function seedDefaultCategories(): void
    {
        $defaults = [
            ['name' => 'News', 'slug' => 'news', 'description' => 'Platform announcements and national electrification updates.', 'sort_order' => 1],
            ['name' => 'Project Updates', 'slug' => 'project-updates', 'description' => 'Progress updates from State and LGA electrification initiatives.', 'sort_order' => 2],
            ['name' => 'Energy Insights', 'slug' => 'energy-insights', 'description' => 'Methodology notes on demand estimation, solar sizing, and FRD scoring.', 'sort_order' => 3],
            ['name' => 'Press Releases', 'slug' => 'press-releases', 'description' => 'Official statements and partnership announcements.', 'sort_order' => 4],
            ['name' => 'Case Studies', 'slug' => 'case-studies', 'description' => 'Field lessons and pilot outcomes from rural communities.', 'sort_order' => 5],
        ];

        foreach ($defaults as $cat) {
            BlogCategory::query()->updateOrCreate(
                ['slug' => $cat['slug']],
                [
                    'name' => $cat['name'],
                    'description' => $cat['description'],
                    'sort_order' => $cat['sort_order'],
                    'is_active' => true,
                ],
            );
        }
    }

    /**
     * @param  list<string>  $tagNames
     */
    private function syncTags(BlogPost $post, array $tagNames): void
    {
        $ids = [];
        foreach (array_slice($tagNames, 0, 5) as $raw) {
            $name = trim($raw);
            if ($name === '') {
                continue;
            }
            $slug = Str::slug($name);
            if ($slug === '') {
                continue;
            }
            $tag = BlogPostTag::query()->firstOrCreate(
                ['slug' => $slug],
                ['name' => $name],
            );
            $ids[] = $tag->id;
        }

        $post->tags()->sync(array_values(array_unique($ids)));
    }

    private function clearFeaturedForTenant(?int $tenantId, ?int $exceptPostId = null): void
    {
        BlogPost::withoutGlobalScope(TenantScope::class)
            ->when(
                $tenantId === null,
                fn ($q) => $q->whereNull('tenant_id'),
                fn ($q) => $q->where('tenant_id', $tenantId),
            )
            ->when($exceptPostId !== null, fn ($q) => $q->where('id', '!=', $exceptPostId))
            ->where('is_featured', true)
            ->update(['is_featured' => false]);
    }

    private function clearPublicCaches(?int $tenantId = null): void
    {
        Cache::forget(self::CACHE_LANDING_LATEST);
        Cache::forget('blog:drafts:all');
        if ($tenantId !== null) {
            Cache::forget("blog:drafts:{$tenantId}");
        }
    }
}
