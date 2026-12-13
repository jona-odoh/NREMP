<div class="space-y-6">
    <x-page-header
        title="Blog &amp; News CMS"
        subtitle="Create, schedule, and publish official electrification updates and insights."
    >
        <x-slot:actions>
            <x-button variant="primary" :href="$createUrl">New Post</x-button>
        </x-slot:actions>
    </x-page-header>

    @if(session('status'))
        <div class="rounded-card border border-power-600 bg-power-50 px-4 py-3 text-sm text-power-800">
            {{ session('status') }}
        </div>
    @endif

    <div class="grid grid-cols-2 gap-4 lg:grid-cols-4">
        <x-stat label="Total Posts" :value="number_format($stats['total'])" />
        <x-stat label="Published" :value="number_format($stats['published'])" />
        <x-stat label="Drafts" :value="number_format($stats['drafts'])" />
        <x-stat label="Total Views" :value="number_format($stats['views'])" />
    </div>

    <x-card class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">
        <div>
            <label for="blog_search" class="mb-1 block text-xs font-medium text-muted">Search Title</label>
            <x-input id="blog_search" type="search" wire:model.live.debounce.300ms="search" placeholder="Search articles..." />
        </div>
        <div>
            <label for="blog_category_filter" class="mb-1 block text-xs font-medium text-muted">Category</label>
            <x-select id="blog_category_filter" wire:model.live="categoryFilter">
                <option value="">All Categories</option>
                @foreach($categories as $cat)
                    <option value="{{ $cat->id }}">{{ $cat->name }}</option>
                @endforeach
            </x-select>
        </div>
        <div>
            <label for="blog_status_filter" class="mb-1 block text-xs font-medium text-muted">Status</label>
            <x-select id="blog_status_filter" wire:model.live="statusFilter">
                <option value="">All Statuses</option>
                <option value="draft">Draft</option>
                <option value="published">Published</option>
                <option value="archived">Archived</option>
            </x-select>
        </div>
        @if($tenants->isNotEmpty())
            <div>
                <label for="blog_tenant_filter" class="mb-1 block text-xs font-medium text-muted">Scope / Tenant</label>
                <x-select id="blog_tenant_filter" wire:model.live="tenantFilter">
                    <option value="">All Workspaces</option>
                    <option value="global">Global (Platform)</option>
                    @foreach($tenants as $t)
                        <option value="{{ $t->id }}">{{ $t->name }}</option>
                    @endforeach
                </x-select>
            </div>
        @endif
    </x-card>

    <x-card class="overflow-hidden p-0">
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-border text-sm">
                <thead class="bg-power-50 text-left text-xs font-semibold text-power-800 dark:bg-night-800 dark:text-power-100">
                    <tr>
                        <th class="px-4 py-3">Article</th>
                        <th class="px-4 py-3">Category</th>
                        <th class="px-4 py-3">Status</th>
                        <th class="px-4 py-3 text-right">Views</th>
                        <th class="px-4 py-3">Published</th>
                        <th class="px-4 py-3">Author</th>
                        <th class="px-4 py-3 text-right">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-border">
                    @forelse($posts as $post)
                        @php
                            $editUrl = $isSuperAdminContext
                                ? route('super-admin.blog.edit', ['post' => $post->id])
                                : ($tenantSlug !== null
                                    ? route('tenant.path.blog.edit', ['tenantSlug' => $tenantSlug, 'post' => $post->id])
                                    : route('blog.manage.edit', ['post' => $post->id]));
                        @endphp
                        <tr>
                            <td class="px-4 py-3">
                                <div class="flex items-center gap-3">
                                    @if($post->featured_image)
                                        <img src="{{ asset('storage/' . $post->featured_image) }}" alt="{{ $post->featured_image_alt ?: $post->title }}" class="h-10 w-14 rounded object-cover shrink-0">
                                    @else
                                        <div class="flex h-10 w-14 shrink-0 items-center justify-center rounded bg-surface text-xs font-semibold text-muted dark:bg-night-800">No img</div>
                                    @endif
                                    <div>
                                        <p class="font-medium text-ink dark:text-white">{{ $post->title }}</p>
                                        <p class="text-xs text-muted">{{ $post->tenant?->name ?? 'Global' }}{{ $post->is_featured ? ' — Featured' : '' }}</p>
                                    </div>
                                </div>
                            </td>
                            <td class="px-4 py-3 text-xs text-muted">{{ $post->category?->name ?? '—' }}</td>
                            <td class="px-4 py-3">
                                <x-badge :variant="$post->status === 'published' ? 'success' : ($post->status === 'archived' ? 'neutral' : 'warning')">
                                    {{ ucfirst($post->status) }}
                                </x-badge>
                            </td>
                            <td class="px-4 py-3 text-right font-display">{{ number_format($blogService->effectiveViews($post)) }}</td>
                            <td class="px-4 py-3 text-xs text-muted">{{ $post->published_at?->format('Y-m-d H:i') ?? 'Unscheduled' }}</td>
                            <td class="px-4 py-3 text-xs text-muted">{{ $post->author?->name ?? '—' }}</td>
                            <td class="px-4 py-3 text-right">
                                <div class="flex flex-wrap justify-end gap-2 text-xs">
                                    @if($post->status === 'published')
                                        <a href="{{ route('blog.show', ['slug' => $post->slug]) }}" target="_blank" class="font-medium text-power-800 underline dark:text-power-100">View</a>
                                    @endif
                                    <a href="{{ $editUrl }}" class="font-medium text-ink underline dark:text-white">Edit</a>
                                    @if($canPublish)
                                        @if($post->status !== 'published')
                                            <button type="button" wire:click="publish({{ $post->id }})" class="font-medium text-power-800 underline dark:text-power-100">Publish</button>
                                        @else
                                            <button type="button" wire:click="unpublish({{ $post->id }})" class="font-medium text-muted underline">Unpublish</button>
                                        @endif
                                    @endif
                                    @if($post->status !== 'archived')
                                        <button type="button" wire:click="archive({{ $post->id }})" class="font-medium text-muted underline">Archive</button>
                                    @endif
                                    <button type="button" wire:click="deletePost({{ $post->id }})" wire:confirm="Delete this article permanently?" class="font-medium text-danger underline">Delete</button>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="px-4 py-8 text-center text-muted">No blog posts found. Create your first article.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($posts->hasPages())
            <div class="border-t border-border px-4 py-3">
                {{ $posts->links() }}
            </div>
        @endif
    </x-card>
</div>
