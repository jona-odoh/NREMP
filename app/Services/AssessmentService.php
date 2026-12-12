<?php

namespace App\Services;

use App\Enums\AssessmentStatus;
use App\Enums\FrdLevel;
use App\Enums\ReportStatus;
use App\Models\Appliance;
use App\Models\Assessment;
use App\Models\AssessmentInstitution;
use App\Models\AssessmentParameter;
use App\Models\Community;
use App\Models\FieldVisit;
use App\Models\PublicReport;
use App\Models\SolarProfile;
use App\Models\Tenant;
use App\Models\User;
use App\Scopes\TenantScope;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

class AssessmentService
{
    public const string CALCULATION_VERSION = 'v2.0';

    /**
     * Federal default assessment parameters when no State or Tenant override exists.
     *
     * @return array{
     *     distribution_loss_margin: float,
     *     coincidence_factor_dense: float,
     *     coincidence_factor_dispersed: float,
     *     coincidence_factor_clustered: float,
     *     coincidence_factor_default: float,
     *     system_voltage: int,
     *     days_per_year: int,
     * }
     */
    public function federalDefaultParameters(): array
    {
        return [
            'distribution_loss_margin' => 0.10,
            'coincidence_factor_dense' => 0.75,
            'coincidence_factor_dispersed' => 0.60,
            'coincidence_factor_clustered' => 0.70,
            'coincidence_factor_default' => 0.70,
            'system_voltage' => 230,
            'days_per_year' => 365,
        ];
    }

    /**
     * Resolves active assessment parameters: Tenant+State -> Tenant-wide -> Federal default.
     *
     * @return array{
     *     id: int|null,
     *     source: string,
     *     distribution_loss_margin: float,
     *     coincidence_factor_dense: float,
     *     coincidence_factor_dispersed: float,
     *     coincidence_factor_clustered: float,
     *     coincidence_factor_default: float,
     *     system_voltage: int,
     *     days_per_year: int,
     * }
     */
    public function resolveParameters(?int $tenantId, ?int $stateId): array
    {
        $record = null;
        $source = 'federal_default';

        if ($tenantId !== null && $stateId !== null) {
            $record = AssessmentParameter::withoutGlobalScope(TenantScope::class)
                ->where('tenant_id', $tenantId)
                ->where('state_id', $stateId)
                ->where('is_active', true)
                ->latest()
                ->first();
            if ($record !== null) {
                $source = 'state_override';
            }
        }

        if ($record === null && $tenantId !== null) {
            $record = AssessmentParameter::withoutGlobalScope(TenantScope::class)
                ->where('tenant_id', $tenantId)
                ->whereNull('state_id')
                ->where('is_active', true)
                ->latest()
                ->first();
            if ($record !== null) {
                $source = 'tenant_default';
            }
        }

        if ($record === null) {
            $record = AssessmentParameter::withoutGlobalScope(TenantScope::class)
                ->whereNull('tenant_id')
                ->whereNull('state_id')
                ->where('is_active', true)
                ->latest()
                ->first();
        }

        $defaults = $this->federalDefaultParameters();

        return [
            'id' => $record?->id,
            'source' => $source,
            'distribution_loss_margin' => $record !== null ? (float) $record->distribution_loss_margin : $defaults['distribution_loss_margin'],
            'coincidence_factor_dense' => $record !== null ? (float) $record->coincidence_factor_dense : $defaults['coincidence_factor_dense'],
            'coincidence_factor_dispersed' => $record !== null ? (float) $record->coincidence_factor_dispersed : $defaults['coincidence_factor_dispersed'],
            'coincidence_factor_clustered' => $record !== null ? (float) $record->coincidence_factor_clustered : $defaults['coincidence_factor_clustered'],
            'coincidence_factor_default' => $record !== null ? (float) $record->coincidence_factor_default : $defaults['coincidence_factor_default'],
            'system_voltage' => $record !== null ? $record->system_voltage : $defaults['system_voltage'],
            'days_per_year' => $record !== null ? $record->days_per_year : $defaults['days_per_year'],
        ];
    }

