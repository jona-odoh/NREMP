<?php

namespace App\Livewire\Public;

use App\Actions\CreatePublicReport;
use App\Enums\ElectricitySource;
use App\Enums\OutageFrequency;
use App\Enums\PriorityNeed;
use App\Enums\ReporterType;
use App\Enums\ReportSource;
use App\Models\State;
use App\Services\GeographyLookupService;
use App\Services\TenantContext;
use Illuminate\Contracts\View\View;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithFileUploads;

#[Layout('layouts.public')]
#[Title('Report Power Need — REMP v2.0')]
class ReportForm extends Component
{
    use WithFileUploads;

    public int $step = 1;

    // Step 1: Where
    public ?int $state_id = null;

    public ?int $lga_id = null;

    public ?int $ward_id = null;

    public ?int $community_id = null;

    public bool $communityNotListed = false;

    public string $community_name = '';

    public ?float $latitude = null;

    public ?float $longitude = null;

    public ?int $location_accuracy_m = null;

    public string $gpsSuggestionMessage = '';

    // Step 2: Power Situation
    public bool $has_electricity = false;

    public string $electricity_source = 'none';

    public int $hours_per_day = 0;

    public string $outage_frequency = 'daily';

    public string $main_challenge = '';

    public string $priority_need = 'lighting';

    // Step 3: Community & Reporter
    public ?int $households_affected = null;

    public bool $has_school = false;

    public bool $has_health_centre = false;

    public bool $has_water_pump = false;

    public bool $has_market = false;

    public string $reporter_name = '';

    public string $reporter_phone = '';

    public string $reporter_email = '';

    public string $reporter_type = 'resident';

    /** @var mixed */
    public $photo = null;

    public bool $consent = false;

    public bool $isPathTenant = false;

    public ?string $tenantSlug = null;

    public function mount(TenantContext $tenantContext): void
    {
        $tenant = $tenantContext->get();

        if ($tenant !== null) {
            $this->tenantSlug = $tenant->slug;
            $this->isPathTenant = request()->route('tenantSlug') !== null;

            if ($tenant->state_id !== null) {
                $this->state_id = $tenant->state_id;
            }
        }
    }

    public function updatedStateId(): void
    {
        $this->lga_id = null;
        $this->ward_id = null;
        $this->community_id = null;
    }

    public function updatedLgaId(): void
    {
        $this->ward_id = null;
        $this->community_id = null;
    }

    public function updatedWardId(): void
    {
        $this->community_id = null;
    }

    public function updatedCommunityNotListed(bool $value): void
    {
        if ($value) {
            $this->community_id = null;
        } else {
            $this->community_name = '';
        }
    }

    public function updatedHasElectricity(bool $value): void
    {
        if (! $value) {
            $this->electricity_source = ElectricitySource::None->value;
            $this->hours_per_day = 0;
        } elseif ($this->electricity_source === ElectricitySource::None->value) {
            $this->electricity_source = ElectricitySource::GridUnreliable->value;
        }
    }

    public function applyGpsLocation(float $latitude, float $longitude, ?int $accuracy = null, ?string $suggestedStateCode = null): void
    {
        $this->latitude = round($latitude, 7);
        $this->longitude = round($longitude, 7);
        $this->location_accuracy_m = $accuracy;

        if ($suggestedStateCode !== null && $suggestedStateCode !== '' && $this->state_id === null) {
            $state = State::query()->where('code', strtoupper($suggestedStateCode))->first();
            if ($state !== null) {
                $this->state_id = $state->id;
                $this->lga_id = null;
                $this->ward_id = null;
                $this->community_id = null;
                $this->gpsSuggestionMessage = "Suggested State: {$state->name}. Please verify and select your LGA and Ward.";
            }
        }
    }

    public function nextStep(): void
    {
        if ($this->step === 1) {
            $this->validate($this->stepOneRules());
            $this->step = 2;
        } elseif ($this->step === 2) {
            $this->validate($this->stepTwoRules());
            $this->step = 3;
        }
    }

    public function previousStep(): void
    {
        if ($this->step > 1) {
            $this->step--;
        }
    }

