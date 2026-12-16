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
        'name' => 'System Admin',
        'email' => 'admin@redss.com.ng',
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
        ->assertSee('Rural Electrification Decision Support System launches for national planning')
        ->assertDontSee('Internal Unpublished Draft Article');

    $this->get('/blog/national-rural-electrification-decision-support-system-launches')
        ->assertOk()
        ->assertSee('Rural Electrification Decision Support System launches for national planning')
        ->assertSee('Share on X')
        ->assertSee('Back to News');

    $this->get('/blog/internal-unpublished-draft-article')->assertNotFound();

    $this->get('/blog/category/energy-insights')
        ->assertOk()
        ->assertSee('How the Rural Electrification Decision Support System calculates demand and FRD scores')
        ->assertDontSee('Kogi pilot: What we learned');

    $this->get('/blog/search?q=FRD')
        ->assertOk()
        ->assertSee('How the Rural Electrification Decision Support System calculates demand and FRD scores');

    $rss = $this->get('/blog/feed.xml')->assertOk();
    expect((string) $rss->getContent())->toContain('<rss version="2.0">');
    expect((string) $rss->getContent())->toContain('national-rural-electrification-decision-support-system-launches');
    expect((string) $rss->getContent())->not->toContain('Internal Unpublished Draft Article');

    $sitemap = $this->get('/sitemap.xml')->assertOk();
    expect((string) $sitemap->getContent())->toContain('<urlset');
    expect((string) $sitemap->getContent())->toContain('/blog/how-the-system-calculates-demand-and-frd-scores');
    expect((string) $sitemap->getContent())->not->toContain('/pricing');
    expect((string) $sitemap->getContent())->not->toContain('/report');
});
