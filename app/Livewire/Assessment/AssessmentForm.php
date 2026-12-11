<?php

namespace App\Livewire\Assessment;

use App\Actions\FindReportByTrackingCode;
use App\Enums\InstitutionType;
use App\Models\Appliance;
use App\Models\Assessment;
use App\Models\Community;
use App\Models\FieldVisit;
use App\Models\Lga;
use App\Models\User;
use App\Models\Ward;
use App\Scopes\TenantScope;
use App\Services\AssessmentService;
use App\Services\GeographyLookupService;
use App\Services\TenantContext;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts.app')]
#[Title('Energy Needs Assessment Form — REMP')]
class AssessmentForm extends Component
{
    public ?Assessment $assessment = null;

    public int $step = 1;

    // Step 1: Community & Source
    public string $trackingSearch = '';

    public ?int $public_report_id = null;

    public ?int $field_visit_id = null;

    public ?int $state_id = null;

    public ?int $lga_id = null;

    public ?int $ward_id = null;

    public ?int $community_id = null;

    public int $households = 100;

    public string $settlement_density = 'clustered';

    public bool $has_electricity = false;

    public int $hours_per_day = 0;

    public string $outage_frequency = 'daily';

    public string $notes = '';

    // Step 2: Appliances
    /** @var list<array{selected: bool, appliance_id: int|null, name: string, wattage: int, quantity_per_household: int, hours_per_day: float}> */
    public array $appliances = [];

    public string $customName = '';

    public int $customWattage = 50;

    public int $customQty = 1;

    public float $customHours = 4.0;

    // Step 3: Institutions
    /** @var list<array{institution_type: string, name: string, quantity: int, load_kw: float, daily_energy_kwh: float}> */
    public array $institutions = [];

    public function mount(?Assessment $assessment = null, ?TenantContext $tenantContext = null): void
    {
        $tenant = $tenantContext?->get() ?? app(TenantContext::class)->get();
        if ($tenant?->state_id !== null) {
            $this->state_id = $tenant->state_id;
        }

        if ($assessment !== null && $assessment->exists) {
            $this->authorize('update', $assessment);
            $this->assessment = $assessment->load('institutions');
            $this->state_id = $assessment->state_id;
            $this->lga_id = $assessment->lga_id;
            $this->ward_id = $assessment->ward_id;
            $this->community_id = $assessment->community_id;
            $this->households = $assessment->households;
            $this->notes = $assessment->notes ?? '';

            foreach ($assessment->households_with_appliances as $item) {
                $this->appliances[] = [
                    'selected' => true,
                    'appliance_id' => isset($item['appliance_id']) ? (int) $item['appliance_id'] : null,
                    'name' => (string) ($item['name'] ?? 'Appliance'),
                    'wattage' => (int) ($item['wattage'] ?? 0),
                    'quantity_per_household' => (int) ($item['quantity_per_household'] ?? 1),
                    'hours_per_day' => (float) ($item['hours_per_day'] ?? 4),
                ];
            }

            foreach ($assessment->institutions as $inst) {
                $this->institutions[] = [
                    'institution_type' => $inst->institution_type->value,
                    'name' => $inst->name ?? '',
                    'quantity' => $inst->quantity,
                    'load_kw' => (float) $inst->load_kw,
                    'daily_energy_kwh' => (float) $inst->daily_energy_kwh,
                ];
            }

            return;
        }

        $this->authorize('create', Assessment::class);
        $this->loadLibraryDefaults($tenant?->id);

        $preCommunityId = request()->query('community_id');
        if (is_numeric($preCommunityId)) {
            $comm = Community::query()->find((int) $preCommunityId);
            if ($comm !== null) {
                $this->state_id = $comm->state_id;
                $this->lga_id = $comm->lga_id;
                $this->ward_id = $comm->ward_id;
                $this->community_id = $comm->id;
                $this->households = max(1, $comm->estimated_households ?? 100);
                $this->settlement_density = $comm->settlement_type->value;
            }
        }
    }

