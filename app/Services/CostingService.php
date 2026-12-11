<?php

namespace App\Services;

use App\Enums\CostComponent;
use App\Enums\CostUnit;
use App\Enums\RecommendationStatus;
use App\Enums\SolutionType;
use App\Models\CostEstimate;
use App\Models\CostItem;
use App\Models\CostTemplate;
use App\Models\FieldVisit;
use App\Models\Recommendation;
use App\Models\User;
use App\Scopes\TenantScope;
use Database\Seeders\CostTemplateSeeder;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

class CostingService
{
    public const float CONTINGENCY_RATE = 0.05;

    /**
     * Resolves active CostTemplate: State -> Tenant default -> Federal default.
     */
    public function resolveTemplate(?int $tenantId, ?int $stateId): CostTemplate
    {
        $template = null;

        if ($tenantId !== null && $stateId !== null) {
            $template = CostTemplate::withoutGlobalScope(TenantScope::class)
                ->with('items')
                ->where('tenant_id', $tenantId)
                ->where('state_id', $stateId)
                ->where('is_active', true)
                ->where('is_default', true)
                ->latest()
                ->first();
        }

        if ($template === null && $tenantId !== null) {
            $template = CostTemplate::withoutGlobalScope(TenantScope::class)
                ->with('items')
                ->where('tenant_id', $tenantId)
                ->where('is_active', true)
                ->where('is_default', true)
                ->latest()
                ->first();
        }

        if ($template === null) {
            $template = CostTemplate::withoutGlobalScope(TenantScope::class)
                ->with('items')
                ->whereNull('tenant_id')
                ->whereNull('state_id')
                ->where('is_active', true)
                ->where('is_default', true)
                ->latest()
                ->first();
        }

        if ($template === null) {
            (new CostTemplateSeeder)->run();

            /** @var CostTemplate $seeded */
            $seeded = CostTemplate::withoutGlobalScope(TenantScope::class)
                ->with('items')
                ->whereNull('tenant_id')
                ->where('is_default', true)
                ->latest()
                ->firstOrFail();

            return $seeded;
        }

        return $template;
    }

    /**
     * Pure calculation: logistics multiplier from terrain, grid distance, and security status.
     */
    public function calculateLogisticsMultiplier(
        ?string $terrain = 'flat',
        ?float $gridDistanceKm = null,
        ?string $securityStatus = 'safe',
    ): float {
        $multiplier = match (strtolower((string) $terrain)) {
            'hilly' => 1.15,
            'riverine' => 1.35,
            'forest' => 1.20,
            'rocky' => 1.25,
            default => 1.00,
        };

        if ($gridDistanceKm !== null) {
            if ($gridDistanceKm > 100.0) {
                $multiplier *= 1.30;
            } elseif ($gridDistanceKm > 50.0) {
                $multiplier *= 1.15;
            }
        }

        if (strtolower((string) $securityStatus) === 'restricted') {
            $multiplier *= 1.20;
        }

        return round($multiplier, 4);
    }

