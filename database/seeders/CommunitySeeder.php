<?php

namespace Database\Seeders;

use App\Enums\SettlementType;
use App\Models\Community;
use App\Models\Lga;
use App\Models\State;
use App\Models\Ward;
use App\Scopes\TenantScope;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class CommunitySeeder extends Seeder
{
    public function run(): void
    {
        $kogi = State::query()->where('code', 'KG')->first();
        if (! $kogi) {
            return;
        }

        $demoCommunities = [
            ['lga' => 'okene', 'ward' => 'abuga-ozuja', 'name' => 'Abuga Village', 'lat' => 7.5521000, 'lng' => 6.2358000, 'type' => SettlementType::Clustered, 'hh' => 420],
            ['lga' => 'okene', 'ward' => 'obehira-eba', 'name' => 'Obehira Eba Settlement', 'lat' => 7.5214000, 'lng' => 6.2189000, 'type' => SettlementType::Dense, 'hh' => 680],
            ['lga' => 'okene', 'ward' => 'upogoro-odenku', 'name' => 'Upogoro Rural Cluster', 'lat' => 7.5712000, 'lng' => 6.2511000, 'type' => SettlementType::Dispersed, 'hh' => 290],
            ['lga' => 'okene', 'ward' => 'lafia-obessa', 'name' => 'Obessa Farmstead', 'lat' => 7.5403000, 'lng' => 6.2044000, 'type' => SettlementType::Linear, 'hh' => 185],
            ['lga' => 'idah', 'ward' => 'ede', 'name' => 'Ede Riverbank Community', 'lat' => 7.1135000, 'lng' => 6.7382000, 'type' => SettlementType::Riverside, 'hh' => 510],
            ['lga' => 'idah', 'ward' => 'ichala', 'name' => 'Ichala-Ede', 'lat' => 7.0982000, 'lng' => 6.7541000, 'type' => SettlementType::Clustered, 'hh' => 340],
            ['lga' => 'idah', 'ward' => 'ugwoda', 'name' => 'Ugwoda Fishing Settlement', 'lat' => 7.1290000, 'lng' => 6.7195000, 'type' => SettlementType::Riverside, 'hh' => 260],
            ['lga' => 'kabba-bunu', 'ward' => 'akutupa-kiri', 'name' => 'Akutupa-Kiri', 'lat' => 7.9125000, 'lng' => 6.1422000, 'type' => SettlementType::Dispersed, 'hh' => 395],
            ['lga' => 'kabba-bunu', 'ward' => 'iluke', 'name' => 'Iluke-Bunu', 'lat' => 7.8841000, 'lng' => 6.1856000, 'type' => SettlementType::Clustered, 'hh' => 310],
            ['lga' => 'kabba-bunu', 'ward' => 'olle-oke-ofin', 'name' => 'Olle Agricultural Hub', 'lat' => 7.8562000, 'lng' => 6.1104000, 'type' => SettlementType::Linear, 'hh' => 475],
        ];

        foreach ($demoCommunities as $item) {
            $lga = Lga::withoutGlobalScope(TenantScope::class)
                ->where('state_id', $kogi->id)
                ->where('slug', $item['lga'])
                ->first();

            if (! $lga) {
                continue;
            }

            $ward = Ward::withoutGlobalScope(TenantScope::class)
                ->where('lga_id', $lga->id)
                ->where('slug', $item['ward'])
                ->first();

            if (! $ward) {
                continue;
            }

            Community::withoutGlobalScope(TenantScope::class)->updateOrCreate(
                [
                    'ward_id' => $ward->id,
                    'slug' => Str::slug($item['name']),
                ],
                [
                    'tenant_id' => $kogi->tenant_id ?? $lga->tenant_id,
                    'state_id' => $kogi->id,
                    'lga_id' => $lga->id,
                    'name' => $item['name'],
                    'latitude' => $item['lat'],
                    'longitude' => $item['lng'],
                    'settlement_type' => $item['type'],
                    'estimated_households' => $item['hh'],
                    'status' => 'active',
                ],
            );
        }
    }
}
