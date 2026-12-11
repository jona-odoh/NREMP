<?php

namespace Database\Seeders;

use App\Models\GeoBoundary;
use App\Models\Lga;
use App\Models\State;
use App\Scopes\TenantScope;
use Illuminate\Database\Seeder;

class GeoBoundarySeeder extends Seeder
{
    /**
     * Real capital coordinates for all 36 States + FCT.
     *
     * @var array<string, array{lat: float, lng: float}>
     */
    private const array STATE_CENTROIDS = [
        'AB' => ['lat' => 5.5249, 'lng' => 7.4946],
        'AD' => ['lat' => 9.2035, 'lng' => 12.4954],
        'AK' => ['lat' => 5.0377, 'lng' => 7.9128],
        'AN' => ['lat' => 6.2107, 'lng' => 7.0741],
        'BA' => ['lat' => 10.3158, 'lng' => 9.8442],
        'BY' => ['lat' => 4.9267, 'lng' => 6.2676],
        'BE' => ['lat' => 7.7337, 'lng' => 8.5214],
        'BO' => ['lat' => 11.8311, 'lng' => 13.1510],
        'CR' => ['lat' => 4.9757, 'lng' => 8.3417],
        'DE' => ['lat' => 6.2059, 'lng' => 6.6959],
        'EB' => ['lat' => 6.3249, 'lng' => 8.1137],
        'ED' => ['lat' => 6.3350, 'lng' => 5.6037],
        'EK' => ['lat' => 7.6233, 'lng' => 5.2209],
        'EN' => ['lat' => 6.4584, 'lng' => 7.5464],
        'FC' => ['lat' => 9.0765, 'lng' => 7.3986],
        'GO' => ['lat' => 10.2897, 'lng' => 11.1673],
        'IM' => ['lat' => 5.4836, 'lng' => 7.0333],
        'JI' => ['lat' => 11.7562, 'lng' => 9.3389],
        'KD' => ['lat' => 10.5105, 'lng' => 7.4165],
        'KN' => ['lat' => 12.0022, 'lng' => 8.5920],
        'KT' => ['lat' => 12.9908, 'lng' => 7.6018],
        'KE' => ['lat' => 12.4539, 'lng' => 4.1975],
        'KG' => ['lat' => 7.8023, 'lng' => 6.7333],
        'KW' => ['lat' => 8.4966, 'lng' => 4.5421],
        'LA' => ['lat' => 6.6018, 'lng' => 3.3515],
        'NS' => ['lat' => 8.4939, 'lng' => 8.5153],
        'NG' => ['lat' => 9.6139, 'lng' => 6.5569],
        'OG' => ['lat' => 7.1475, 'lng' => 3.3619],
        'ON' => ['lat' => 7.2571, 'lng' => 5.2058],
        'OS' => ['lat' => 7.7827, 'lng' => 4.5418],
        'OY' => ['lat' => 7.3775, 'lng' => 3.9470],
        'PL' => ['lat' => 9.8965, 'lng' => 8.8583],
        'RI' => ['lat' => 4.8156, 'lng' => 7.0498],
        'SO' => ['lat' => 13.0059, 'lng' => 5.2476],
        'TA' => ['lat' => 8.8937, 'lng' => 11.3596],
        'YO' => ['lat' => 11.7470, 'lng' => 11.9608],
        'ZA' => ['lat' => 12.1628, 'lng' => 6.6745],
    ];

    /**
     * Real coordinates for Kogi pilot LGAs.
     *
     * @var array<string, array{lat: float, lng: float}>
     */
    private const array KOGI_PILOT_LGAS = [
        'okene' => ['lat' => 7.5512, 'lng' => 6.2359],
        'idah' => ['lat' => 7.1135, 'lng' => 6.7387],
        'kabba-bunu' => ['lat' => 7.8272, 'lng' => 6.0750],
        'lokoja' => ['lat' => 7.8023, 'lng' => 6.7333],
        'dekina' => ['lat' => 7.6897, 'lng' => 7.0438],
        'ankpa' => ['lat' => 7.4025, 'lng' => 7.6320],
    ];

