<?php

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\File;

uses(RefreshDatabase::class);

test('public pages contain no text-sun-500 contrast violations, no fake testimonials, no unsupported claims, and no fake phone numbers', function () {
    $pages = ['/', '/how-it-works', '/features', '/blog', '/pricing', '/contact', '/terms', '/privacy', '/cookies', '/refund-policy'];

    foreach ($pages as $uri) {
        $html = (string) $this->get($uri)->assertOk()->getContent();

        expect($html)->not->toContain('Skilline');
        expect($html)->not->toContain('text-sun-500');
        expect($html)->not->toContain('5 stars');
        expect($html)->not->toContain('★★★★★');
        expect($html)->not->toContain('John Doe');
        expect($html)->not->toContain('Jane Smith');
        expect($html)->not->toContain('Trusted by 1000');
        expect($html)->not->toContain('AI-powered');
        expect($html)->not->toContain('100% accurate');
        expect($html)->not->toContain('Guaranteed funding');
        expect($html)->not->toContain('0800');
    }

    $bladeFiles = [
        resource_path('views/layouts/public.blade.php'),
        resource_path('views/public/landing.blade.php'),
        resource_path('views/public/how-it-works.blade.php'),
        resource_path('views/public/features.blade.php'),
        resource_path('views/public/pricing.blade.php'),
        resource_path('views/public/contact.blade.php'),
        resource_path('views/public/terms.blade.php'),
        resource_path('views/public/privacy.blade.php'),
        resource_path('views/public/cookies.blade.php'),
        resource_path('views/public/refund-policy.blade.php'),
    ];

    foreach ($bladeFiles as $file) {
        $src = File::get($file);
        expect(preg_match('/#[0-9A-Fa-f]{6}/', $src))->toBe(0);
        expect($src)->not->toContain('border-l-4');
        expect($src)->not->toContain('tracking-tight');
    }
});