    /**
     * Resolves solar profile: State profile -> Tenant default -> Federal default (PSH 5.5).
     *
     * @return array{id: int|null, name: string, peak_sun_hours: float, derating_factor: float, avg_temperature_c: float|null}
     */
    public function resolveSolarProfile(?int $tenantId, ?int $stateId): array
    {
        $profile = null;

        if ($tenantId !== null && $stateId !== null) {
            $profile = SolarProfile::withoutGlobalScope(TenantScope::class)
                ->where('tenant_id', $tenantId)
                ->where('state_id', $stateId)
                ->where('is_default', true)
                ->latest()
                ->first();
        }

        if ($profile === null && $tenantId !== null) {
            $profile = SolarProfile::withoutGlobalScope(TenantScope::class)
                ->where('tenant_id', $tenantId)
                ->where('is_default', true)
                ->latest()
                ->first();
        }

        if ($profile === null && $stateId !== null) {
            $profile = SolarProfile::withoutGlobalScope(TenantScope::class)
                ->where('state_id', $stateId)
                ->where('is_default', true)
                ->latest()
                ->first();
        }

        if ($profile === null) {
            $profile = SolarProfile::withoutGlobalScope(TenantScope::class)
                ->whereNull('tenant_id')
                ->whereNull('state_id')
                ->where('is_default', true)
                ->latest()
                ->first();
        }

        return [
            'id' => $profile?->id,
            'name' => $profile !== null ? $profile->name : 'Federal Default',
            'peak_sun_hours' => $profile !== null ? (float) $profile->peak_sun_hours : 5.50,
            'derating_factor' => $profile !== null ? (float) $profile->derating_factor : 0.75,
            'avg_temperature_c' => $profile?->avg_temperature_c !== null ? (float) $profile->avg_temperature_c : null,
        ];
    }

    /**
     * Pure calculation: per-household appliance load breakdown.
     *
     * @param  list<array<string, mixed>>  $appliances
     * @return array{
     *     household_connected_load_watts: float,
     *     breakdown: list<array{
     *         appliance_id: int|null,
     *         name: string,
     *         wattage: int,
     *         quantity_per_household: int,
     *         hours_per_day: float,
     *         total_watts: int,
     *     }>
     * }
     */
    public function calculateHouseholdLoad(array $appliances): array
    {
        $breakdown = [];
        $totalWatts = 0;

        foreach ($appliances as $item) {
            $wattage = (int) ($item['wattage'] ?? 0);
            $qty = (int) ($item['quantity_per_household'] ?? 0);
            $hours = (float) ($item['hours_per_day'] ?? 0);

            if ($wattage <= 0 || $qty <= 0) {
                continue;
            }

            $itemWatts = $wattage * $qty;
            $totalWatts += $itemWatts;

            $breakdown[] = [
                'appliance_id' => isset($item['appliance_id']) && $item['appliance_id'] !== '' ? (int) $item['appliance_id'] : null,
                'name' => (string) ($item['name'] ?? 'Appliance'),
                'wattage' => $wattage,
                'quantity_per_household' => $qty,
                'hours_per_day' => round($hours, 2),
                'total_watts' => $itemWatts,
            ];
        }

        return [
            'household_connected_load_watts' => (float) $totalWatts,
            'breakdown' => $breakdown,
        ];
    }

