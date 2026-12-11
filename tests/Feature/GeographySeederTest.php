<?php

use App\Models\Community;
use App\Models\Lga;
use App\Models\State;
use App\Models\Ward;
use App\Scopes\TenantScope;
use Database\Seeders\CommunitySeeder;
use Database\Seeders\LgaSeeder;
use Database\Seeders\StateSeeder;
use Database\Seeders\WardSeeder;

it('seeds all 37 States, all 774 LGAs, real Kogi pilot wards, and 10 demo communities', function (): void {
    $this->seed([
        StateSeeder::class,
        LgaSeeder::class,
        WardSeeder::class,
        CommunitySeeder::class,
    ]);

    expect(State::query()->count())->toBe(37);
    expect(State::query()->where('is_fct', true)->count())->toBe(1);
    expect(Lga::withoutGlobalScope(TenantScope::class)->count())->toBe(774);

    $kogi = State::query()->where('code', 'KG')->firstOrFail();
    $kogiLgaSlugs = Lga::withoutGlobalScope(TenantScope::class)
        ->where('state_id', $kogi->id)
        ->pluck('slug')
        ->all();

    expect($kogiLgaSlugs)
        ->toHaveCount(21)
        ->toContain('okene', 'idah', 'kabba-bunu', 'lokoja');

    $okene = Lga::withoutGlobalScope(TenantScope::class)
        ->where('state_id', $kogi->id)
        ->where('slug', 'okene')
        ->firstOrFail();

    $okeneWards = Ward::withoutGlobalScope(TenantScope::class)
        ->where('lga_id', $okene->id)
        ->get();

    expect($okeneWards)->toHaveCount(11);
    expect($okeneWards->every(fn (Ward $ward): bool => $ward->lga_id === $okene->id && $ward->state_id === $kogi->id))->toBeTrue();

    // Non-pilot LGA has at least 5 placeholder wards
    $ikeja = Lga::withoutGlobalScope(TenantScope::class)->where('slug', 'ikeja')->firstOrFail();
    expect(Ward::withoutGlobalScope(TenantScope::class)->where('lga_id', $ikeja->id)->count())->toBeGreaterThanOrEqual(5);

    // 10 Kogi pilot demo communities seeded
    expect(Community::withoutGlobalScope(TenantScope::class)->count())->toBe(10);
});
