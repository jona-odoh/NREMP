<?php

namespace App\Livewire\Field;

use App\Actions\CreateFieldVisit;
use App\Actions\FindReportByTrackingCode;
use App\Actions\SyncFieldDraft;
use App\Enums\AccessRoadType;
use App\Enums\SecurityStatus;
use App\Enums\SettlementDensity;
use App\Enums\TerrainType;
use App\Enums\UserRole;
use App\Enums\VisitStatus;
use App\Models\Community;
use App\Models\FieldDraft;
use App\Models\FieldVisit;
use App\Models\Lga;
use App\Models\User;
use App\Models\Ward;
use App\Services\FieldCollectionService;
use App\Services\GeographyLookupService;
use App\Services\TenantContext;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithFileUploads;

#[Layout('layouts.app')]
#[Title('Field Visit Form — REMP')]
class FieldVisitForm extends Component
{
    use WithFileUploads;

    public ?FieldVisit $visit = null;

    public int $step = 1;

    public string $draftKey = '';

    // Optional link to public report
    public string $reportSearchCode = '';

    public ?int $public_report_id = null;

    public string $linkedReportSummary = '';

    // Step 1: Where & When
    public ?int $state_id = null;

    public ?int $lga_id = null;

    public ?int $ward_id = null;

    public ?int $community_id = null;

    public string $visit_date = '';

    public ?float $gps_latitude = null;

    public ?float $gps_longitude = null;

    public ?int $gps_accuracy_m = null;

    // Step 2: Field Findings
    public ?int $households_counted = null;

    public bool $has_school_verified = false;

    public bool $has_health_centre_verified = false;

    public bool $has_water_pump_verified = false;

    public bool $has_market_verified = false;

    public bool $has_grid_nearby = false;

    public ?float $grid_distance_km = null;

    public string $settlement_density = 'clustered';

    public string $terrain = 'flat';

    public string $security_status = 'safe';

    public string $security_note = '';

    public string $access_road = 'seasonal';

    public string $notes = '';

    public string $audit_note = '';

    /** @var list<string> */
    public array $existingPhotos = [];

    /** @var list<mixed> */
    public array $newPhotos = [];

    public function mount(?FieldVisit $visit = null, ?TenantContext $tenantContext = null): void
    {
        $this->draftKey = (string) Str::uuid();
        $this->visit_date = now()->toDateString();

        $tenant = $tenantContext?->get() ?? app(TenantContext::class)->get();
        if ($tenant?->state_id !== null) {
            $this->state_id = $tenant->state_id;
        }

        if ($visit !== null && $visit->exists) {
            $this->authorize('update', $visit);
            $this->visit = $visit;
            $this->state_id = $visit->state_id;
            $this->lga_id = $visit->lga_id;
            $this->ward_id = $visit->ward_id;
            $this->community_id = $visit->community_id;
            $this->public_report_id = $visit->public_report_id;
            $this->visit_date = $visit->visit_date->toDateString();
            $this->gps_latitude = $visit->gps_latitude !== null ? (float) $visit->gps_latitude : null;
            $this->gps_longitude = $visit->gps_longitude !== null ? (float) $visit->gps_longitude : null;
            $this->gps_accuracy_m = $visit->gps_accuracy_m;
            $this->households_counted = $visit->households_counted;
            $this->has_school_verified = (bool) $visit->has_school_verified;
            $this->has_health_centre_verified = (bool) $visit->has_health_centre_verified;
            $this->has_water_pump_verified = (bool) $visit->has_water_pump_verified;
            $this->has_market_verified = (bool) $visit->has_market_verified;
            $this->has_grid_nearby = $visit->has_grid_nearby;
            $this->grid_distance_km = $visit->grid_distance_km !== null ? (float) $visit->grid_distance_km : null;
            $this->settlement_density = $visit->settlement_density->value;
            $this->terrain = $visit->terrain->value;
            $this->security_status = $visit->security_status->value;
            $this->security_note = $visit->security_note ?? '';
            $this->access_road = $visit->access_road->value;
            $this->notes = $visit->notes ?? '';
            $this->existingPhotos = $visit->evidence_photos ?? [];

            return;
        }

        $this->authorize('create', FieldVisit::class);

        // Resume server draft if ?draft= query param provided
        $draftKeyParam = request()->query('draft');
        if (is_string($draftKeyParam) && $draftKeyParam !== '') {
            $draft = FieldDraft::query()
                ->where('user_id', Auth::id())
                ->where('draft_key', $draftKeyParam)
                ->first();

            if ($draft !== null) {
                $this->draftKey = $draft->draft_key;
                $payload = $draft->payload;
                $this->state_id = isset($payload['state_id']) ? (int) $payload['state_id'] : $this->state_id;
                $this->lga_id = isset($payload['lga_id']) ? (int) $payload['lga_id'] : null;
                $this->ward_id = isset($payload['ward_id']) ? (int) $payload['ward_id'] : null;
                $this->community_id = isset($payload['community_id']) ? (int) $payload['community_id'] : $draft->community_id;
                $this->public_report_id = $draft->public_report_id;
                $this->visit_date = (string) ($payload['visit_date'] ?? $this->visit_date);
                $this->households_counted = isset($payload['households_counted']) ? (int) $payload['households_counted'] : null;
                $this->notes = (string) ($payload['notes'] ?? '');
            }
        }
    }

