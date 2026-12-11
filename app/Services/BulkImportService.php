<?php

namespace App\Services;

use App\Enums\SecurityStatus;
use App\Enums\SettlementDensity;
use App\Enums\TerrainType;
use App\Models\Community;
use App\Models\FieldVisit;
use App\Models\Lga;
use App\Models\State;
use App\Models\User;
use App\Models\Ward;
use App\Scopes\TenantScope;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Maatwebsite\Excel\Concerns\Import;
use Maatwebsite\Excel\Facades\Excel;
use Throwable;

class BulkImportService
{
    public function __construct(
        private readonly FieldCollectionService $fieldCollectionService,
    ) {}

    /**
     * Reads and validates an Excel file without writing to DB (for preview).
     *
     * @return array{
     *     total: int,
     *     preview: list<array<string, mixed>>,
     *     valid_rows: list<array<string, mixed>>,
     *     errors: list<array{row: int, message: string}>,
     * }
     */
    public function parseAndValidate(string $filePath, User $collector, ?int $tenantId): array
    {
        $sheets = Excel::toArray(new class implements Import {}, $filePath);
        $sheet = $sheets[0] ?? [];

        if (count($sheet) < 2) {
            return [
                'total' => 0,
                'preview' => [],
                'valid_rows' => [],
                'errors' => [['row' => 1, 'message' => 'Uploaded workbook contains no data rows.']],
            ];
        }

        /** @var list<mixed> $rawHeader */
        $rawHeader = array_shift($sheet);
        $headers = array_map(
            static fn (mixed $h): string => Str::slug(trim((string) $h), '_'),
            $rawHeader,
        );

        $validRows = [];
        $errors = [];
        $preview = [];

        foreach ($sheet as $index => $rawRow) {
            $rowNumber = $index + 2;

            $assoc = [];
            foreach ($headers as $colIdx => $key) {
                $assoc[$key] = isset($rawRow[$colIdx]) ? trim((string) $rawRow[$colIdx]) : '';
            }

            // Skip completely blank rows
            if (implode('', $assoc) === '') {
                continue;
            }

            $validation = $this->validateRow($assoc, $rowNumber, $collector, $tenantId);

            if ($validation['error'] !== null) {
                $errors[] = ['row' => $rowNumber, 'message' => $validation['error']];
                if (count($preview) < 10) {
                    $preview[] = [
                        'row' => $rowNumber,
                        'state' => $assoc['state'] ?? '',
                        'lga' => $assoc['lga'] ?? '',
                        'community' => $assoc['community'] ?? '',
                        'visit_date' => $assoc['visit_date'] ?? '',
                        'households' => $assoc['households_counted'] ?? '',
                        'error' => $validation['error'],
                    ];
                }

                continue;
            }

            /** @var array<string, mixed> $parsed */
            $parsed = $validation['data'];
            $validRows[] = $parsed;

            if (count($preview) < 10) {
                $preview[] = [
                    'row' => $rowNumber,
                    'state' => $assoc['state'] ?? '',
                    'lga' => $assoc['lga'] ?? '',
                    'community' => $assoc['community'] ?? '',
                    'visit_date' => $parsed['visit_date'],
                    'households' => $parsed['households_counted'] ?? '-',
                    'error' => null,
                ];
            }
        }

        return [
            'total' => count($validRows) + count($errors),
            'preview' => $preview,
            'valid_rows' => $validRows,
            'errors' => $errors,
        ];
    }

    /**
     * Validates and imports rows from an Excel workbook into submitted field_visits.
     *
     * @return array{total: int, created: int, skipped: int, errors: list<array{row: int, message: string}>}
     */
    public function importFile(string $filePath, User $collector, ?int $tenantId): array
    {
        $parsed = $this->parseAndValidate($filePath, $collector, $tenantId);
        $created = 0;
        $skipped = 0;
        $errors = $parsed['errors'];

        foreach ($parsed['valid_rows'] as $row) {
            $exists = FieldVisit::withoutGlobalScope(TenantScope::class)
                ->when($tenantId !== null, fn ($q) => $q->where('tenant_id', $tenantId))
                ->where('community_id', $row['community_id'])
                ->whereDate('visit_date', $row['visit_date'])
                ->where('collector_id', $collector->id)
                ->exists();

            if ($exists) {
                $skipped++;

                continue;
            }

            $this->fieldCollectionService->createVisit($collector, $row, submit: true);
            $created++;
        }

        return [
            'total' => $parsed['total'],
            'created' => $created,
            'skipped' => $skipped,
            'errors' => $errors,
        ];
    }