    /**
     * Pure calculation: community connected load, diversified demand, distribution loss, and daily/monthly/yearly energy.
     *
     * @param  list<array<string, mixed>>  $appliances
     * @param  array<string, mixed>  $parameters
     * @param  array<string, mixed>  $solarProfile
     * @param  list<array<string, mixed>>  $institutions
     * @return array{
     *     household_connected_load_watts: float,
     *     household_connected_load_kw: float,
     *     appliance_breakdown: list<array<string, mixed>>,
     *     total_connected_load_kw: float,
     *     coincidence_factor_used: float,
     *     diversified_demand_kw: float,
     *     distribution_loss_margin_used: float,
     *     distribution_loss_kw: float,
     *     total_demand_kw: float,
     *     peak_demand_kw: float,
     *     daily_energy_kwh: float,
     *     monthly_energy_kwh: float,
     *     yearly_energy_kwh: float,
     *     solar_psh_used: float,
     * }
     */
    public function calculateCommunityDemand(
        int $households,
        array $appliances,
        string $settlementDensity,
        array $parameters,
        array $solarProfile,
        array $institutions = [],
    ): array {
        $hhLoad = $this->calculateHouseholdLoad($appliances);
        $hhLoadKw = $hhLoad['household_connected_load_watts'] / 1000.0;

        $institutionalLoadKw = 0.0;
        $institutionalDailyKwh = 0.0;
        foreach ($institutions as $inst) {
            $qty = max(1, (int) ($inst['quantity'] ?? 1));
            $institutionalLoadKw += ((float) ($inst['load_kw'] ?? 0)) * $qty;
            $institutionalDailyKwh += ((float) ($inst['daily_energy_kwh'] ?? 0)) * $qty;
        }

        $totalConnectedKw = ($hhLoadKw * $households) + $institutionalLoadKw;

        $coincidenceFactor = match (strtolower($settlementDensity)) {
            'dense' => (float) ($parameters['coincidence_factor_dense'] ?? 0.75),
            'dispersed' => (float) ($parameters['coincidence_factor_dispersed'] ?? 0.60),
            'clustered' => (float) ($parameters['coincidence_factor_clustered'] ?? 0.70),
            default => (float) ($parameters['coincidence_factor_default'] ?? 0.70),
        };

        $lossMargin = (float) ($parameters['distribution_loss_margin'] ?? 0.10);
        $daysPerYear = (int) ($parameters['days_per_year'] ?? 365);

        $diversifiedKw = $totalConnectedKw * $coincidenceFactor;
        $lossKw = $diversifiedKw * $lossMargin;
        $totalDemandKw = $diversifiedKw + $lossKw;

        $householdDailyKwh = 0.0;
        foreach ($hhLoad['breakdown'] as $item) {
            $householdDailyKwh += (($item['wattage'] * $item['quantity_per_household'] * $item['hours_per_day']) / 1000.0) * $households;
        }

        $dailyKwh = $householdDailyKwh + $institutionalDailyKwh;
        $monthlyKwh = $dailyKwh * 30.0;
        $yearlyKwh = $dailyKwh * $daysPerYear;

        return [
            'household_connected_load_watts' => $hhLoad['household_connected_load_watts'],
            'household_connected_load_kw' => round($hhLoadKw, 3),
            'appliance_breakdown' => $hhLoad['breakdown'],
            'total_connected_load_kw' => round($totalConnectedKw, 3),
            'coincidence_factor_used' => round($coincidenceFactor, 2),
            'diversified_demand_kw' => round($diversifiedKw, 3),
            'distribution_loss_margin_used' => round($lossMargin, 3),
            'distribution_loss_kw' => round($lossKw, 3),
            'total_demand_kw' => round($totalDemandKw, 3),
            'peak_demand_kw' => round($totalDemandKw, 3),
            'daily_energy_kwh' => round($dailyKwh, 2),
            'monthly_energy_kwh' => round($monthlyKwh, 2),
            'yearly_energy_kwh' => round($yearlyKwh, 2),
            'solar_psh_used' => round((float) ($solarProfile['peak_sun_hours'] ?? 5.50), 2),
        ];
    }

