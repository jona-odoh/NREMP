<?php

namespace Database\Seeders;

use App\Models\Lga;
use App\Models\State;
use App\Models\Ward;
use App\Scopes\TenantScope;
use Database\Seeders\Data\NigeriaGazette;
use Illuminate\Database\Seeder;

class WardSeeder extends Seeder
{
    public function run(): void
    {
        $statesById = State::query()->get()->keyBy('id');
        $lgas = Lga::withoutGlobalScope(TenantScope::class)->get(['id', 'tenant_id', 'state_id', 'name', 'slug']);
        $now = now();
        $rows = [];

        foreach ($lgas as $lga) {
            $state = $statesById->get($lga->state_id);
            if (! $state) {
                continue;
            }

            $wardNames = NigeriaGazette::wardsForLga($state->code, $lga->name, $lga->slug);

            foreach ($wardNames as $wardName) {
                $rows[] = [
                    'tenant_id' => $lga->tenant_id,
                    'state_id' => $lga->state_id,
                    'lga_id' => $lga->id,
                    'name' => $wardName,
                    'slug' => NigeriaGazette::slug($wardName),
                    'created_at' => $now,
                    'updated_at' => $now,
                ];
            }
        }

        foreach (array_chunk($rows, 400) as $chunk) {
            Ward::withoutGlobalScope(TenantScope::class)->upsert(
                $chunk,
                ['lga_id', 'slug'],
                ['name', 'updated_at'],
            );
        }
    }
}
