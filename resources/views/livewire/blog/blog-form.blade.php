<div class="space-y-6" x-data="{ tab: 'write' }">
    <x-page-header
        :title="$postId ? 'Edit Article' : 'Create Article'"
        subtitle="Write in plain text or Markdown. Only Super Admin, Federal Admin, and State Admin can publish."
    >
        <x-slot:actions>
            <x-button variant="secondary" :href="$backUrl">Back to Posts</x-button>
        </x-slot:actions>
    </x-page-header>

    <form wire:submit="saveDraft" class="space-y-6">
        <div class="grid grid-cols-1 gap-6 lg:grid-cols-3">
            <!-- Main Editor -->
            <div class="space-y-5 lg:col-span-2">
                <x-card class="space-y-4">
                    <div>
                        <label for="post_title" class="mb-1 block text-sm font-medium text-ink dark:text-white">Title *</label>
                        <x-input id="post_title" type="text" wire:model.live.debounce.300ms="title" placeholder="Article headline" required />
                        @error('title') <p class="mt-1 text-xs text-danger">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label for="post_slug" class="mb-1 block text-xs font-medium text-muted">URL Slug</label>
                        <x-input id="post_slug" type="text" wire:model="slug" placeholder="auto-generated-from-title" />
                        <p class="mt-1 text-xs text-muted">Public URL: {{ url('/blog') }}/{{ $slug ?: 'article-slug' }}</p>
                    </div>

                    <div>
                        <div class="mb-1 flex items-center justify-between">
                            <label for="post_excerpt" class="text-sm font-medium text-ink dark:text-white">Excerpt *</label>
                            <span class="text-xs text-muted">{{ strlen($excerpt) }}/200</span>
                        </div>
                        <x-textarea id="post_excerpt" wire:model.live="excerpt" rows="2" maxlength="200" placeholder="Short summary for blog index and SEO (max 200 chars)" required />
                        @error('excerpt') <p class="mt-1 text-xs text-danger">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <div class="mb-2 flex items-center justify-between">
                            <label for="post_content" class="text-sm font-medium text-ink dark:text-white">Content * (Markdown supported, min 300 chars)</label>
                            <div class="inline-flex rounded-button border border-border p-0.5 text-xs">
                                <button type="button" @click="tab = 'write'" :class="tab === 'write' ? 'bg-power-800 text-white' : 'text-muted'" class="rounded px-2.5 py-1 font-medium">Write</button>
                                <button type="button" @click="tab = 'preview'" :class="tab === 'preview' ? 'bg-power-800 text-white' : 'text-muted'" class="rounded px-2.5 py-1 font-medium">Preview</button>
                            </div>
                        </div>

                        <div x-show="tab === 'write'">
                            <x-textarea id="post_content" wire:model.live.debounce.400ms="content" rows="14" placeholder="Use ## Headings, **bold**, and - bullet lists..." required />
                        </div>
                        <div x-show="tab === 'preview'" x-cloak class="min-h-64 rounded-button border border-border bg-surface p-4 text-sm leading-relaxed space-y-3 dark:border-night-700 dark:bg-night-950">
                            {!! $previewHtml !!}
                        </div>
                        @error('content') <p class="mt-1 text-xs text-danger">{{ $message }}</p> @enderror
                    </div>
                </x-card>

                <x-card class="space-y-4">
                    <h3 class="font-display text-sm font-semibold text-ink dark:text-white">SEO Metadata (Optional)</h3>
                    <div>
                        <div class="mb-1 flex items-center justify-between">
                            <label for="post_meta_title" class="text-xs font-medium text-muted">Meta Title</label>
                            <span class="text-xs text-muted">{{ strlen($meta_title) }}/200</span>
                        </div>
                        <x-input id="post_meta_title" type="text" wire:model="meta_title" placeholder="Defaults to article title" />
                    </div>
                    <div>
                        <div class="mb-1 flex items-center justify-between">
                            <label for="post_meta_description" class="text-xs font-medium text-muted">Meta Description</label>
                            <span class="text-xs text-muted">{{ strlen($meta_description) }}/320</span>
                        </div>
                        <x-textarea id="post_meta_description" wire:model="meta_description" rows="2" placeholder="Defaults to article excerpt" />
                    </div>
                </x-card>
            </div>

            <!-- Sidebar Settings -->
            <div class="space-y-5">
                <x-card class="space-y-4">
                    <div>
                        <label for="post_category" class="mb-1 block text-sm font-medium text-ink dark:text-white">Category *</label>
                        <x-select id="post_category" wire:model="category_id" required>
                            @foreach($categories as $cat)
                                <option value="{{ $cat->id }}">{{ $cat->name }}</option>
                            @endforeach
                        </x-select>
                        @error('category_id') <p class="mt-1 text-xs text-danger">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label for="post_tags" class="mb-1 block text-sm font-medium text-ink dark:text-white">Tags (comma separated, max 5)</label>
                        <x-input id="post_tags" type="text" wire:model="tagsInput" placeholder="Solar, Mini-Grid, Kogi" />
                    </div>

                    <div>
                        <label for="post_published_at" class="mb-1 block text-sm font-medium text-ink dark:text-white">Publish Date</label>
                        <x-input id="post_published_at" type="datetime-local" wire:model="published_at" />
                        <p class="mt-1 text-xs text-muted">Future dates stay in Draft until scheduled publish time.</p>
                    </div>

                    <div class="space-y-2 pt-1">
                        <label for="post_featured" class="flex items-center gap-2 text-sm text-ink dark:text-white">
                            <input id="post_featured" type="checkbox" wire:model="is_featured" class="h-4 w-4 rounded border-border text-power-800 focus:ring-2 focus:ring-power-600">
                            <span>Feature on Blog hero</span>
                        </label>

                        @if($canManageGlobal)
                            <label for="post_global" class="flex items-center gap-2 text-sm text-ink dark:text-white">
                                <input id="post_global" type="checkbox" wire:model="is_global" class="h-4 w-4 rounded border-border text-power-800 focus:ring-2 focus:ring-power-600">
                                <span>Publish as Global Platform Post</span>
                            </label>
                        @endif
                    </div>
                </x-card>

                <x-card class="space-y-4">
                    <h3 class="font-display text-sm font-semibold text-ink dark:text-white">Featured Image</h3>
                    @if($existingImagePath)
                        <img src="{{ asset('storage/' . $existingImagePath) }}" alt="{{ $featured_image_alt ?: $title }}" class="w-full aspect-[16/10] rounded-button object-cover">
                    @endif
                    <div>
                        <label for="post_image" class="mb-1 block text-xs font-medium text-muted">Upload Image (JPG/PNG/WebP, max 2MB)</label>
                        <input id="post_image" type="file" wire:model="featured_image" accept="image/jpeg,image/png,image/webp" class="block w-full text-xs text-ink dark:text-white">
                        @error('featured_image') <p class="mt-1 text-xs text-danger">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label for="post_image_alt" class="mb-1 block text-xs font-medium text-muted">Image Alt Text (required if image set)</label>
                        <x-input id="post_image_alt" type="text" wire:model="featured_image_alt" placeholder="Describe the image clearly" />
                        @error('featured_image_alt') <p class="mt-1 text-xs text-danger">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label for="post_image_credit" class="mb-1 block text-xs font-medium text-muted">Image Credit (Optional)</label>
                        <x-input id="post_image_credit" type="text" wire:model="featured_image_credit" placeholder="Photo: Unsplash" />
                    </div>
                </x-card>

                <div class="flex flex-col gap-2">
                    @if($canPublish)
                        <x-button type="button" wire:click="publish" variant="primary" class="w-full">Publish Article</x-button>
                    @endif
                    <x-button type="submit" variant="secondary" class="w-full">Save Draft</x-button>
                    @if($postId && $slug)
                        <a href="{{ route('blog.show', ['slug' => $slug]) }}" target="_blank" class="rounded-button border border-border px-4 py-2 text-center text-xs font-semibold text-power-800 hover:bg-surface dark:border-night-700 dark:text-power-100">
                            Preview Public Page
                        </a>
                    @endif
                </div>
            </div>
        </div>
    </form>
</div>