    /**
     * Pure calculation: REMP v2.0 Final Rural Demand (FRD) Need Score (0–100).
     *
     * Formula:
     * - Base need: no electricity = 40; <4h/day = 30; 4–8h/day = 20; >8h/day = 10.
     * - Households: (households / 1000) * 20, capped at 20.
     * - Institutions: +5 per present core type (school, health_centre, water_pump, market), capped at 20.
     * - Demand: (total_demand_kw / 100) * 10, capped at 10.
     * - Outage: daily = 10, weekly = 5, rarely = 2, never = 0.
     * - Total capped at 100.
     *   75–100 = critical, 50–74.99 = high, 25–49.99 = moderate, 0–24.99 = low.
     *
     * @param  array<string, mixed>  $assessmentData
     * @return array{
     *     score: float,
     *     level: string,
     *     label: string,
     *     color: string,
     *     reason: string,
     *     breakdown: array{base: float, households: float, institutions: float, demand: float, outage: float},
     * }
     */
    public function calculateFrd(array $assessmentData): array
    {
        $hasElectricity = (bool) ($assessmentData['has_electricity'] ?? false);
        $hoursPerDay = (float) ($assessmentData['hours_per_day'] ?? 0);
        $households = max(0, (int) ($assessmentData['households'] ?? 0));
        $totalDemandKw = max(0.0, (float) ($assessmentData['total_demand_kw'] ?? 0));
        $outage = strtolower((string) ($assessmentData['outage_frequency'] ?? ($hasElectricity ? 'weekly' : 'daily')));

        if (! $hasElectricity) {
            $base = 40.0;
        } elseif ($hoursPerDay < 4.0) {
            $base = 30.0;
        } elseif ($hoursPerDay <= 8.0) {
            $base = 20.0;
        } else {
            $base = 10.0;
        }

        $householdsPts = min(20.0, ($households / 1000.0) * 20.0);

        $presentInstTypes = [];
        foreach (['school', 'health_centre', 'water_pump', 'market'] as $type) {
            if (! empty($assessmentData["has_{$type}"])) {
                $presentInstTypes[] = $type;
            }
        }
        if (isset($assessmentData['institutions']) && is_array($assessmentData['institutions'])) {
            foreach ($assessmentData['institutions'] as $inst) {
                $t = strtolower((string) ($inst['institution_type'] ?? ''));
                if (in_array($t, ['school', 'health_centre', 'water_pump', 'market'], true)) {
                    $presentInstTypes[] = $t;
                }
            }
        }
        $presentInstTypes = array_values(array_unique($presentInstTypes));
        $institutionsPts = min(20.0, count($presentInstTypes) * 5.0);

        $demandPts = min(10.0, ($totalDemandKw / 100.0) * 10.0);

        $outagePts = match ($outage) {
            'daily' => 10.0,
            'weekly' => 5.0,
            'rarely' => 2.0,
            default => 0.0,
        };

        $score = min(100.0, round($base + $householdsPts + $institutionsPts + $demandPts + $outagePts, 2));

        $frdEnum = match (true) {
            $score >= 75.0 => FrdLevel::Critical,
            $score >= 50.0 => FrdLevel::High,
            $score >= 25.0 => FrdLevel::Moderate,
            default => FrdLevel::Low,
        };

        $powerText = $hasElectricity ? "{$hoursPerDay} hrs/day electricity" : 'No electricity';
        $instLabels = array_map(static fn (string $t): string => str_replace('_', ' ', $t), $presentInstTypes);
        $instText = $instLabels !== [] ? implode(' + ', $instLabels).' present' : 'no core institutions recorded';
        $demandFormatted = number_format($totalDemandKw, 2);

        $reason = "{$frdEnum->label()}: {$powerText}, {$households} households, {$instText}, demand {$demandFormatted} kW.";

        return [
            'score' => $score,
            'level' => $frdEnum->value,
            'label' => $frdEnum->label(),
            'color' => $frdEnum->color(),
            'reason' => $reason,
            'breakdown' => [
                'base' => round($base, 2),
                'households' => round($householdsPts, 2),
                'institutions' => round($institutionsPts, 2),
                'demand' => round($demandPts, 2),
                'outage' => round($outagePts, 2),
            ],
        ];
    }