    public function run(): void
    {
        // 1. Country boundary: Nigeria
        // TODO: Replace placeholder bbox polygons with official OSM/OSGoF GeoJSON polygons in later polish.
        GeoBoundary::query()->updateOrCreate(
            ['level' => 'country', 'code' => 'NG'],
            [
                'tenant_id' => null,
                'name' => 'Nigeria',
                'geojson' => self::bboxPolygon(14.0, 4.0, 15.0, 2.5, 'Nigeria', 'NG'),
                'centroid_lat' => 9.0800,
                'centroid_lng' => 8.6800,
                'bbox_north' => 14.0,
                'bbox_south' => 4.0,
                'bbox_east' => 15.0,
                'bbox_west' => 2.5,
                'source' => 'placeholder',
                'version' => 1,
            ],
        );

        // 2. All 37 State boundaries (national shared, tenant_id = null)
        $states = State::query()->get();
        foreach ($states as $state) {
            $coords = self::STATE_CENTROIDS[$state->code] ?? ['lat' => 9.08, 'lng' => 8.68];
            $delta = $state->is_fct ? 0.35 : 0.65;
            $north = min(14.0, $coords['lat'] + $delta);
            $south = max(4.0, $coords['lat'] - $delta);
            $east = min(15.0, $coords['lng'] + $delta);
            $west = max(2.5, $coords['lng'] - $delta);

            GeoBoundary::query()->updateOrCreate(
                ['level' => 'state', 'state_id' => $state->id],
                [
                    'tenant_id' => null,
                    'name' => $state->name,
                    'code' => $state->code,
                    'geojson' => self::bboxPolygon($north, $south, $east, $west, $state->name, $state->code),
                    'centroid_lat' => $coords['lat'],
                    'centroid_lng' => $coords['lng'],
                    'bbox_north' => $north,
                    'bbox_south' => $south,
                    'bbox_east' => $east,
                    'bbox_west' => $west,
                    'source' => 'placeholder',
                    'version' => 1,
                ],
            );

            // 3. LGA boundaries: all Kogi pilot LGAs + at least 5 LGAs per other State as placeholder
            // TODO: Replace placeholder LGA centroids/polygons with full 774-LGA OSM dataset in later polish.
            $lgas = Lga::withoutGlobalScope(TenantScope::class)
                ->where('state_id', $state->id)
                ->orderBy('name')
                ->get();

            $seededInState = 0;
            foreach ($lgas as $idx => $lga) {
                $isKogiPilot = $state->code === 'KG' && isset(self::KOGI_PILOT_LGAS[$lga->slug]);
                if (! $isKogiPilot && $seededInState >= 5) {
                    continue;
                }

                if ($isKogiPilot) {
                    $lgaLat = self::KOGI_PILOT_LGAS[$lga->slug]['lat'];
                    $lgaLng = self::KOGI_PILOT_LGAS[$lga->slug]['lng'];
                } else {
                    $offsetLat = (($idx % 3) - 1) * 0.22;
                    $offsetLng = ((intdiv($idx, 3) % 3) - 1) * 0.22;
                    $lgaLat = max(4.1, min(13.9, $coords['lat'] + $offsetLat));
                    $lgaLng = max(2.6, min(14.9, $coords['lng'] + $offsetLng));
                }

                $lgaDelta = 0.14;
                $lNorth = min(14.0, $lgaLat + $lgaDelta);
                $lSouth = max(4.0, $lgaLat - $lgaDelta);
                $lEast = min(15.0, $lgaLng + $lgaDelta);
                $lWest = max(2.5, $lgaLng - $lgaDelta);

                GeoBoundary::query()->updateOrCreate(
                    ['level' => 'lga', 'lga_id' => $lga->id],
                    [
                        'tenant_id' => $lga->tenant_id,
                        'state_id' => $state->id,
                        'name' => $lga->name,
                        'code' => $state->code.'-'.strtoupper(substr($lga->slug, 0, 8)),
                        'geojson' => self::bboxPolygon($lNorth, $lSouth, $lEast, $lWest, $lga->name, $lga->slug),
                        'centroid_lat' => $lgaLat,
                        'centroid_lng' => $lgaLng,
                        'bbox_north' => $lNorth,
                        'bbox_south' => $lSouth,
                        'bbox_east' => $lEast,
                        'bbox_west' => $lWest,
                        'source' => 'placeholder',
                        'version' => 1,
                    ],
                );
                $seededInState++;
            }
        }
    }

    /**
     * Builds a simplified GeoJSON Feature polygon from a bounding box.
     *
     * @return array<string, mixed>
     */
    public static function bboxPolygon(
        float $north,
        float $south,
        float $east,
        float $west,
        string $name,
        string $code,
    ): array {
        return [
            'type' => 'Feature',
            'properties' => [
                'name' => $name,
                'code' => $code,
                'source' => 'placeholder',
            ],
            'geometry' => [
                'type' => 'Polygon',
                'coordinates' => [[
                    [$west, $south],
                    [$east, $south],
                    [$east, $north],
                    [$west, $north],
                    [$west, $south],
                ]],
            ],
        ];
    }
}
