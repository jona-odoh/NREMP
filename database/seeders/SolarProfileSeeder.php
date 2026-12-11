<?php

namespace Database\Seeders;

use App\Models\SolarProfile;
use App\Models\State;
use App\Scopes\TenantScope;
use Illuminate\Database\Seeder;

class SolarProfileSeeder extends Seeder
{
    public function run(): void
    {
        // Federal Default PSH = 5.5
        SolarProfile::withoutGlobalScope(TenantScope::class)->updateOrCreate(
            ['tenant_id' => null, 'state_id' => null, 'name' => 'Nigeria Federal Default'],
            [
                'peak_sun_hours' => 5.50,
                'avg_temperature_c' => 28.5,
                'derating_factor' => 0.75,
                'is_default' => true,
            ],
        );

        $stateProfiles = [
            'KG' => ['name' => 'Kogi Default', 'psh' => 5.40, 'temp' => 28.0],
            'NG' => ['name' => 'Niger Default', 'psh' => 5.70, 'temp' => 29.0],
            'KW' => ['name' => 'Kwara Default', 'psh' => 5.30, 'temp' => 27.8],
            'NS' => ['name' => 'Nasarawa Default', 'psh' => 5.60, 'temp' => 28.2],
            'KN' => ['name' => 'Kano Default', 'psh' => 6.20, 'temp' => 31.0],
            'LA' => ['name' => 'Lagos Default', 'psh' => 4.80, 'temp' => 27.5],
        ];

        foreach ($stateProfiles as $code => $cfg) {
            $state = State::query()->where('code', $code)->first();
            if ($state === null) {
                continue;
            }

            SolarProfile::withoutGlobalScope(TenantScope::class)->updateOrCreate(
                ['tenant_id' => $state->tenant_id, 'state_id' => $state->id, 'name' => $cfg['name']],
                [
                    'peak_sun_hours' => $cfg['psh'],
                    'avg_temperature_c' => $cfg['temp'],
                    'derating_factor' => 0.75,
                    'is_default' => true,
                ],
            );
        }
    }
}