    public function submit(CreatePublicReport $createPublicReport, TenantContext $tenantContext): mixed
    {
        $this->validate(array_merge(
            $this->stepOneRules(),
            $this->stepTwoRules(),
            $this->stepThreeRules(),
        ));

        $photoPath = null;
        if ($this->photo !== null && is_object($this->photo) && method_exists($this->photo, 'store')) {
            $folderSlug = $tenantContext->get()->slug ?? 'national';
            $stored = $this->photo->store("{$folderSlug}/reports", 'public');
            $photoPath = is_string($stored) ? $stored : null;
        }

        $result = $createPublicReport->execute([
            'state_id' => $this->state_id,
            'lga_id' => $this->lga_id,
            'ward_id' => $this->ward_id,
            'community_id' => $this->communityNotListed ? null : $this->community_id,
            'community_name' => $this->communityNotListed ? $this->community_name : null,
            'latitude' => $this->latitude,
            'longitude' => $this->longitude,
            'location_accuracy_m' => $this->location_accuracy_m,
            'has_electricity' => $this->has_electricity,
            'electricity_source' => $this->electricity_source,
            'hours_per_day' => $this->has_electricity ? $this->hours_per_day : 0,
            'outage_frequency' => $this->outage_frequency,
            'main_challenge' => $this->main_challenge,
            'priority_need' => $this->priority_need,
            'households_affected' => $this->households_affected,
            'has_school' => $this->has_school,
            'has_health_centre' => $this->has_health_centre,
            'has_water_pump' => $this->has_water_pump,
            'has_market' => $this->has_market,
            'reporter_name' => $this->reporter_name,
            'reporter_phone' => $this->reporter_phone ?: null,
            'reporter_email' => $this->reporter_email ?: null,
            'reporter_type' => $this->reporter_type,
            'photo_path' => $photoPath,
            'source' => ReportSource::Web->value,
            'submitted_ip' => request()->ip(),
            'user_agent' => request()->userAgent(),
        ]);

        if ($result['is_duplicate'] && $result['message'] !== null) {
            session()->flash('duplicate_notice', $result['message']);
        }

        $displayCode = $result['is_duplicate'] && $result['original_report'] !== null
            ? $result['original_report']->tracking_code
            : $result['report']->tracking_code;

        if ($this->isPathTenant && $this->tenantSlug !== null) {
            return redirect()->route('tenant.path.report.success', [
                'tenantSlug' => $this->tenantSlug,
                'tracking_code' => $displayCode,
            ]);
        }

        return redirect()->route('public.report.success', ['tracking_code' => $displayCode]);
    }

    /**
     * @return array<string, mixed>
     */
    private function stepOneRules(): array
    {
        return [
            'state_id' => ['required', 'integer', 'exists:states,id'],
            'lga_id' => ['required', 'integer', 'exists:lgas,id'],
            'ward_id' => ['nullable', 'integer', 'exists:wards,id'],
            'community_id' => [$this->communityNotListed ? 'nullable' : 'required', 'nullable', 'integer', 'exists:communities,id'],
            'community_name' => [$this->communityNotListed ? 'required' : 'nullable', 'string', 'max:180'],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function stepTwoRules(): array
    {
        return [
            'has_electricity' => ['boolean'],
            'electricity_source' => ['required', Rule::in(array_map(static fn (ElectricitySource $e): string => $e->value, ElectricitySource::cases()))],
            'hours_per_day' => ['nullable', 'integer', 'min:0', 'max:24'],
            'outage_frequency' => ['required', Rule::in(array_map(static fn (OutageFrequency $o): string => $o->value, OutageFrequency::cases()))],
            'main_challenge' => ['required', 'string', 'min:10', 'max:2000'],
            'priority_need' => ['required', Rule::in(array_map(static fn (PriorityNeed $p): string => $p->value, PriorityNeed::cases()))],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function stepThreeRules(): array
    {
        return [
            'households_affected' => ['nullable', 'integer', 'min:1', 'max:500000'],
            'has_school' => ['boolean'],
            'has_health_centre' => ['boolean'],
            'has_water_pump' => ['boolean'],
            'has_market' => ['boolean'],
            'reporter_name' => ['required', 'string', 'min:2', 'max:150'],
            'reporter_phone' => ['nullable', 'string', 'max:40'],
            'reporter_email' => ['nullable', 'email', 'max:150'],
            'reporter_type' => ['required', Rule::in(array_map(static fn (ReporterType $r): string => $r->value, ReporterType::cases()))],
            'photo' => ['nullable', 'image', 'mimes:jpg,jpeg,png', 'max:2048'],
            'consent' => ['accepted'],
        ];
    }

    public function render(GeographyLookupService $lookupService, TenantContext $tenantContext): View
    {
        $tenant = $tenantContext->get();

        $states = $lookupService->getStates($tenant);
        $lgas = $this->state_id !== null ? $lookupService->getLgasByState($this->state_id, $tenant) : collect();
        $wards = $this->lga_id !== null ? $lookupService->getWardsByLga($this->lga_id, $tenant) : collect();
        $communities = $this->ward_id !== null ? $lookupService->getCommunitiesByWard($this->ward_id, $tenant) : collect();

        return view('livewire.public.report-form', [
            'states' => $states,
            'lgas' => $lgas,
            'wards' => $wards,
            'communities' => $communities,
            'electricitySources' => ElectricitySource::cases(),
            'outageFrequencies' => OutageFrequency::cases(),
            'priorityNeeds' => PriorityNeed::cases(),
            'reporterTypes' => ReporterType::cases(),
            'activeTenant' => $tenant,
        ]);
    }
}