    /**
     * Creates an Assessment, snapshots parameters + solar + appliances, supersedes active prior assessment (unless draft),
     * logs activity, and invalidates GIS map cache.
     *
     * @param  array<string, mixed>  $data
     *
     * @throws AuthorizationException
     * @throws ValidationException
     */
    public function createAssessment(User $assessor, array $data, bool $asDraft = false): Assessment
    {
        if (! Gate::forUser($assessor)->allows('create', Assessment::class)) {
            throw new AuthorizationException('You are not authorized to create an energy needs assessment.');
        }

        $households = (int) ($data['households'] ?? 0);
        if ($households < 1) {
            throw ValidationException::withMessages([
                'households' => 'At least 1 household is required.',
            ]);
        }

        /** @var list<array<string, mixed>> $appliances */
        $appliances = is_array($data['appliances'] ?? null) ? $data['appliances'] : [];
        $hhCheck = $this->calculateHouseholdLoad($appliances);
        if ($hhCheck['breakdown'] === []) {
            throw ValidationException::withMessages([
                'appliances' => 'At least one appliance with positive wattage and quantity is required.',
            ]);
        }

        $community = Community::withoutGlobalScope(TenantScope::class)->findOrFail((int) $data['community_id']);
        $tenantId = isset($data['tenant_id']) ? (int) $data['tenant_id'] : ($community->tenant_id ?? $assessor->tenant_id);
        $stateId = $community->state_id;

        $parameters = $this->resolveParameters($tenantId, $stateId);
        $solarProfile = $this->resolveSolarProfile($tenantId, $stateId);

        /** @var list<array<string, mixed>> $institutions */
        $institutions = is_array($data['institutions'] ?? null) ? $data['institutions'] : [];

        $settlementDensity = (string) ($data['settlement_density'] ?? $community->settlement_type->value);

        $demand = $this->calculateCommunityDemand(
            $households,
            $appliances,
            $settlementDensity,
            $parameters,
            $solarProfile,
            $institutions,
        );

        $linkedVisit = isset($data['field_visit_id']) && $data['field_visit_id'] !== ''
            ? FieldVisit::withoutGlobalScope(TenantScope::class)->find((int) $data['field_visit_id'])
            : null;
        $linkedReport = isset($data['public_report_id']) && $data['public_report_id'] !== ''
            ? PublicReport::withoutGlobalScope(TenantScope::class)->find((int) $data['public_report_id'])
            : null;

        $frdInput = [
            'has_electricity' => $data['has_electricity'] ?? ($linkedReport ? $linkedReport->has_electricity : false),
            'hours_per_day' => $data['hours_per_day'] ?? ($linkedReport->hours_per_day ?? 0),
            'households' => $households,
            'total_demand_kw' => $demand['total_demand_kw'],
            'outage_frequency' => $data['outage_frequency'] ?? ($linkedReport ? $linkedReport->outage_frequency->value : 'daily'),
            'has_school' => $data['has_school'] ?? ($linkedVisit->has_school_verified ?? $linkedReport->has_school ?? false),
            'has_health_centre' => $data['has_health_centre'] ?? ($linkedVisit->has_health_centre_verified ?? $linkedReport->has_health_centre ?? false),
            'has_water_pump' => $data['has_water_pump'] ?? ($linkedVisit->has_water_pump_verified ?? $linkedReport->has_water_pump ?? false),
            'has_market' => $data['has_market'] ?? ($linkedVisit->has_market_verified ?? $linkedReport->has_market ?? false),
            'institutions' => $institutions,
        ];

        $frd = $this->calculateFrd($frdInput);

        $snapshot = [
            'parameters' => $parameters,
            'solar_profile' => $solarProfile,
            'settlement_density' => $settlementDensity,
            'frd_input' => $frdInput,
            'frd_breakdown' => $frd['breakdown'],
        ];

        $status = $asDraft ? AssessmentStatus::Draft : AssessmentStatus::Calculated;

        /** @var Assessment $assessment */
        $assessment = DB::transaction(function () use (
            $tenantId,
            $community,
            $linkedVisit,
            $linkedReport,
            $assessor,
            $status,
            $households,
            $demand,
            $snapshot,
            $frd,
            $data,
            $institutions,
            $asDraft,
        ): Assessment {
            $assessment = Assessment::withoutGlobalScope(TenantScope::class)->create([
                'tenant_id' => $tenantId,
                'state_id' => $community->state_id,
                'lga_id' => $community->lga_id,
                'ward_id' => $community->ward_id,
                'community_id' => $community->id,
                'field_visit_id' => $linkedVisit?->id,
                'public_report_id' => $linkedReport?->id,
                'assessor_id' => $assessor->id,
                'status' => $status,
                'households' => $households,
                'households_with_appliances' => $demand['appliance_breakdown'],
                'total_connected_load_kw' => $demand['total_connected_load_kw'],
                'diversified_demand_kw' => $demand['diversified_demand_kw'],
                'distribution_loss_kw' => $demand['distribution_loss_kw'],
                'total_demand_kw' => $demand['total_demand_kw'],
                'daily_energy_kwh' => $demand['daily_energy_kwh'],
                'monthly_energy_kwh' => $demand['monthly_energy_kwh'],
                'yearly_energy_kwh' => $demand['yearly_energy_kwh'],
                'peak_demand_kw' => $demand['peak_demand_kw'],
                'solar_psh_used' => $demand['solar_psh_used'],
                'coincidence_factor_used' => $demand['coincidence_factor_used'],
                'distribution_loss_margin_used' => $demand['distribution_loss_margin_used'],
                'parameters_snapshot' => $snapshot,
                'frd_level' => $frd['level'],
                'frd_score' => $frd['score'],
                'frd_reason' => $frd['reason'],
                'calculation_version' => self::CALCULATION_VERSION,
                'notes' => isset($data['notes']) ? trim((string) $data['notes']) : null,
            ]);

            foreach ($institutions as $inst) {
                AssessmentInstitution::query()->create([
                    'assessment_id' => $assessment->id,
                    'institution_type' => $inst['institution_type'],
                    'name' => $inst['name'] ?? null,
                    'quantity' => max(1, (int) ($inst['quantity'] ?? 1)),
                    'load_kw' => (float) ($inst['load_kw'] ?? 0),
                    'daily_energy_kwh' => (float) ($inst['daily_energy_kwh'] ?? 0),
                    'notes' => $inst['notes'] ?? null,
                ]);
            }

            if (! $asDraft) {
                Assessment::withoutGlobalScope(TenantScope::class)
                    ->where('community_id', $community->id)
                    ->where('id', '!=', $assessment->id)
                    ->whereIn('status', [AssessmentStatus::Calculated->value, AssessmentStatus::Approved->value])
                    ->update([
                        'status' => AssessmentStatus::Superseded->value,
                        'superseded_by' => $assessment->id,
                    ]);
            }

            return $assessment;
        });

        activity('assessments')
            ->causedBy($assessor)
            ->performedOn($assessment)
            ->withProperties([
                'tenant_id' => $assessment->tenant_id,
                'state_id' => $assessment->state_id,
                'community_id' => $assessment->community_id,
                'total_demand_kw' => (float) $assessment->total_demand_kw,
                'frd_level' => $assessment->frd_level->value,
                'frd_score' => (float) $assessment->frd_score,
            ])
            ->log($asDraft ? 'Energy assessment draft created' : 'Energy assessment calculated');

        app(GisService::class)->clearCacheForTenant($assessment->tenant_id);
        app(DashboardService::class)->clearDashboardCache($assessment->tenant_id, $assessment->state_id);

        return $assessment->load('institutions');
    }