    public function loadLibraryDefaults(?int $tenantId = null): void
    {
        $tenantId ??= app(TenantContext::class)->id();

        $library = Appliance::withoutGlobalScope(TenantScope::class)
            ->where('is_active', true)
            ->when(
                $tenantId !== null,
                fn ($q) => $q->where('tenant_id', $tenantId),
                fn ($q) => $q->whereNull('tenant_id'),
            )
            ->orderBy('sort_order')
            ->get();

        if ($library->isEmpty()) {
            $library = Appliance::withoutGlobalScope(TenantScope::class)
                ->whereNull('tenant_id')
                ->where('is_active', true)
                ->orderBy('sort_order')
                ->get();
        }

        $this->appliances = [];
        foreach ($library as $app) {
            $this->appliances[] = [
                'selected' => $app->is_essential,
                'appliance_id' => $app->id,
                'name' => $app->name,
                'wattage' => $app->wattage ?: $app->rated_watts,
                'quantity_per_household' => 1,
                'hours_per_day' => (float) ((float) $app->typical_hours_per_day > 0 ? $app->typical_hours_per_day : $app->daily_hours),
            ];
        }
    }

    public function linkReportByTrackingCode(FindReportByTrackingCode $finder): void
    {
        if (trim($this->trackingSearch) === '') {
            return;
        }

        $report = $finder->execute($this->trackingSearch);
        if ($report === null) {
            $this->addError('trackingSearch', 'No report found with that tracking code.');

            return;
        }

        $this->public_report_id = $report->id;
        $this->state_id = $report->state_id;
        $this->lga_id = $report->lga_id;
        $this->ward_id = $report->ward_id;
        $this->community_id = $report->community_id;
        $this->has_electricity = $report->has_electricity;
        $this->hours_per_day = $report->hours_per_day ?? 0;
        $this->outage_frequency = $report->outage_frequency->value;

        if ($report->households_affected !== null && $report->households_affected > 0) {
            $this->households = $report->households_affected;
        }

        if ($report->field_visit_id !== null) {
            $visit = FieldVisit::query()->find($report->field_visit_id);
            if ($visit !== null) {
                $this->field_visit_id = $visit->id;
                $this->settlement_density = $visit->settlement_density->value;
                if ($visit->households_counted !== null && $visit->households_counted > 0) {
                    $this->households = $visit->households_counted;
                }
            }
        }
    }

    public function addCustomAppliance(): void
    {
        $this->validate([
            'customName' => ['required', 'string', 'max:120'],
            'customWattage' => ['required', 'integer', 'min:1', 'max:50000'],
            'customQty' => ['required', 'integer', 'min:1', 'max:100'],
            'customHours' => ['required', 'numeric', 'min:0', 'max:24'],
        ]);

        $this->appliances[] = [
            'selected' => true,
            'appliance_id' => null,
            'name' => trim($this->customName),
            'wattage' => $this->customWattage,
            'quantity_per_household' => $this->customQty,
            'hours_per_day' => $this->customHours,
        ];

        $this->reset(['customName', 'customWattage', 'customQty', 'customHours']);
    }

    public function addInstitution(): void
    {
        $this->institutions[] = [
            'institution_type' => InstitutionType::School->value,
            'name' => '',
            'quantity' => 1,
            'load_kw' => 1.5,
            'daily_energy_kwh' => 6.0,
        ];
    }

    public function removeInstitution(int $index): void
    {
        unset($this->institutions[$index]);
        $this->institutions = array_values($this->institutions);
    }

    public function nextStep(): void
    {
        if ($this->step === 1) {
            $this->validate([
                'state_id' => ['required', 'integer', 'exists:states,id'],
                'lga_id' => ['required', 'integer', 'exists:lgas,id'],
                'community_id' => ['required', 'integer', 'exists:communities,id'],
                'households' => ['required', 'integer', 'min:1', 'max:500000'],
            ]);
        }

        if ($this->step === 2 && $this->selectedAppliances() === []) {
            $this->addError('appliances', 'Please select at least one appliance.');

            return;
        }

        if ($this->step < 4) {
            $this->step++;
        }
    }

