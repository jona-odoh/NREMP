<?php

use App\Enums\UserStatus;
use App\Models\BlogCategory;
use App\Models\BlogPost;
use App\Models\User;
use App\Scopes\TenantScope;
use App\Services\BlogService;
use Database\Seeders\BlogSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('public blog index, single post, category, search, RSS feed, and sitemap return published posts and hide drafts', function () {
    $author = User::withoutGlobalScope(TenantScope::class)->create([
        'tenant_id' => null,
        'name' => 'REMP Admin',
        'email' => 'admin@remp.com.ng',
        'password' => bcrypt('password'),
        'status' => UserStatus::Active,
    ]);

    app(BlogSeeder::class)->run();

    $newsCat = BlogCategory::query()->where('slug', 'news')->firstOrFail();

    app(BlogService::class)->createPost($author, [
        'tenant_id' => null,
        'category_id' => $newsCat->id,
        'title' => 'Internal Unpublished Draft Article',
        'excerpt' => 'This draft must never appear publicly.',
        'content' => str_repeat('Draft content for verification purposes. ', 15),
        'status' => BlogPost::STATUS_DRAFT,
    ]);

    $this->get('/blog')
        ->assertOk()
        ->assertSee('News & Insights')
        ->assertSee('REMP launches national rural electrification planning platform')
        ->assertDontSee('Internal Unpublished Draft Article');

    $this->get('/blog/remp-launches-national-rural-electrification-planning-platform')
        ->assertOk()
        ->assertSee('REMP launches national rural electrification planning platform')
        ->assertSee('Share on X')
        ->assertSee('Back to News');

    $this->get('/blog/internal-unpublished-draft-article')->assertNotFound();

    $this->get('/blog/category/energy-insights')
        ->assertOk()
        ->assertSee('How REMP calculates demand and FRD scores')
        ->assertDontSee('Kogi pilot: What we learned');

    $this->get('/blog/search?q=FRD')
        ->assertOk()
        ->assertSee('How REMP calculates demand and FRD scores');

    $rss = $this->get('/blog/feed.xml')->assertOk();
    expect((string) $rss->getContent())->toContain('<rss version="2.0">');
    expect((string) $rss->getContent())->toContain('remp-launches-national-rural-electrification-planning-platform');
    expect((string) $rss->getContent())->not->toContain('Internal Unpublished Draft Article');

    $sitemap = $this->get('/sitemap.xml')->assertOk();
    expect((string) $sitemap->getContent())->toContain('<urlset');
    expect((string) $sitemap->getContent())->toContain('/blog/how-remp-calculates-demand-and-frd-scores');
});