    /**
     * Recalculates an existing assessment using CURRENT parameters by creating a NEW assessment
     * and superseding the old one (old record is never mutated).
     *
     * @throws AuthorizationException
     */
    public function recalculateAssessment(User $assessor, Assessment $assessment): Assessment
    {
        if (! Gate::forUser($assessor)->allows('recalculate', $assessment)) {
            throw new AuthorizationException('You are not authorized to recalculate this assessment.');
        }

        $assessment->load('institutions');
        $snapshot = $assessment->parameters_snapshot;
        $frdInput = is_array($snapshot['frd_input'] ?? null) ? $snapshot['frd_input'] : [];

        $institutions = $assessment->institutions->map(static fn (AssessmentInstitution $inst): array => [
            'institution_type' => $inst->institution_type->value,
            'name' => $inst->name,
            'quantity' => $inst->quantity,
            'load_kw' => (float) $inst->load_kw,
            'daily_energy_kwh' => (float) $inst->daily_energy_kwh,
            'notes' => $inst->notes,
        ])->all();

        return $this->createAssessment($assessor, [
            'tenant_id' => $assessment->tenant_id,
            'community_id' => $assessment->community_id,
            'field_visit_id' => $assessment->field_visit_id,
            'public_report_id' => $assessment->public_report_id,
            'households' => $assessment->households,
            'appliances' => $assessment->households_with_appliances,
            'institutions' => $institutions,
            'settlement_density' => $snapshot['settlement_density'] ?? 'clustered',
            'has_electricity' => $frdInput['has_electricity'] ?? false,
            'hours_per_day' => $frdInput['hours_per_day'] ?? 0,
            'outage_frequency' => $frdInput['outage_frequency'] ?? 'daily',
            'has_school' => $frdInput['has_school'] ?? false,
            'has_health_centre' => $frdInput['has_health_centre'] ?? false,
            'has_water_pump' => $frdInput['has_water_pump'] ?? false,
            'has_market' => $frdInput['has_market'] ?? false,
            'notes' => $assessment->notes,
        ], asDraft: false);
    }