    /**
     * @param  array<string, string>  $row
     * @return array{data: array<string, mixed>|null, error: string|null}
     */
    private function validateRow(array $row, int $rowNumber, User $collector, ?int $tenantId): array
    {
        $stateName = $row['state'] ?? '';
        $lgaName = $row['lga'] ?? '';
        $wardName = $row['ward'] ?? '';
        $communityName = $row['community'] ?? '';
        $visitDateRaw = $row['visit_date'] ?? '';

        if ($stateName === '' || $lgaName === '' || $communityName === '' || $visitDateRaw === '') {
            return ['data' => null, 'error' => "Row {$rowNumber}: State, LGA, Community, and Visit Date are required."];
        }

        try {
            $visitDate = Carbon::parse($visitDateRaw);
        } catch (Throwable) {
            return ['data' => null, 'error' => "Row {$rowNumber}: Invalid visit date '{$visitDateRaw}'."];
        }

        if ($visitDate->isFuture()) {
            return ['data' => null, 'error' => "Row {$rowNumber}: Visit date '{$visitDate->toDateString()}' cannot be in the future."];
        }

        $state = State::query()
            ->whereRaw('LOWER(name) = ?', [strtolower($stateName)])
            ->orWhereRaw('LOWER(code) = ?', [strtolower($stateName)])
            ->first();

        if ($state === null) {
            return ['data' => null, 'error' => "Row {$rowNumber}: State '{$stateName}' not found."];
        }

        $lga = Lga::withoutGlobalScope(TenantScope::class)
            ->where('state_id', $state->id)
            ->when($tenantId !== null, fn ($q) => $q->where('tenant_id', $tenantId))
            ->where(function ($q) use ($lgaName): void {
                $q->whereRaw('LOWER(name) = ?', [strtolower($lgaName)])
                    ->orWhereRaw('LOWER(slug) = ?', [Str::slug(str_replace('/', '-', $lgaName))]);
            })
            ->first();

        if ($lga === null) {
            return ['data' => null, 'error' => "Row {$rowNumber}: LGA '{$lgaName}' not found in {$state->name} for this tenant."];
        }

        if (! Gate::forUser($collector)->allows('createInGeography', [FieldVisit::class, $lga->id, null])) {
            return ['data' => null, 'error' => "Row {$rowNumber}: You are not assigned to LGA '{$lga->name}'."];
        }

        $ward = null;
        if ($wardName !== '') {
            $ward = Ward::withoutGlobalScope(TenantScope::class)
                ->where('lga_id', $lga->id)
                ->where(function ($q) use ($wardName): void {
                    $q->whereRaw('LOWER(name) = ?', [strtolower($wardName)])
                        ->orWhereRaw('LOWER(slug) = ?', [Str::slug(str_replace('/', '-', $wardName))]);
                })
                ->first();
        }

        $community = Community::withoutGlobalScope(TenantScope::class)
            ->where('lga_id', $lga->id)
            ->when($tenantId !== null, fn ($q) => $q->where('tenant_id', $tenantId))
            ->where(function ($q) use ($communityName): void {
                $q->whereRaw('LOWER(name) = ?', [strtolower($communityName)])
                    ->orWhereRaw('LOWER(slug) = ?', [Str::slug($communityName)]);
            })
            ->first();

        if ($community === null) {
            return ['data' => null, 'error' => "Row {$rowNumber}: Community '{$communityName}' not found in {$lga->name}."];
        }

        $density = strtolower($row['settlement_density'] ?? 'clustered');
        if (SettlementDensity::tryFrom($density) === null) {
            $density = SettlementDensity::Clustered->value;
        }

        $terrain = strtolower($row['terrain'] ?? 'flat');
        if (TerrainType::tryFrom($terrain) === null) {
            $terrain = TerrainType::Flat->value;
        }

        $security = strtolower($row['security_status'] ?? 'safe');
        if (SecurityStatus::tryFrom($security) === null) {
            $security = SecurityStatus::Safe->value;
        }

        $gridDistance = ($row['grid_distance_km'] ?? '') !== '' ? (float) $row['grid_distance_km'] : null;

        return [
            'data' => [
                'tenant_id' => $tenantId ?? $state->tenant_id,
                'state_id' => $state->id,
                'lga_id' => $lga->id,
                'ward_id' => $ward->id ?? $community->ward_id,
                'community_id' => $community->id,
                'visit_date' => $visitDate->toDateString(),
                'households_counted' => ($row['households_counted'] ?? '') !== '' ? max(0, (int) $row['households_counted']) : null,
                'has_school_verified' => $this->parseBool($row['has_school'] ?? ''),
                'has_health_centre_verified' => $this->parseBool($row['has_health_centre'] ?? ''),
                'has_water_pump_verified' => $this->parseBool($row['has_water_pump'] ?? ''),
                'has_market_verified' => $this->parseBool($row['has_market'] ?? ''),
                'has_grid_nearby' => $gridDistance !== null && $gridDistance > 0,
                'grid_distance_km' => $gridDistance,
                'settlement_density' => $density,
                'terrain' => $terrain,
                'security_status' => $security,
                'security_note' => $security !== SecurityStatus::Safe->value ? ($row['notes'] !== '' ? $row['notes'] : 'Imported security note') : null,
                'notes' => ($row['notes'] ?? '') !== '' ? $row['notes'] : null,
            ],
            'error' => null,
        ];
    }

    private function parseBool(string $value): bool
    {
        return in_array(strtolower(trim($value)), ['yes', 'true', '1', 'y'], true);
    }
}
