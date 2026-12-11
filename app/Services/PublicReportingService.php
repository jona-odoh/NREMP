<?php

namespace App\Services;

use App\Models\PublicReport;
use App\Models\State;
use App\Models\Tenant;
use App\Scopes\TenantScope;
use Illuminate\Support\Facades\DB;

class PublicReportingService
{
    public const float NIGERIA_MIN_LAT = 4.0;

    public const float NIGERIA_MAX_LAT = 14.0;

    public const float NIGERIA_MIN_LNG = 2.5;

    public const float NIGERIA_MAX_LNG = 15.0;

    /**
     * Validates GPS coordinates against Nigeria geographic bounds.
     * Outside bounds -> returns nulls so manual geography selection is preserved.
     *
     * @return array{latitude: float|null, longitude: float|null, location_accuracy_m: int|null}
     */
    public function validateGps(?float $latitude, ?float $longitude, ?int $accuracy = null): array
    {
        if ($latitude === null || $longitude === null) {
            return [
                'latitude' => null,
                'longitude' => null,
                'location_accuracy_m' => null,
            ];
        }

        $withinNigeria = $latitude >= self::NIGERIA_MIN_LAT
            && $latitude <= self::NIGERIA_MAX_LAT
            && $longitude >= self::NIGERIA_MIN_LNG
            && $longitude <= self::NIGERIA_MAX_LNG;

        if (! $withinNigeria) {
            return [
                'latitude' => null,
                'longitude' => null,
                'location_accuracy_m' => null,
            ];
        }

        return [
            'latitude' => round($latitude, 7),
            'longitude' => round($longitude, 7),
            'location_accuracy_m' => $accuracy !== null && $accuracy >= 0 ? $accuracy : null,
        ];
    }

    /**
     * Generates an atomic tracking code: NG-{STATE_CODE}-{YEAR}-{6-digit sequence per tenant per year}.
     */
    public function generateTrackingCode(int $stateId, ?int $tenantId = null, ?int $year = null): string
    {
        $state = State::query()->findOrFail($stateId);
        $targetYear = $year ?? (int) now()->format('Y');
        $sequenceTenantId = $tenantId ?? 0;

        $sequence = DB::transaction(function () use ($sequenceTenantId, $targetYear): int {
            $row = DB::table('report_sequences')
                ->where('tenant_id', $sequenceTenantId)
                ->where('year', $targetYear)
                ->lockForUpdate()
                ->first();

            if ($row === null) {
                DB::table('report_sequences')->insert([
                    'tenant_id' => $sequenceTenantId,
                    'year' => $targetYear,
                    'last_sequence' => 1,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);

                return 1;
            }

            $next = ((int) $row->last_sequence) + 1;

            DB::table('report_sequences')
                ->where('id', $row->id)
                ->update([
                    'last_sequence' => $next,
                    'updated_at' => now(),
                ]);

            return $next;
        });

        return sprintf(
            'NG-%s-%d-%06d',
            strtoupper($state->code),
            $targetYear,
            $sequence,
        );
    }

    /**
     * Duplicate check per tenant + per community within the last 24 hours.
     */
    public function findDuplicate(
        ?int $tenantId,
        ?int $communityId,
        ?string $reporterPhone,
        string $reporterName,
        string $mainChallenge,
    ): ?PublicReport {
        if ($communityId === null) {
            return null;
        }

        $cutoff = now()->subHours(24);
        $normalizedPhone = $reporterPhone !== null ? preg_replace('/\s+/', '', trim($reporterPhone)) : null;
        $normalizedName = mb_strtolower(trim($reporterName));
        $normalizedChallenge = mb_strtolower(trim($mainChallenge));

        $candidates = PublicReport::withoutGlobalScope(TenantScope::class)
            ->when(
                $tenantId !== null,
                fn ($q) => $q->where('tenant_id', $tenantId),
                fn ($q) => $q->whereNull('tenant_id'),
            )
            ->where('community_id', $communityId)
            ->whereNull('duplicate_of_id')
            ->where('created_at', '>=', $cutoff)
            ->orderBy('created_at')
            ->get();

        foreach ($candidates as $candidate) {
            $candidatePhone = $candidate->reporter_phone !== null
                ? preg_replace('/\s+/', '', trim($candidate->reporter_phone))
                : null;

            if ($normalizedPhone !== null && $normalizedPhone !== '' && $candidatePhone === $normalizedPhone) {
                return $candidate;
            }

            if (
                mb_strtolower(trim($candidate->reporter_name)) === $normalizedName
                && mb_strtolower(trim($candidate->main_challenge)) === $normalizedChallenge
            ) {
                return $candidate;
            }
        }

        return null;
    }

    /**
     * Live public statistics scoped to tenant when resolved, else national.
     *
     * @return array{total_reports: int, communities_reported: int, states_covered: int}
     */
    public function publicStats(?Tenant $tenant = null): array
    {
        $query = $tenant !== null
            ? PublicReport::withoutGlobalScope(TenantScope::class)->where('tenant_id', $tenant->id)
            : PublicReport::withoutGlobalScope(TenantScope::class);

        $totalReports = (clone $query)->count();

        $distinctCommunityIds = (clone $query)
            ->whereNotNull('community_id')
            ->distinct('community_id')
            ->count('community_id');

        $distinctNamedCommunities = (clone $query)
            ->whereNull('community_id')
            ->whereNotNull('community_name')
            ->distinct('community_name')
            ->count('community_name');

        $statesCovered = (clone $query)
            ->distinct('state_id')
            ->count('state_id');

        return [
            'total_reports' => $totalReports,
            'communities_reported' => $distinctCommunityIds + $distinctNamedCommunities,
            'states_covered' => $statesCovered,
        ];
    }
}