    /**
     * Updates tenant/state assessment parameters by creating a new active version (deactivating prior).
     * Requires a non-empty change_reason and logs full old+new audit trail.
     *
     * @param  array<string, mixed>  $data
     *
     * @throws AuthorizationException
     * @throws ValidationException
     */
    public function updateParameters(
        User $actor,
        ?int $tenantId,
        ?int $stateId,
        array $data,
        string $changeReason,
    ): AssessmentParameter {
        if (! Gate::forUser($actor)->allows('manage', [AssessmentParameter::class, $tenantId, $stateId])) {
            throw new AuthorizationException('You are not authorized to edit assessment parameters for this jurisdiction.');
        }

        if (trim($changeReason) === '') {
            throw ValidationException::withMessages([
                'change_reason' => 'A change reason is required when updating assessment parameters.',
            ]);
        }

        $oldValues = $this->resolveParameters($tenantId, $stateId);

        /** @var AssessmentParameter $newParam */
        $newParam = DB::transaction(function () use ($actor, $tenantId, $stateId, $data, $changeReason): AssessmentParameter {
            AssessmentParameter::withoutGlobalScope(TenantScope::class)
                ->when($tenantId !== null, fn ($q) => $q->where('tenant_id', $tenantId), fn ($q) => $q->whereNull('tenant_id'))
                ->when($stateId !== null, fn ($q) => $q->where('state_id', $stateId), fn ($q) => $q->whereNull('state_id'))
                ->where('is_active', true)
                ->update(['is_active' => false]);

            return AssessmentParameter::withoutGlobalScope(TenantScope::class)->create([
                'tenant_id' => $tenantId,
                'state_id' => $stateId,
                'distribution_loss_margin' => (float) ($data['distribution_loss_margin'] ?? 0.10),
                'coincidence_factor_dense' => (float) ($data['coincidence_factor_dense'] ?? 0.75),
                'coincidence_factor_dispersed' => (float) ($data['coincidence_factor_dispersed'] ?? 0.60),
                'coincidence_factor_clustered' => (float) ($data['coincidence_factor_clustered'] ?? 0.70),
                'coincidence_factor_default' => (float) ($data['coincidence_factor_default'] ?? 0.70),
                'system_voltage' => (int) ($data['system_voltage'] ?? 230),
                'days_per_year' => (int) ($data['days_per_year'] ?? 365),
                'is_active' => true,
                'changed_by' => $actor->id,
                'change_reason' => trim($changeReason),
            ]);
        });

        activity('assessment_parameters')
            ->causedBy($actor)
            ->performedOn($newParam)
            ->withProperties([
                'tenant_id' => $tenantId,
                'state_id' => $stateId,
                'changed_by' => $actor->id,
                'change_reason' => trim($changeReason),
                'old' => $oldValues,
                'new' => $newParam->only([
                    'distribution_loss_margin',
                    'coincidence_factor_dense',
                    'coincidence_factor_dispersed',
                    'coincidence_factor_clustered',
                    'coincidence_factor_default',
                ]),
            ])
            ->log('Assessment parameters updated');

        return $newParam;
    }

