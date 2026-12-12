<?php

namespace Database\Seeders;

use App\Enums\AssessmentStatus;
use App\Enums\FundingSource;
use App\Enums\PlanItemStatus;
use App\Enums\PlanStatus;
use App\Enums\PrioritisationScope;
use App\Enums\PrioritisationStatus;
use App\Enums\RecommendationStatus;
use App\Enums\ReportStatus;
use App\Enums\SolutionType;
use App\Enums\UserRole;
use App\Enums\UserStatus;
use App\Enums\VisitStatus;
use App\Models\Assessment;
use App\Models\Community;
use App\Models\CostEstimate;
use App\Models\CostTemplate;
use App\Models\FieldVisit;
use App\Models\InvestmentPlan;
use App\Models\InvestmentPlanItem;
use App\Models\Lga;
use App\Models\PrioritisationEntry;
use App\Models\PrioritisationRun;
use App\Models\PublicReport;
use App\Models\Recommendation;
use App\Models\Tenant;
use App\Models\User;
use App\Scopes\TenantScope;
use App\Services\TenantContext;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DemoPilotSeeder extends Seeder
{
    public function run(): void
    {
        $kogiTenant = Tenant::query()->where('slug', 'kogi')->first();
        if ($kogiTenant === null || $kogiTenant->state_id === null) {
            return;
        }

        RoleSeeder::seedFederalRoles();
        RoleSeeder::seedRolesForTenant($kogiTenant->id);

        // 1. Federal Super Admin
        $federalAdmin = User::withoutGlobalScope(TenantScope::class)->updateOrCreate(
            ['email' => 'admin@remp.gov.ng'],
            [
                'name' => 'Federal Super Admin',
                'password' => Hash::make('password'),
                'tenant_id' => null,
                'state_id' => null,
                'status' => UserStatus::Active,
                'email_verified_at' => now(),
            ],
        );
        setPermissionsTeamId(TenantContext::FEDERAL_TEAM_ID);
        if (! $federalAdmin->hasRole(UserRole::SuperAdmin->value)) {
            $federalAdmin->assignRole(UserRole::SuperAdmin->value);
        }

        // 2. Kogi State Admin
        $stateAdmin = User::withoutGlobalScope(TenantScope::class)->updateOrCreate(
            ['email' => 'admin@kogi.remp.gov.ng'],
            [
                'name' => 'Kogi State Admin',
                'password' => Hash::make('password'),
                'tenant_id' => $kogiTenant->id,
                'state_id' => $kogiTenant->state_id,
                'status' => UserStatus::Active,
                'email_verified_at' => now(),
            ],
        );
        setPermissionsTeamId($kogiTenant->id);
        if (! $stateAdmin->hasRole(UserRole::StateAdmin->value)) {
            $stateAdmin->assignRole(UserRole::StateAdmin->value);
        }

        // 3. 3 LGA Officers (Okene, Idah, Kabba/Bunu)
        $pilotLgas = Lga::withoutGlobalScope(TenantScope::class)
            ->where('tenant_id', $kogiTenant->id)
            ->whereIn('slug', ['okene', 'idah', 'kabba-bunu'])
            ->get()
            ->keyBy('slug');

        foreach (['okene' => 'Okene', 'idah' => 'Idah', 'kabba-bunu' => 'Kabba/Bunu'] as $slug => $label) {
            $lga = $pilotLgas->get($slug);
            $officer = User::withoutGlobalScope(TenantScope::class)->updateOrCreate(
                ['email' => "officer.{$slug}@kogi.remp.gov.ng"],
                [
                    'name' => "{$label} LGA Officer",
                    'password' => Hash::make('password'),
                    'tenant_id' => $kogiTenant->id,
                    'state_id' => $kogiTenant->state_id,
                    'lga_id' => $lga?->id,
                    'assigned_lga_ids' => $lga !== null ? [$lga->id] : [],
                    'status' => UserStatus::Active,
                    'email_verified_at' => now(),
                ],
            );
            setPermissionsTeamId($kogiTenant->id);
            if (! $officer->hasRole(UserRole::LgaOfficer->value)) {
                $officer->assignRole(UserRole::LgaOfficer->value);
            }
        }

        // 4. 2 Field Collectors
        $allPilotLgaIds = $pilotLgas->pluck('id')->map(static fn (mixed $id): int => (int) $id)->values()->all();
        $collectors = [];
        foreach ([1, 2] as $num) {
            $collector = User::withoutGlobalScope(TenantScope::class)->updateOrCreate(
                ['email' => "collector{$num}@kogi.remp.gov.ng"],
                [
                    'name' => "Kogi Field Collector {$num}",
                    'password' => Hash::make('password'),
                    'tenant_id' => $kogiTenant->id,
                    'state_id' => $kogiTenant->state_id,
                    'assigned_lga_ids' => $allPilotLgaIds,
                    'status' => UserStatus::Active,
                    'email_verified_at' => now(),
                ],
            );
            setPermissionsTeamId($kogiTenant->id);
            if (! $collector->hasRole(UserRole::FieldCollector->value)) {
                $collector->assignRole(UserRole::FieldCollector->value);
            }
            $collectors[] = $collector;
        }

        // 5. 1 Energy Analyst
        $analyst = User::withoutGlobalScope(TenantScope::class)->updateOrCreate(
            ['email' => 'analyst@kogi.remp.gov.ng'],
            [
                'name' => 'Kogi Energy Analyst',
                'password' => Hash::make('password'),
                'tenant_id' => $kogiTenant->id,
                'state_id' => $kogiTenant->state_id,
                'status' => UserStatus::Active,
                'email_verified_at' => now(),
            ],
        );
        setPermissionsTeamId($kogiTenant->id);
        if (! $analyst->hasRole(UserRole::EnergyAnalyst->value)) {
            $analyst->assignRole(UserRole::EnergyAnalyst->value);
        }

        // 5b. 1 Stakeholder Viewer (Read-only)
        $stakeholder = User::withoutGlobalScope(TenantScope::class)->updateOrCreate(
            ['email' => 'stakeholder@kogi.remp.gov.ng'],
            [
                'name' => 'Kogi Stakeholder Viewer',
                'password' => Hash::make('password'),
                'tenant_id' => $kogiTenant->id,
                'state_id' => $kogiTenant->state_id,
                'status' => UserStatus::Active,
                'email_verified_at' => now(),
            ],
        );
        setPermissionsTeamId($kogiTenant->id);
        if (! $stakeholder->hasRole(UserRole::StakeholderViewer->value)) {
            $stakeholder->assignRole(UserRole::StakeholderViewer->value);
        }

        // 6. Demo Reports, Visits, Assessments, Recommendations, Cost Estimates, Prioritisation Run, Investment Plan
        $communities = Community::withoutGlobalScope(TenantScope::class)
            ->where('tenant_id', $kogiTenant->id)
            ->orderBy('id')
            ->limit(10)
            ->get();

        if ($communities->isEmpty()) {
            return;
        }

        $costTemplate = CostTemplate::withoutGlobalScope(TenantScope::class)->firstOrCreate(
            ['tenant_id' => $kogiTenant->id, 'name' => 'Kogi 2026 Default'],
            [
                'state_id' => $kogiTenant->state_id,
                'price_year' => 2026,
                'inflation_index' => 1.000,
                'currency' => 'NGN',
                'is_default' => true,
                'is_active' => true,
            ],
        );

        $run = PrioritisationRun::withoutGlobalScope(TenantScope::class)->updateOrCreate(
            ['tenant_id' => $kogiTenant->id, 'name' => 'Kogi 2026 Pilot Prioritisation'],
            [
                'scope' => PrioritisationScope::State,
                'state_id' => $kogiTenant->state_id,
                'weights_snapshot' => ['need' => 30, 'population' => 25, 'institutions' => 20, 'cost_effectiveness' => 15, 'feasibility' => 10, 'equity_modifier' => false, 'equity_boost' => 0],
                'equity_modifier_enabled' => false,
                'equity_boost_value' => 0,
                'total_communities_ranked' => min(5, $communities->count()),
                'total_capex' => 0,
                'created_by' => $stateAdmin->id,
                'status' => PrioritisationStatus::Published,
                'published_at' => now(),
            ],
        );

        $plan = InvestmentPlan::withoutGlobalScope(TenantScope::class)->updateOrCreate(
            ['tenant_id' => $kogiTenant->id, 'name' => 'Kogi 2026 Pilot Investment Plan'],
            [
                'scope' => 'state',
                'state_id' => $kogiTenant->state_id,
                'plan_year' => 2026,
                'total_selected' => min(5, $communities->count()),
                'total_capex' => 0,
                'total_households' => 0,
                'total_beneficiaries' => 0,
                'total_demand_kw' => 0,
                'status' => PlanStatus::Approved,
                'created_by' => $stateAdmin->id,
                'approved_by' => $stateAdmin->id,
                'approved_at' => now(),
            ],
        );

        $runTotalCapex = 0.0;
        $planTotalHh = 0;
        $planTotalBen = 0;
        $planTotalDemand = 0.0;

        foreach ($communities as $idx => $community) {
            $seq = str_pad((string) ($idx + 1), 6, '0', STR_PAD_LEFT);
            $trackingCode = "NG-KG-2026-{$seq}";
            $isVerified = $idx < 5;

            $report = PublicReport::withoutGlobalScope(TenantScope::class)->updateOrCreate(
                ['tracking_code' => $trackingCode],
                [
                    'tenant_id' => $kogiTenant->id,
                    'state_id' => $kogiTenant->state_id,
                    'lga_id' => $community->lga_id,
                    'ward_id' => $community->ward_id,
                    'community_id' => $community->id,
                    'community_name' => $community->name,
                    'reporter_name' => 'Community Leader',
                    'reporter_type' => 'community_leader',
                    'has_electricity' => false,
                    'electricity_source' => 'none',
                    'outage_frequency' => 'daily',
                    'main_challenge' => 'No grid access for households, clinic, and school.',
                    'priority_need' => 'lighting',
                    'households_affected' => $community->estimated_households ?? 250,
                    'has_school' => true,
                    'has_health_centre' => $idx % 2 === 0,
                    'has_water_pump' => true,
                    'has_market' => $idx % 2 === 0,
                    'status' => $isVerified ? ReportStatus::Verified : ReportStatus::Pending,
                    'source' => 'web',
                    'verified_by' => $isVerified ? $stateAdmin->id : null,
                    'verified_at' => $isVerified ? now() : null,
                ],
            );

            if (! $isVerified) {
                continue;
            }

            $visit = FieldVisit::withoutGlobalScope(TenantScope::class)->updateOrCreate(
                ['tenant_id' => $kogiTenant->id, 'community_id' => $community->id, 'public_report_id' => $report->id],
                [
                    'state_id' => $kogiTenant->state_id,
                    'lga_id' => $community->lga_id,
                    'ward_id' => $community->ward_id,
                    'collector_id' => $collectors[$idx % count($collectors)]->id,
                    'visit_date' => now()->subDays(5 - $idx)->toDateString(),
                    'visit_status' => VisitStatus::Verified,
                    'households_counted' => $community->estimated_households ?? 280,
                    'has_school_verified' => true,
                    'has_health_centre_verified' => true,
                    'has_water_pump_verified' => true,
                    'has_market_verified' => false,
                    'has_grid_nearby' => false,
                    'grid_distance_km' => 18.5,
                    'settlement_density' => 'clustered',
                    'terrain' => 'flat',
                    'security_status' => 'safe',
                    'access_road' => 'good',
                    'submitted_at' => now()->subDays(4),
                    'verified_by' => $stateAdmin->id,
                    'verified_at' => now()->subDays(3),
                ],
            );

            $hh = $visit->households_counted ?? 280;
            $demandKw = round($hh * 0.25, 3);
            $frdScore = round(88.0 - ($idx * 4.5), 2);
            $frdLevel = $frdScore >= 75 ? 'critical' : 'high';

            $assessment = Assessment::withoutGlobalScope(TenantScope::class)->updateOrCreate(
                ['tenant_id' => $kogiTenant->id, 'community_id' => $community->id, 'field_visit_id' => $visit->id],
                [
                    'state_id' => $kogiTenant->state_id,
                    'lga_id' => $community->lga_id,
                    'ward_id' => $community->ward_id,
                    'public_report_id' => $report->id,
                    'assessor_id' => $analyst->id,
                    'status' => AssessmentStatus::Approved,
                    'households' => $hh,
                    'households_with_appliances' => [],
                    'total_connected_load_kw' => round($demandKw * 1.3, 3),
                    'diversified_demand_kw' => round($demandKw * 0.91, 3),
                    'distribution_loss_kw' => round($demandKw * 0.09, 3),
                    'total_demand_kw' => $demandKw,
                    'daily_energy_kwh' => round($demandKw * 6.0, 2),
                    'monthly_energy_kwh' => round($demandKw * 180.0, 2),
                    'yearly_energy_kwh' => round($demandKw * 2190.0, 2),
                    'peak_demand_kw' => $demandKw,
                    'solar_psh_used' => 5.50,
                    'coincidence_factor_used' => 0.70,
                    'distribution_loss_margin_used' => 0.100,
                    'parameters_snapshot' => ['source' => 'demo_pilot'],
                    'frd_level' => $frdLevel,
                    'frd_score' => $frdScore,
                    'frd_reason' => 'Pilot verified rural demand assessment.',
                    'approved_by' => $stateAdmin->id,
                    'approved_at' => now()->subDays(2),
                ],
            );

            $rec = Recommendation::withoutGlobalScope(TenantScope::class)->updateOrCreate(
                ['tenant_id' => $kogiTenant->id, 'assessment_id' => $assessment->id],
                [
                    'state_id' => $kogiTenant->state_id,
                    'lga_id' => $community->lga_id,
                    'ward_id' => $community->ward_id,
                    'community_id' => $community->id,
                    'field_visit_id' => $visit->id,
                    'recommender_id' => $analyst->id,
                    'status' => RecommendationStatus::Approved,
                    'solution_type' => SolutionType::SolarHybridMiniGrid,
                    'solution_name' => 'Solar Hybrid Mini-Grid — '.round($demandKw * 1.25, 1).' kW',
                    'confidence_score' => 90.0,
                    'feasibility_score' => 88.0,
                    'reasoning' => 'Clustered rural settlement with verified demand and institutional anchor loads.',
                    'reasoning_breakdown' => ['demand_kw' => $demandKw, 'households' => $hh],
                    'system_size_kw' => round($demandKw * 1.25, 3),
                    'battery_capacity_kwh' => round($demandKw * 9.0, 2),
                    'panel_count' => (int) ceil(($demandKw * 1.25 * 1000) / 550),
                    'estimated_households_served' => $hh,
                    'estimated_beneficiaries' => (int) round($hh * 5.5),
                    'approved_by' => $stateAdmin->id,
                    'approved_at' => now()->subDay(),
                ],
            );

            $grandTotal = round($demandKw * 650_000, 2);
            $costEstimate = CostEstimate::withoutGlobalScope(TenantScope::class)->updateOrCreate(
                ['tenant_id' => $kogiTenant->id, 'recommendation_id' => $rec->id],
                [
                    'cost_template_id' => $costTemplate->id,
                    'price_year_used' => 2026,
                    'inflation_index_used' => 1.000,
                    'currency' => 'NGN',
                    'status' => RecommendationStatus::Approved,
                    'line_items' => [],
                    'subtotal' => round($grandTotal / 1.05, 2),
                    'logistics_total' => 2_500_000,
                    'contingency_total' => round($grandTotal - ($grandTotal / 1.05), 2),
                    'grand_total' => $grandTotal,
                    'cost_per_household' => round($grandTotal / max(1, $hh), 2),
                    'cost_per_kw' => round($grandTotal / max(1, (float) $rec->system_size_kw), 2),
                    'cost_per_beneficiary' => round($grandTotal / max(1, (int) $rec->estimated_beneficiaries), 2),
                    'approved_by' => $stateAdmin->id,
                    'approved_at' => now()->subDay(),
                ],
            );

            $entry = PrioritisationEntry::query()->updateOrCreate(
                ['prioritisation_run_id' => $run->id, 'community_id' => $community->id],
                [
                    'tenant_id' => $kogiTenant->id,
                    'state_id' => $kogiTenant->state_id,
                    'lga_id' => $community->lga_id,
                    'ward_id' => $community->ward_id,
                    'assessment_id' => $assessment->id,
                    'recommendation_id' => $rec->id,
                    'cost_estimate_id' => $costEstimate->id,
                    'rank' => $idx + 1,
                    'rank_within_state' => $idx + 1,
                    'score_need' => round($frdScore * 0.30, 2),
                    'score_population' => round(min(($hh / 1000) * 100, 100) * 0.25, 2),
                    'score_institutions' => 10.0,
                    'score_cost_effectiveness' => 10.5,
                    'score_feasibility' => 8.8,
                    'equity_bonus' => 0.0,
                    'total_score' => round(($frdScore * 0.30) + 35.0, 2),
                    'demand_kw' => $demandKw,
                    'households' => $hh,
                    'beneficiaries' => (int) $rec->estimated_beneficiaries,
                    'solution_type' => $rec->solution_type->value,
                    'grand_total' => $grandTotal,
                    'cost_per_household' => (float) $costEstimate->cost_per_household,
                    'cost_per_kw' => (float) $costEstimate->cost_per_kw,
                    'frd_score' => $frdScore,
                    'frd_level' => $frdLevel,
                ],
            );

            InvestmentPlanItem::query()->updateOrCreate(
                ['investment_plan_id' => $plan->id, 'community_id' => $community->id],
                [
                    'prioritisation_entry_id' => $entry->id,
                    'assessment_id' => $assessment->id,
                    'recommendation_id' => $rec->id,
                    'cost_estimate_id' => $costEstimate->id,
                    'rank' => $idx + 1,
                    'phase' => $idx < 2 ? 1 : ($idx < 4 ? 2 : 3),
                    'funding_source' => FundingSource::Blended->value,
                    'status' => PlanItemStatus::Planned->value,
                ],
            );

            $runTotalCapex += $grandTotal;
            $planTotalHh += $hh;
            $planTotalBen += (int) $rec->estimated_beneficiaries;
            $planTotalDemand += $demandKw;
        }

        $run->update(['total_capex' => round($runTotalCapex, 2)]);
        $plan->update([
            'total_capex' => round($runTotalCapex, 2),
            'total_households' => $planTotalHh,
            'total_beneficiaries' => $planTotalBen,
            'total_demand_kw' => round($planTotalDemand, 3),
        ]);
    }
}
