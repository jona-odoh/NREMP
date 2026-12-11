<?php

namespace Database\Seeders;

use App\Models\Lga;
use App\Models\State;
use App\Scopes\TenantScope;
use Database\Seeders\Data\NigeriaGazette;
use Illuminate\Database\Seeder;

class LgaSeeder extends Seeder
{
    public function run(): void
    {
        $statesByCode = State::query()->get()->keyBy('code');
        $now = now();
        $rows = [];

        foreach (NigeriaGazette::lgasByStateCode() as $stateCode => $lgaNames) {
            $state = $statesByCode->get($stateCode);
            if (! $state) {
                continue;
            }

            foreach ($lgaNames as $lgaName) {
                $rows[] = [
                    'tenant_id' => $state->tenant_id,
                    'state_id' => $state->id,
                    'name' => $lgaName,
                    'slug' => NigeriaGazette::slug($lgaName),
                    'headquarters' => $lgaName,
                    'created_at' => $now,
                    'updated_at' => $now,
                ];
            }
        }

        foreach (array_chunk($rows, 200) as $chunk) {
            Lga::withoutGlobalScope(TenantScope::class)->upsert(
                $chunk,
                ['state_id', 'slug'],
                ['name', 'headquarters', 'updated_at'],
            );
        }
    }
}