    /**
     * Copies the Federal master appliance library to a tenant.
     */
    public function copyFederalAppliancesToTenant(Tenant $tenant): int
    {
        $masters = Appliance::withoutGlobalScope(TenantScope::class)
            ->whereNull('tenant_id')
            ->where('is_active', true)
            ->orderBy('sort_order')
            ->get();

        $count = 0;
        foreach ($masters as $master) {
            Appliance::withoutGlobalScope(TenantScope::class)->updateOrCreate(
                [
                    'tenant_id' => $tenant->id,
                    'name' => $master->name,
                ],
                [
                    'state_id' => $tenant->state_id,
                    'category' => $master->category->value,
                    'wattage' => $master->wattage ?: $master->rated_watts,
                    'typical_hours_per_day' => (float) $master->typical_hours_per_day > 0 ? $master->typical_hours_per_day : $master->daily_hours,
                    'is_essential' => $master->is_essential,
                    'is_productive' => $master->is_productive,
                    'sort_order' => $master->sort_order,
                    'is_active' => true,
                    'rated_watts' => $master->wattage ?: $master->rated_watts,
                    'daily_hours' => (float) $master->typical_hours_per_day > 0 ? $master->typical_hours_per_day : $master->daily_hours,
                    'is_default' => false,
                ],
            );
            $count++;
        }

        return $count;
    }

    /**
     * Real FRD lookup for a community (replaces Step 4 placeholder in GisService).
     * Uses latest approved/calculated Assessment; falls back to unverified (pending report) or unassessed.
     *
     * @return array{level: string, label: string, color: string, ring: string}
     */
    public function getFrdForCommunity(
        int|Community $community,
        ?Assessment $activeAssessment = null,
        ?bool $hasPendingReport = null,
        bool $preloaded = false,
    ): array {
        $communityId = $community instanceof Community ? $community->id : $community;

        if (! $preloaded) {
            $activeAssessment = Assessment::withoutGlobalScope(TenantScope::class)
                ->where('community_id', $communityId)
                ->whereIn('status', [AssessmentStatus::Approved->value, AssessmentStatus::Calculated->value])
                ->latest()
                ->first();

            if ($activeAssessment === null) {
                $hasPendingReport = PublicReport::withoutGlobalScope(TenantScope::class)
                    ->where('community_id', $communityId)
                    ->where('status', ReportStatus::Pending)
                    ->exists();
            }
        }

        if ($activeAssessment !== null) {
            $level = $activeAssessment->frd_level;

            return [
                'level' => $level->value,
                'label' => $level->label(),
                'color' => $level->color(),
                'ring' => 'verified',
            ];
        }

        if ($hasPendingReport === true) {
            return [
                'level' => 'unverified',
                'label' => 'Unverified',
                'color' => '#94A3B8',
                'ring' => 'dashed',
            ];
        }

        return [
            'level' => 'unassessed',
            'label' => 'Unassessed',
            'color' => '#94A3B8',
            'ring' => 'none',
        ];
    }
}
