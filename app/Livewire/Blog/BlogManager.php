<?php

namespace App\Livewire\Blog;

use App\Models\BlogCategory;
use App\Models\BlogPost;
use App\Models\Tenant;
use App\Models\User;
use App\Scopes\TenantScope;
use App\Services\BlogService;
use App\Services\TenantContext;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts.app')]
class BlogManager extends Component
{
    use WithPagination;

    public string $search = '';

    public string $categoryFilter = '';

    public string $statusFilter = '';

    public string $tenantFilter = '';

    public bool $isSuperAdminContext = false;

    public ?string $tenantSlug = null;

    public function mount(TenantContext $tenantContext): void
    {
        /** @var User|null $user */
        $user = Auth::user();
        abort_if($user === null || ! Gate::forUser($user)->allows('create', BlogPost::class), 403);

        $this->isSuperAdminContext = $user->isSuperAdmin() && request()->is('super-admin/*');
        $this->tenantSlug = $tenantContext->get()->slug ?? $user->tenant?->slug;
    }

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    public function updatedCategoryFilter(): void
    {
        $this->resetPage();
    }

    public function updatedStatusFilter(): void
    {
        $this->resetPage();
    }

    public function updatedTenantFilter(): void
    {
        $this->resetPage();
    }

    public function publish(int $postId, BlogService $blogService): void
    {
        /** @var User $user */
        $user = Auth::user();
        $post = BlogPost::withoutGlobalScope(TenantScope::class)->findOrFail($postId);
        abort_unless(Gate::forUser($user)->allows('publish', $post), 403);

        $blogService->publishPost($post, $user);
        session()->flash('status', "Published \"{$post->title}\".");
    }

    public function unpublish(int $postId, BlogService $blogService): void
    {
        /** @var User $user */
        $user = Auth::user();
        $post = BlogPost::withoutGlobalScope(TenantScope::class)->findOrFail($postId);
        abort_unless(Gate::forUser($user)->allows('publish', $post), 403);

        $blogService->unpublishPost($post, $user);
        session()->flash('status', "Moved \"{$post->title}\" to drafts.");
    }

    public function archive(int $postId, BlogService $blogService): void
    {
        /** @var User $user */
        $user = Auth::user();
        $post = BlogPost::withoutGlobalScope(TenantScope::class)->findOrFail($postId);
        abort_unless(Gate::forUser($user)->allows('update', $post), 403);

        $blogService->archivePost($post, $user);
        session()->flash('status', "Archived \"{$post->title}\".");
    }

    public function deletePost(int $postId, BlogService $blogService): void
    {
        /** @var User $user */
        $user = Auth::user();
        $post = BlogPost::withoutGlobalScope(TenantScope::class)->findOrFail($postId);
        abort_unless(Gate::forUser($user)->allows('delete', $post), 403);

        $blogService->deletePost($post, $user);
        session()->flash('status', 'Post deleted.');
    }

    public function render(BlogService $blogService): View
    {
        /** @var User $user */
        $user = Auth::user();

        $baseQuery = BlogPost::withoutGlobalScope(TenantScope::class);

        if (! $user->isSuperAdmin()) {
            if (Gate::forUser($user)->allows('manageGlobal', BlogPost::class)) {
                $baseQuery->where(function ($q) use ($user): void {
                    $q->whereNull('tenant_id')->orWhere('tenant_id', $user->tenant_id);
                });
            } else {
                $baseQuery->where('tenant_id', $user->tenant_id);
            }
        } elseif ($this->tenantFilter === 'global') {
            $baseQuery->whereNull('tenant_id');
        } elseif ($this->tenantFilter !== '') {
            $baseQuery->where('tenant_id', (int) $this->tenantFilter);
        }

        $stats = [
            'total' => (clone $baseQuery)->count(),
            'published' => (clone $baseQuery)->where('status', BlogPost::STATUS_PUBLISHED)->count(),
            'drafts' => (clone $baseQuery)->where('status', BlogPost::STATUS_DRAFT)->count(),
            'views' => (int) (clone $baseQuery)->sum('views_count'),
        ];

        $posts = (clone $baseQuery)
            ->with(['category:id,name', 'author:id,name', 'tenant:id,name,slug'])
            ->when($this->search !== '', function ($q): void {
                $term = '%'.trim($this->search).'%';
                $q->where('title', 'like', $term);
            })
            ->when($this->categoryFilter !== '', fn ($q) => $q->where('category_id', (int) $this->categoryFilter))
            ->when($this->statusFilter !== '', fn ($q) => $q->where('status', $this->statusFilter))
            ->latest('updated_at')
            ->paginate(15);

        $createUrl = $this->isSuperAdminContext
            ? route('super-admin.blog.create')
            : ($this->tenantSlug !== null
                ? route('tenant.path.blog.create', ['tenantSlug' => $this->tenantSlug])
                : route('blog.manage.create'));

        return view('livewire.blog.blog-manager', [
            'posts' => $posts,
            'stats' => $stats,
            'categories' => BlogCategory::query()->where('is_active', true)->orderBy('sort_order')->get(['id', 'name']),
            'tenants' => $user->isSuperAdmin() ? Tenant::query()->orderBy('name')->get(['id', 'name']) : collect(),
            'canPublish' => Gate::forUser($user)->allows('publish', BlogPost::class),
            'createUrl' => $createUrl,
            'blogService' => $blogService,
        ]);
    }
}
