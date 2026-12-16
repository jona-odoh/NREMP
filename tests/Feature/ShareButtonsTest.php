<?php

use App\Enums\UserStatus;
use App\Models\User;
use App\Scopes\TenantScope;
use Database\Seeders\BlogSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('single blog post renders all 6 accessible share buttons with rel="noopener" and zero fake share counts', function () {
    User::withoutGlobalScope(TenantScope::class)->create([
        'tenant_id' => null,
        'name' => 'REMP Admin',
        'email' => 'admin@remp.com.ng',
        'password' => bcrypt('password'),
        'status' => UserStatus::Active,
    ]);

    app(BlogSeeder::class)->run();

    $html = (string) $this->get('/blog/national-rural-electrification-decision-support-system-launches')
        ->assertOk()
        ->getContent();

    expect($html)->toContain('twitter.com/intent/tweet');
    expect($html)->toContain('linkedin.com/sharing/share-offsite');
    expect($html)->toContain('facebook.com/sharer/sharer.php');
    expect($html)->toContain('https://wa.me/?text=');
    expect($html)->toContain('mailto:?subject=');
    expect($html)->toContain('Copy link');
    expect($html)->toContain('rel="noopener"');
    expect($html)->toContain('aria-label="Share on X"');
    expect($html)->toContain('aria-label="Share on LinkedIn"');
    expect($html)->toContain('aria-label="Share on Facebook"');
    expect($html)->toContain('aria-label="Share on WhatsApp"');
    expect($html)->toContain('aria-label="Share via email"');
    expect($html)->toContain('aria-label="Copy link"');
    expect($html)->not->toContain('12 shares');
    expect($html)->not->toContain('utm_source');
});