    public function linkReportByCode(FindReportByTrackingCode $finder): void
    {
        if (trim($this->reportSearchCode) === '') {
            return;
        }

        $report = $finder->execute($this->reportSearchCode);
        if ($report === null) {
            $this->addError('reportSearchCode', 'No report found matching that tracking code in this tenant.');

            return;
        }

        $this->public_report_id = $report->id;
        $this->state_id = $report->state_id;
        $this->lga_id = $report->lga_id;
        $this->ward_id = $report->ward_id;
        $this->community_id = $report->community_id;
        $this->linkedReportSummary = "Linked: {$report->tracking_code} ({$report->resolvedCommunityName()})";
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

    public function captureGps(float $latitude, float $longitude, ?int $accuracy = null): void
    {
        $this->gps_latitude = round($latitude, 7);
        $this->gps_longitude = round($longitude, 7);
        $this->gps_accuracy_m = $accuracy;
    }

    public function removeExistingPhoto(int $index): void
    {
        unset($this->existingPhotos[$index]);
        $this->existingPhotos = array_values($this->existingPhotos);
    }

    public function autoSaveDraft(SyncFieldDraft $syncFieldDraft): void
    {
        if ($this->visit !== null) {
            return;
        }

        /** @var User $user */
        $user = Auth::user();
        $syncFieldDraft->execute($user, [
            'draft_key' => $this->draftKey,
            'community_id' => $this->community_id,
            'public_report_id' => $this->public_report_id,
            'payload' => $this->buildPayload(),
        ]);
    }

    public function nextStep(): void
    {
        $this->validate($this->stepOneRules());
        $this->step = 2;
    }

    public function previousStep(): void
    {
        $this->step = 1;
    }

    public function saveDraft(CreateFieldVisit $createAction, FieldCollectionService $fieldService, TenantContext $tenantContext): mixed
    {
        return $this->persistVisit($createAction, $fieldService, $tenantContext, submit: false);
    }

    public function submitVisit(CreateFieldVisit $createAction, FieldCollectionService $fieldService, TenantContext $tenantContext): mixed
    {
        return $this->persistVisit($createAction, $fieldService, $tenantContext, submit: true);
    }

    private function persistVisit(
        CreateFieldVisit $createAction,
        FieldCollectionService $fieldService,
        TenantContext $tenantContext,
        bool $submit,
    ): mixed {
        $this->validate(array_merge($this->stepOneRules(), $this->stepTwoRules()));

        $photos = $this->existingPhotos;
        $folderSlug = $tenantContext->get()->slug ?? 'national';

        foreach ($this->newPhotos as $photo) {
            if (count($photos) >= 5) {
                break;
            }
            if (is_object($photo) && method_exists($photo, 'store')) {
                $path = $photo->store("{$folderSlug}/field-visits", 'public');
                if (is_string($path)) {
                    $photos[] = $path;
                }
            }
        }

        $payload = $this->buildPayload();
        $payload['evidence_photos'] = $photos;

        /** @var User $actor */
        $actor = Auth::user();

        if ($this->visit !== null && $this->visit->exists) {
            $updated = $fieldService->updateVisit(
                $actor,
                $this->visit,
                $payload,
                $this->visit->visit_status === VisitStatus::Verified ? $this->audit_note : null,
            );

            if ($submit && in_array($updated->visit_status, [VisitStatus::Draft, VisitStatus::Rejected], true)) {
                $fieldService->submitVisit($actor, $updated);
            }

            session()->flash('status', $submit ? 'Field visit updated and submitted for verification.' : 'Field visit draft updated.');
            $visit = $updated;
        } else {
            $visit = $createAction->execute($actor, $payload, submit: $submit);
            session()->flash('status', $submit ? 'Field visit submitted for verification.' : 'Field visit saved as draft.');
        }

        $tenant = $tenantContext->get();
        if ($tenant !== null) {
            return redirect()->route('tenant.path.field.visits.show', [
                'tenantSlug' => $tenant->slug,
                'visit' => $visit->id,
            ]);
        }

        return redirect()->route('platform.dashboard');
    }

    /**
     * @return array<string, mixed>
     */
    private function buildPayload(): array
    {
        return [
            'state_id' => $this->state_id,
            'lga_id' => $this->lga_id,
            'ward_id' => $this->ward_id,
            'community_id' => $this->community_id,
            'public_report_id' => $this->public_report_id,
            'visit_date' => $this->visit_date,
            'gps_latitude' => $this->gps_latitude,
            'gps_longitude' => $this->gps_longitude,
            'gps_accuracy_m' => $this->gps_accuracy_m,
            'households_counted' => $this->households_counted,
            'has_school_verified' => $this->has_school_verified,
            'has_health_centre_verified' => $this->has_health_centre_verified,
            'has_water_pump_verified' => $this->has_water_pump_verified,
            'has_market_verified' => $this->has_market_verified,
            'has_grid_nearby' => $this->has_grid_nearby,
            'grid_distance_km' => $this->has_grid_nearby ? $this->grid_distance_km : null,
            'settlement_density' => $this->settlement_density,
            'terrain' => $this->terrain,
            'security_status' => $this->security_status,
            'security_note' => $this->security_note ?: null,
            'access_road' => $this->access_road,
            'notes' => $this->notes ?: null,
        ];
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
            'community_id' => ['required', 'integer', 'exists:communities,id'],
            'visit_date' => ['required', 'date', 'before_or_equal:today'],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function stepTwoRules(): array
    {
        return [
            'households_counted' => ['nullable', 'integer', 'min:0', 'max:500000'],
            'has_grid_nearby' => ['boolean'],
            'grid_distance_km' => ['nullable', 'numeric', 'min:0', 'max:1000'],
            'settlement_density' => ['required', Rule::in(array_map(static fn (SettlementDensity $s): string => $s->value, SettlementDensity::cases()))],
            'terrain' => ['required', Rule::in(array_map(static fn (TerrainType $t): string => $t->value, TerrainType::cases()))],
            'security_status' => ['required', Rule::in(array_map(static fn (SecurityStatus $s): string => $s->value, SecurityStatus::cases()))],
            'security_note' => [$this->security_status !== SecurityStatus::Safe->value ? 'required' : 'nullable', 'string', 'max:1000'],
            'access_road' => ['required', Rule::in(array_map(static fn (AccessRoadType $a): string => $a->value, AccessRoadType::cases()))],
            'notes' => ['nullable', 'string', 'max:3000'],
            'newPhotos' => ['array', 'max:5'],
            'newPhotos.*' => ['image', 'mimes:jpg,jpeg,png', 'max:2048'],
        ];
    }

    public function render(GeographyLookupService $lookupService, TenantContext $tenantContext): View
    {
        /** @var User $user */
        $user = Auth::user();
        $tenant = $tenantContext->get();

        $isRestrictedCollector = ! $user->isSuperAdmin()
            && ! $user->hasRoleInTenant(UserRole::StateAdmin)
            && ($user->hasRoleInTenant(UserRole::FieldCollector) || $user->hasRoleInTenant(UserRole::LgaOfficer));

        $states = $lookupService->getStates($tenant);

        $lgas = $this->state_id !== null
            ? Lga::query()
                ->where('state_id', $this->state_id)
                ->when($isRestrictedCollector, fn (Builder $q) => $q->whereIn('id', $user->effectiveLgaIds()))
                ->orderBy('name')
                ->get(['id', 'name'])
            : collect();

        $wards = $this->lga_id !== null
            ? Ward::query()
                ->where('lga_id', $this->lga_id)
                ->when(
                    $isRestrictedCollector && is_array($user->assigned_ward_ids) && $user->assigned_ward_ids !== [],
                    fn (Builder $q) => $q->whereIn('id', $user->assigned_ward_ids),
                )
                ->orderBy('name')
                ->get(['id', 'name'])
            : collect();

        $communities = $this->ward_id !== null
            ? Community::query()->where('ward_id', $this->ward_id)->orderBy('name')->get(['id', 'name'])
            : ($this->lga_id !== null ? Community::query()->where('lga_id', $this->lga_id)->orderBy('name')->get(['id', 'name']) : collect());

        return view('livewire.field.field-visit-form', [
            'tenant' => $tenant,
            'states' => $states,
            'lgas' => $lgas,
            'wards' => $wards,
            'communities' => $communities,
            'densities' => SettlementDensity::cases(),
            'terrains' => TerrainType::cases(),
            'securityStatuses' => SecurityStatus::cases(),
            'accessRoads' => AccessRoadType::cases(),
        ]);
    }
}
