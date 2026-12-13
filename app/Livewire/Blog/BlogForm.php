<?php

namespace App\Livewire\Blog;

use App\Models\BlogCategory;
use App\Models\BlogPost;
use App\Models\User;
use App\Scopes\TenantScope;
use App\Services\BlogService;
use App\Services\TenantContext;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Livewire\WithFileUploads;

#[Layout('layouts.app')]
class BlogForm extends Component
{
    use WithFileUploads;

    public ?int $postId = null;

    public string $title = '';

    public string $slug = '';

    public string $excerpt = '';

    public ?int $category_id = null;

    public string $tagsInput = '';

    /** @var mixed */
    public $featured_image = null;

    public ?string $existingImagePath = null;

    public string $featured_image_alt = '';

    public string $featured_image_credit = '';

    public string $content = '';

    public string $status = BlogPost::STATUS_DRAFT;

    public string $published_at = '';

    public bool $is_featured = false;

    public bool $is_global = false;

    public string $meta_title = '';

    public string $meta_description = '';

    public bool $isSuperAdminContext = false;

    public ?string $tenantSlug = null;

    public function mount(TenantContext $tenantContext, BlogService $blogService, BlogPost|int|null $post = null): void
    {
        /** @var User|null $user */
        $user = Auth::user();
        abort_if($user === null, 403);

        $blogService->seedDefaultCategories();

        $this->isSuperAdminContext = $user->isSuperAdmin() && request()->is('super-admin/*');
        $this->tenantSlug = $tenantContext->get()->slug ?? $user->tenant?->slug;

        if ($post !== null) {
            $model = $post instanceof BlogPost
                ? $post
                : BlogPost::withoutGlobalScope(TenantScope::class)->findOrFail($post);

            abort_unless(Gate::forUser($user)->allows('update', $model), 403);

            $this->postId = $model->id;
            $this->title = $model->title;
            $this->slug = $model->slug;
            $this->excerpt = $model->excerpt;
            $this->category_id = $model->category_id;
            $this->tagsInput = $model->tags()->pluck('name')->implode(', ');
            $this->existingImagePath = $model->featured_image;
            $this->featured_image_alt = $model->featured_image_alt;
            $this->featured_image_credit = $model->featured_image_credit ?? '';
            $this->content = $model->content;
            $this->status = $model->status;
            $this->published_at = $model->published_at?->format('Y-m-d\TH:i') ?? now()->format('Y-m-d\TH:i');
            $this->is_featured = $model->is_featured;
            $this->is_global = $model->tenant_id === null;
            $this->meta_title = $model->meta_title ?? '';
            $this->meta_description = $model->meta_description ?? '';
        } else {
            abort_unless(Gate::forUser($user)->allows('create', BlogPost::class), 403);
            $this->published_at = now()->format('Y-m-d\TH:i');
            $this->is_global = $user->isSuperAdmin();
            $this->category_id = BlogCategory::query()->where('is_active', true)->orderBy('sort_order')->value('id');
        }
    }

    public function updatedTitle(): void
    {
        if ($this->postId === null || $this->slug === '') {
            $this->slug = Str::slug($this->title);
        }
    }

    public function saveDraft(BlogService $blogService): mixed
    {
        return $this->persist($blogService, BlogPost::STATUS_DRAFT);
    }

    public function publish(BlogService $blogService): mixed
    {
        /** @var User $user */
        $user = Auth::user();
        abort_unless(Gate::forUser($user)->allows('publish', BlogPost::class), 403);

        return $this->persist($blogService, BlogPost::STATUS_PUBLISHED);
    }

    private function persist(BlogService $blogService, string $targetStatus): mixed
    {
        /** @var User $user */
        $user = Auth::user();

        $hasImage = $this->featured_image !== null || ($this->existingImagePath !== null && $this->existingImagePath !== '');

        $this->validate([
            'title' => ['required', 'string', 'min:5', 'max:200'],
            'slug' => ['nullable', 'string', 'max:220'],
            'excerpt' => ['required', 'string', 'min:10', 'max:200'],
            'category_id' => ['required', 'integer', 'exists:blog_categories,id'],
            'content' => ['required', 'string', 'min:300'],
            'featured_image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'featured_image_alt' => [$hasImage ? 'required' : 'nullable', 'string', 'max:255'],
            'featured_image_credit' => ['nullable', 'string', 'max:180'],
            'published_at' => ['nullable', 'date'],
            'meta_title' => ['nullable', 'string', 'max:200'],
            'meta_description' => ['nullable', 'string', 'max:320'],
        ], [
            'featured_image_alt.required' => 'Alt text is required whenever a featured image is attached.',
        ]);

        // Enforce tenant ownership for non-global managers
        $canManageGlobal = Gate::forUser($user)->allows('manageGlobal', BlogPost::class);
        $tenantId = ($this->is_global && $canManageGlobal) ? null : $user->tenant_id;

        $imagePath = $this->existingImagePath;
        if ($this->featured_image !== null && is_object($this->featured_image) && method_exists($this->featured_image, 'store')) {
            $folder = $this->tenantSlug ?? 'platform';
            $stored = $this->featured_image->store("{$folder}/blog", 'public');
            $imagePath = is_string($stored) ? $stored : $imagePath;
        }

        $tags = array_values(array_filter(array_map('trim', explode(',', $this->tagsInput))));

        $payload = [
            'tenant_id' => $tenantId,
            'category_id' => $this->category_id,
            'title' => $this->title,
            'slug' => $this->slug,
            'excerpt' => $this->excerpt,
            'content' => $this->content,
            'featured_image' => $imagePath,
            'featured_image_alt' => $this->featured_image_alt,
            'featured_image_credit' => $this->featured_image_credit,
            'status' => $targetStatus,
            'published_at' => $this->published_at,
            'is_featured' => $this->is_featured,
            'meta_title' => $this->meta_title,
            'meta_description' => $this->meta_description,
        ];

        if ($this->postId !== null) {
            $existing = BlogPost::withoutGlobalScope(TenantScope::class)->findOrFail($this->postId);
            abort_unless(Gate::forUser($user)->allows('update', $existing), 403);
            $saved = $blogService->updatePost($existing, $user, $payload, $tags);
        } else {
            $saved = $blogService->createPost($user, $payload, $tags);
        }

        session()->flash('status', $saved->status === BlogPost::STATUS_PUBLISHED ? 'Article published.' : 'Draft saved.');

        $indexRoute = $this->isSuperAdminContext
            ? route('super-admin.blog.index')
            : ($this->tenantSlug !== null
                ? route('tenant.path.blog.index', ['tenantSlug' => $this->tenantSlug])
                : route('blog.index'));

        return redirect()->to($indexRoute);
    }

    public function render(BlogService $blogService): View
    {
        /** @var User $user */
        $user = Auth::user();

        return view('livewire.blog.blog-form', [
            'categories' => BlogCategory::query()->where('is_active', true)->orderBy('sort_order')->get(['id', 'name']),
            'canPublish' => Gate::forUser($user)->allows('publish', BlogPost::class),
            'canManageGlobal' => Gate::forUser($user)->allows('manageGlobal', BlogPost::class),
            'previewHtml' => $blogService->renderMarkdown($this->content),
            'backUrl' => $this->isSuperAdminContext
                ? route('super-admin.blog.index')
                : ($this->tenantSlug !== null ? route('tenant.path.blog.index', ['tenantSlug' => $this->tenantSlug]) : route('blog.index')),
        ]);
    }
}