    /**
     * Pure calculation: computes line items, subtotal, 5% contingency, grand total, and unit KPIs.
     *
     * @return array{
     *     line_items: list<array{component: string, label: string, unit: string, unit_price: float, quantity: float, line_total: float, description: string}>,
     *     subtotal: float,
     *     logistics_total: float,
     *     contingency: float,
     *     grand_total: float,
     *     per_household: float,
     *     per_kw: float|null,
     *     per_beneficiary: float|null,
     *     logistics_multiplier: float,
     * }
     */
    public function calculate(Recommendation $recommendation, CostTemplate $template, ?FieldVisit $visit = null): array
    {
        $template->loadMissing('items');

        $isShs = $recommendation->solution_type === SolutionType::SolarHomeSystem;
        $households = max(1, (int) ($recommendation->estimated_households_served ?? 1));
        $beneficiaries = max(1, (int) ($recommendation->estimated_beneficiaries ?? round($households * 5.5)));
        $systemSizeKw = $recommendation->system_size_kw !== null ? (float) $recommendation->system_size_kw : 0.0;
        $batteryKwh = $recommendation->battery_capacity_kwh !== null ? (float) $recommendation->battery_capacity_kwh : 0.0;

        $breakdown = $recommendation->reasoning_breakdown;
        $density = strtolower((string) ($visit?->settlement_density->value ?? $breakdown['density'] ?? 'clustered'));
        $terrain = (string) ($visit?->terrain->value ?? $breakdown['terrain'] ?? 'flat');
        $security = (string) ($visit?->security_status->value ?? $breakdown['security'] ?? 'safe');
        $gridDistance = $visit?->grid_distance_km !== null
            ? (float) $visit->grid_distance_km
            : (isset($breakdown['grid_distance']) ? (float) $breakdown['grid_distance'] : null);

        $logisticsMultiplier = $this->calculateLogisticsMultiplier($terrain, $gridDistance, $security);
        $inflation = (float) $template->inflation_index;

        $lineItems = [];
        $subtotal = 0.0;
        $logisticsTotal = 0.0;

        foreach ($template->items->where('is_active', true) as $item) {
            $component = $item->component;
            $basePrice = (float) $item->unit_price;
            $unitPrice = $basePrice;
            $qty = 0.0;

            switch ($component) {
                case CostComponent::SolarPanels:
                    $qty = $isShs ? round($households * 0.3, 2) : $systemSizeKw;
                    break;
                case CostComponent::Batteries:
                    $qty = $isShs ? round($households * 1.2, 2) : $batteryKwh;
                    break;
                case CostComponent::Inverter:
                    $qty = $isShs ? round($households * 0.3, 2) : $systemSizeKw;
                    break;
                case CostComponent::MountingStructure:
                    $qty = $isShs ? (float) $households : $systemSizeKw;
                    break;
                case CostComponent::WiringDistribution:
                    if ($isShs) {
                        $qty = (float) $households;
                    } else {
                        $qty = $density === 'dispersed' ? round($systemSizeKw * 1.3, 2) : $systemSizeKw;
                    }
                    break;
                case CostComponent::InstallationLabour:
                    $qty = $isShs ? (float) $households : $systemSizeKw;
                    break;
                case CostComponent::LogisticsTransport:
                    $qty = 1.0;
                    $unitPrice = round($basePrice * $logisticsMultiplier, 2);
                    break;
                case CostComponent::CommunityTraining:
                case CostComponent::MonitoringMaintenance:
                    $qty = 1.0;
                    break;
            }

            if ((float) $item->min_qty > 0 && $qty < (float) $item->min_qty) {
                $qty = (float) $item->min_qty;
            }

            $lineTotal = round($unitPrice * $qty * $inflation, 2);
            $subtotal += $lineTotal;

            if ($component === CostComponent::LogisticsTransport) {
                $logisticsTotal = $lineTotal;
            }

            $lineItems[] = [
                'component' => $component->value,
                'label' => $component->label(),
                'unit' => $item->unit->value,
                'unit_price' => $unitPrice,
                'quantity' => $qty,
                'line_total' => $lineTotal,
                'description' => $item->unit_description ?? $component->label(),
            ];
        }

        $subtotal = round($subtotal, 2);
        $contingency = round($subtotal * self::CONTINGENCY_RATE, 2);
        $grandTotal = round($subtotal + $contingency, 2);

        return [
            'line_items' => $lineItems,
            'subtotal' => $subtotal,
            'logistics_total' => round($logisticsTotal, 2),
            'contingency' => $contingency,
            'grand_total' => $grandTotal,
            'per_household' => round($grandTotal / $households, 2),
            'per_kw' => $systemSizeKw > 0 ? round($grandTotal / $systemSizeKw, 2) : null,
            'per_beneficiary' => round($grandTotal / $beneficiaries, 2),
            'logistics_multiplier' => $logisticsMultiplier,
        ];
    }