    public function previousStep(): void
    {
        if ($this->step > 1) {
            $this->step--;
        }
    }

    public function saveDraft(AssessmentService $assessmentService, TenantContext $tenantContext): mixed
    {
        return $this->persist($assessmentService, $tenantContext, asDraft: true);
    }

    public function calculateAndSave(AssessmentService $assessmentService, TenantContext $tenantContext): mixed
    {
        return $this->persist($assessmentService, $tenantContext, asDraft: false);
    }

    private function persist(AssessmentService $assessmentService, TenantContext $tenantContext, bool $asDraft): mixed
    {
        $selected = $this->selectedAppliances();
        if ($selected === []) {
            $this->addError('appliances', 'Please select at least one appliance.');

            return null;
        }

        /** @var User $assessor */
        $assessor = Auth::user();

        $created = $assessmentService->createAssessment($assessor, [
            'community_id' => $this->community_id,
            'field_visit_id' => $this->field_visit_id,
            'public_report_id' => $this->public_report_id,
            'households' => $this->households,
            'settlement_density' => $this->settlement_density,
            'has_electricity' => $this->has_electricity,
            'hours_per_day' => $this->hours_per_day,
            'outage_frequency' => $this->outage_frequency,
            'appliances' => $selected,
            'institutions' => $this->institutions,
            'notes' => $this->notes,
        ], asDraft: $asDraft);

        session()->flash('status', $asDraft ? 'Assessment saved as draft.' : 'Energy needs assessment calculated and saved.');

        $tenant = $tenantContext->get();
        if ($tenant !== null) {
            return redirect()->route('tenant.path.assessments.show', [
                'tenantSlug' => $tenant->slug,
                'assessment' => $created->id,
            ]);
        }

        return redirect()->route('platform.dashboard');
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function selectedAppliances(): array
    {
        return array_values(array_filter(
            $this->appliances,
            static fn (array $item): bool => $item['selected'] && $item['wattage'] > 0 && $item['quantity_per_household'] > 0,
        ));
    }

    public function render(
        AssessmentService $assessmentService,
        GeographyLookupService $lookupService,
        TenantContext $tenantContext,
    ): View {
        $tenant = $tenantContext->get();
        $states = $lookupService->getStates($tenant);
        $lgas = $this->state_id !== null ? Lga::query()->where('state_id', $this->state_id)->orderBy('name')->get(['id', 'name']) : collect();
        $wards = $this->lga_id !== null ? Ward::query()->where('lga_id', $this->lga_id)->orderBy('name')->get(['id', 'name']) : collect();
        $communities = $this->ward_id !== null
            ? Community::query()->where('ward_id', $this->ward_id)->orderBy('name')->get(['id', 'name'])
            : ($this->lga_id !== null ? Community::query()->where('lga_id', $this->lga_id)->orderBy('name')->get(['id', 'name']) : collect());

        $parameters = $assessmentService->resolveParameters($tenant?->id, $this->state_id);
        $solarProfile = $assessmentService->resolveSolarProfile($tenant?->id, $this->state_id);

        $preview = $assessmentService->calculateCommunityDemand(
            max(1, $this->households),
            $this->selectedAppliances(),
            $this->settlement_density,
            $parameters,
            $solarProfile,
            $this->institutions,
        );

        return view('livewire.assessment.assessment-form', [
            'tenant' => $tenant,
            'states' => $states,
            'lgas' => $lgas,
            'wards' => $wards,
            'communities' => $communities,
            'institutionTypes' => InstitutionType::cases(),
            'parameters' => $parameters,
            'solarProfile' => $solarProfile,
            'preview' => $preview,
        ]);
    }
}
