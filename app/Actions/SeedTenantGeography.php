<?php

namespace App\Actions;

use App\Models\Lga;
use App\Models\State;
use App\Models\Tenant;
use App\Models\Ward;
use App\Scopes\TenantScope;
use Database\Seeders\Data\NigeriaGazette;

class SeedTenantGeography
{
    /**
     * Seeds State -> LGAs -> Wards for the tenant's assigned state from the Nigeria Gazette.
     *
     * @return array{lgas: int, wards: int}
     */
    public function execute(Tenant $tenant): array
    {
        if ($tenant->state_id === null) {
            return ['lgas' => 0, 'wards' => 0];
        }

        $state = State::query()->findOrFail($tenant->state_id);

        if ($state->tenant_id !== $tenant->id) {
            $state->update(['tenant_id' => $tenant->id]);
        }

        $lgaNames = NigeriaGazette::lgasByStateCode()[$state->code] ?? [];
        $lgaCount = 0;
        $wardCount = 0;

        foreach ($lgaNames as $lgaName) {
            $lgaSlug = NigeriaGazette::slug($lgaName);

            $lga = Lga::withoutGlobalScope(TenantScope::class)->updateOrCreate(
                [
                    'state_id' => $state->id,
                    'slug' => $lgaSlug,
                ],
                [
                    'tenant_id' => $tenant->id,
                    'name' => $lgaName,
                    'headquarters' => $lgaName,
                ],
            );
            $lgaCount++;

            $wardNames = NigeriaGazette::wardsForLga($state->code, $lga->name, $lga->slug);
            $now = now();
            $wardRows = [];

            foreach ($wardNames as $wardName) {
                $wardRows[] = [
                    'tenant_id' => $tenant->id,
                    'state_id' => $state->id,
                    'lga_id' => $lga->id,
                    'name' => $wardName,
                    'slug' => NigeriaGazette::slug($wardName),
                    'created_at' => $now,
                    'updated_at' => $now,
                ];
            }

            if ($wardRows !== []) {
                Ward::withoutGlobalScope(TenantScope::class)->upsert(
                    $wardRows,
                    ['lga_id', 'slug'],
                    ['tenant_id', 'state_id', 'name', 'updated_at'],
                );
                $wardCount += count($wardRows);
            }
        }

        return [
            'lgas' => $lgaCount,
            'wards' => $wardCount,
        ];
    }
}