    /**
     * Generates and persists a snapshot CostEstimate for a Recommendation, superseding any prior active estimate.
     */
    public function createEstimate(
        Recommendation $recommendation,
        ?CostTemplate $template = null,
        ?FieldVisit $visit = null,
    ): CostEstimate {
        $resolvedTemplate = $template ?? $this->resolveTemplate($recommendation->tenant_id, $recommendation->state_id);
        $visitModel = $visit ?? $recommendation->fieldVisit;
        $calc = $this->calculate($recommendation, $resolvedTemplate, $visitModel);

        return DB::transaction(function () use ($recommendation, $resolvedTemplate, $calc): CostEstimate {
            $estimate = CostEstimate::withoutGlobalScope(TenantScope::class)->create([
                'tenant_id' => $recommendation->tenant_id,
                'recommendation_id' => $recommendation->id,
                'cost_template_id' => $resolvedTemplate->id,
                'price_year_used' => $resolvedTemplate->price_year,
                'inflation_index_used' => (float) $resolvedTemplate->inflation_index,
                'currency' => $resolvedTemplate->currency,
                'status' => RecommendationStatus::Generated,
                'line_items' => $calc['line_items'],
                'subtotal' => $calc['subtotal'],
                'logistics_total' => $calc['logistics_total'],
                'contingency_total' => $calc['contingency'],
                'grand_total' => $calc['grand_total'],
                'cost_per_household' => $calc['per_household'],
                'cost_per_kw' => $calc['per_kw'],
                'cost_per_beneficiary' => $calc['per_beneficiary'],
            ]);

            CostEstimate::withoutGlobalScope(TenantScope::class)
                ->where('recommendation_id', $recommendation->id)
                ->where('id', '!=', $estimate->id)
                ->whereIn('status', [RecommendationStatus::Generated->value, RecommendationStatus::Approved->value])
                ->update([
                    'status' => RecommendationStatus::Superseded->value,
                    'superseded_by' => $estimate->id,
                ]);

            return $estimate;
        });
    }

    /**
     * Creates a new CostTemplate version (deactivating previous active default) with required change_reason.
     * Never mutates existing template prices in place so historical CostEstimate records remain auditable.
     *
     * @param  array{name: string, price_year: int, inflation_index: float}  $header
     * @param  list<array{component: string, unit: string, unit_price: float, unit_description?: string|null, sort_order?: int}>  $items
     *
     * @throws AuthorizationException
     * @throws ValidationException
     */
    public function updateTemplateVersion(
        User $actor,
        ?int $tenantId,
        ?int $stateId,
        array $header,
        array $items,
        string $changeReason,
    ): CostTemplate {
        if (! Gate::forUser($actor)->allows('manage', [CostTemplate::class, $tenantId, $stateId])) {
            throw new AuthorizationException('You are not authorized to update cost templates for this jurisdiction.');
        }

        if (trim($changeReason) === '') {
            throw ValidationException::withMessages([
                'change_reason' => 'A change reason is required when updating a cost template.',
            ]);
        }

        /** @var CostTemplate $newTemplate */
        $newTemplate = DB::transaction(function () use ($actor, $tenantId, $stateId, $header, $items, $changeReason): CostTemplate {
            CostTemplate::withoutGlobalScope(TenantScope::class)
                ->when($tenantId !== null, fn ($q) => $q->where('tenant_id', $tenantId), fn ($q) => $q->whereNull('tenant_id'))
                ->when($stateId !== null, fn ($q) => $q->where('state_id', $stateId), fn ($q) => $q->whereNull('state_id'))
                ->where('is_active', true)
                ->update(['is_active' => false, 'is_default' => false]);

            $template = CostTemplate::withoutGlobalScope(TenantScope::class)->create([
                'tenant_id' => $tenantId,
                'state_id' => $stateId,
                'name' => trim($header['name']),
                'price_year' => (int) $header['price_year'],
                'inflation_index' => (float) $header['inflation_index'],
                'currency' => 'NGN',
                'technology' => 'mini_grid',
                'is_default' => true,
                'is_active' => true,
                'changed_by' => $actor->id,
                'change_reason' => trim($changeReason),
            ]);

            foreach ($items as $idx => $item) {
                CostItem::query()->create([
                    'cost_template_id' => $template->id,
                    'component' => CostComponent::from($item['component'])->value,
                    'unit' => CostUnit::from($item['unit'])->value,
                    'unit_price' => (float) $item['unit_price'],
                    'unit_description' => $item['unit_description'] ?? null,
                    'min_qty' => 0,
                    'is_active' => true,
                    'sort_order' => (int) ($item['sort_order'] ?? ($idx + 1)),
                ]);
            }

            return $template->load('items');
        });

        activity('cost_templates')
            ->causedBy($actor)
            ->performedOn($newTemplate)
            ->withProperties([
                'tenant_id' => $tenantId,
                'state_id' => $stateId,
                'price_year' => $newTemplate->price_year,
                'inflation_index' => (float) $newTemplate->inflation_index,
                'change_reason' => trim($changeReason),
            ])
            ->log('Cost template version created');

        return $newTemplate;
    }
}
