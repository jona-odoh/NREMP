<?php

use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('public pages use at most 5 licensed Unsplash or Pexels images with descriptive alt text and illustrative captions', function () {
    $pages = ['/', '/how-it-works', '/features', '/contact'];
    $totalImages = 0;

    foreach ($pages as $uri) {
        $html = $this->get($uri)->assertOk()->getContent();
        preg_match_all('/<img\b[^>]*>/i', (string) $html, $matches);

        foreach ($matches[0] as $imgTag) {
            $totalImages++;
            expect($imgTag)->toMatch('/src="https:\/\/images\.(unsplash|pexels)\.com\//i');
            expect($imgTag)->toMatch('/alt="[^"]{10,}"/i');
            expect($imgTag)->toMatch('/width="\d+"/i');
            expect($imgTag)->toMatch('/height="\d+"/i');
        }

        if (count($matches[0]) > 0) {
            expect((string) $html)->toContain('Illustrative photo — not a REMP project site');
        }
    }

    expect($totalImages)->toBeGreaterThanOrEqual(5);
    expect($totalImages)->toBeLessThanOrEqual(5);
});
