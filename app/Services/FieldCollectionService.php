<?php

namespace App\Services;

use App\Enums\AccessRoadType;
use App\Enums\DraftSyncStatus;
use App\Enums\ReportStatus;
use App\Enums\SecurityStatus;
use App\Enums\SettlementDensity;
use App\Enums\TerrainType;
use App\Enums\UserRole;
use App\Enums\VerificationAction;
use App\Enums\VisitStatus;
use App\Models\Community;
use App\Models\FieldDraft;
use App\Models\FieldVisit;
use App\Models\PublicReport;
use App\Models\State;
use App\Models\User;
use App\Models\VerificationLog;
use App\Scopes\TenantScope;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

class FieldCollectionService
{
    public function __construct(
        private readonly PublicReportingService $reportingService,
        private readonly TenantContext $tenantContext,
    ) {}

    /**
     * Returns a FieldVisit query scoped to the user's role and assignments.
     *
     * @return Builder<FieldVisit>
     */
    public function scopedVisitsQuery(User $user): Builder
    {
        $query = FieldVisit::query();

        if (
            $user->isSuperAdmin()
            || $user->hasRoleInTenant(UserRole::StateAdmin)
            || $user->hasRoleInTenant(UserRole::EnergyAnalyst)
            || $user->hasRoleInTenant(UserRole::StakeholderViewer)
        ) {
            return $query;
        }

        if ($user->hasRoleInTenant(UserRole::LgaOfficer)) {
            $lgaIds = $user->effectiveLgaIds();
            if ($lgaIds === []) {
                return $query->whereRaw('1 = 0');
            }

            return $query->whereIn('lga_id', $lgaIds);
        }

        if ($user->hasRoleInTenant(UserRole::FieldCollector)) {
            return $query->where('collector_id', $user->id);
        }

        return $query->whereRaw('1 = 0');
    }

    /**
     * @param  array<string, mixed>  $data
     *
     * @throws AuthorizationException
     * @throws ValidationException
     */
    public function createVisit(User $collector, array $data, bool $submit = false): FieldVisit
    {
        $lgaId = (int) $data['lga_id'];
        $wardId = isset($data['ward_id']) && $data['ward_id'] !== '' ? (int) $data['ward_id'] : null;

        if (! Gate::forUser($collector)->allows('createInGeography', [FieldVisit::class, $lgaId, $wardId])) {
            activity('field_security')
                ->causedBy($collector)
                ->withProperties([
                    'tenant_id' => $collector->tenant_id,
                    'lga_id' => $lgaId,
                    'ward_id' => $wardId,
                ])
                ->log('Unauthorized field visit attempt outside assigned geography');

            throw new AuthorizationException('You are not assigned to collect field data in this LGA or Ward.');
        }

        $visitDate = Carbon::parse((string) $data['visit_date']);
        if ($visitDate->isFuture()) {
            throw ValidationException::withMessages([
                'visit_date' => 'Visit date cannot be in the future.',
            ]);
        }

        $securityStatus = (string) ($data['security_status'] ?? SecurityStatus::Safe->value);
        $securityNote = isset($data['security_note']) ? trim((string) $data['security_note']) : null;
        if ($securityStatus !== SecurityStatus::Safe->value && ($securityNote === null || $securityNote === '')) {
            throw ValidationException::withMessages([
                'security_note' => 'A security note is required when security status is not safe.',
            ]);
        }

        $stateId = (int) $data['state_id'];
        $state = State::query()->findOrFail($stateId);
        $tenantId = isset($data['tenant_id'])
            ? (int) $data['tenant_id']
            : ($this->tenantContext->id() ?? $collector->tenant_id ?? $state->tenant_id);

        $gps = $this->reportingService->validateGps(
            isset($data['gps_latitude']) && $data['gps_latitude'] !== '' ? (float) $data['gps_latitude'] : null,
            isset($data['gps_longitude']) && $data['gps_longitude'] !== '' ? (float) $data['gps_longitude'] : null,
            isset($data['gps_accuracy_m']) && $data['gps_accuracy_m'] !== '' ? (int) $data['gps_accuracy_m'] : null,
        );

        $hasGridNearby = (bool) ($data['has_grid_nearby'] ?? false);

        /** @var FieldVisit $visit */
        $visit = DB::transaction(function () use (
            $collector,
            $data,
            $tenantId,
            $stateId,
            $lgaId,
            $wardId,
            $visitDate,
            $gps,
            $hasGridNearby,
            $securityStatus,
            $securityNote,
            $submit,
        ): FieldVisit {
            $visit = FieldVisit::withoutGlobalScope(TenantScope::class)->create([
                'tenant_id' => $tenantId,
                'state_id' => $stateId,
                'lga_id' => $lgaId,
                'ward_id' => $wardId,
                'community_id' => (int) $data['community_id'],
                'public_report_id' => isset($data['public_report_id']) && $data['public_report_id'] !== '' ? (int) $data['public_report_id'] : null,
                'collector_id' => $collector->id,
                'visit_date' => $visitDate->toDateString(),
                'visit_status' => $submit ? VisitStatus::Submitted : VisitStatus::Draft,
                'gps_latitude' => $gps['latitude'],
                'gps_longitude' => $gps['longitude'],
                'gps_accuracy_m' => $gps['location_accuracy_m'],
                'households_counted' => isset($data['households_counted']) && $data['households_counted'] !== '' ? (int) $data['households_counted'] : null,
                'has_school_verified' => array_key_exists('has_school_verified', $data) ? (bool) $data['has_school_verified'] : null,
                'has_health_centre_verified' => array_key_exists('has_health_centre_verified', $data) ? (bool) $data['has_health_centre_verified'] : null,
                'has_water_pump_verified' => array_key_exists('has_water_pump_verified', $data) ? (bool) $data['has_water_pump_verified'] : null,
                'has_market_verified' => array_key_exists('has_market_verified', $data) ? (bool) $data['has_market_verified'] : null,
                'has_grid_nearby' => $hasGridNearby,
                'grid_distance_km' => $hasGridNearby && isset($data['grid_distance_km']) && $data['grid_distance_km'] !== '' ? (float) $data['grid_distance_km'] : null,
                'settlement_density' => $data['settlement_density'] ?? SettlementDensity::Clustered->value,
                'terrain' => $data['terrain'] ?? TerrainType::Flat->value,
                'security_status' => $securityStatus,
                'security_note' => $securityNote,
                'access_road' => $data['access_road'] ?? AccessRoadType::Seasonal->value,
                'notes' => isset($data['notes']) ? trim((string) $data['notes']) : null,
                'evidence_photos' => is_array($data['evidence_photos'] ?? null) ? array_slice($data['evidence_photos'], 0, 5) : [],
                'submitted_at' => $submit ? now() : null,
            ]);

            if ($visit->public_report_id !== null) {
                PublicReport::withoutGlobalScope(TenantScope::class)
                    ->where('id', $visit->public_report_id)
                    ->update(['field_visit_id' => $visit->id]);
            }

            return $visit;
        });

        activity('field_collection')
            ->causedBy($collector)
            ->performedOn($visit)
            ->withProperties([
                'tenant_id' => $visit->tenant_id,
                'state_id' => $visit->state_id,
                'visit_status' => $visit->visit_status->value,
            ])
            ->log($submit ? 'Field visit created and submitted' : 'Field visit draft created');

        return $visit;
    }

    /**
     * @param  array<string, mixed>  $data
     *
     * @throws AuthorizationException
     * @throws ValidationException
     */
    public function updateVisit(User $actor, FieldVisit $visit, array $data, ?string $auditNote = null): FieldVisit
    {
        if ($visit->visit_status === VisitStatus::Verified) {
            if (! $actor->isSuperAdmin() && ! $actor->hasRoleInTenant(UserRole::StateAdmin)) {
                throw new AuthorizationException('Verified field visits cannot be edited.');
            }

            if ($auditNote === null || trim($auditNote) === '') {
                throw ValidationException::withMessages([
                    'audit_note' => 'An audit note is required for a State Admin to modify a verified visit.',
                ]);
            }
        } elseif (! Gate::forUser($actor)->allows('update', $visit)) {
            throw new AuthorizationException('You are not authorized to edit this field visit.');
        }

        if (isset($data['visit_date'])) {
            $visitDate = Carbon::parse((string) $data['visit_date']);
            if ($visitDate->isFuture()) {
                throw ValidationException::withMessages([
                    'visit_date' => 'Visit date cannot be in the future.',
                ]);
            }
        }

        $securityStatus = (string) ($data['security_status'] ?? $visit->security_status->value);
        $securityNote = array_key_exists('security_note', $data)
            ? trim((string) $data['security_note'])
            : $visit->security_note;

        if ($securityStatus !== SecurityStatus::Safe->value && ($securityNote === null || $securityNote === '')) {
            throw ValidationException::withMessages([
                'security_note' => 'A security note is required when security status is not safe.',
            ]);
        }

        $updatePayload = collect($data)->only([
            'visit_date',
            'households_counted',
            'has_school_verified',
            'has_health_centre_verified',
            'has_water_pump_verified',
            'has_market_verified',
            'has_grid_nearby',
            'grid_distance_km',
            'settlement_density',
            'terrain',
            'security_status',
            'security_note',
            'access_road',
            'notes',
            'evidence_photos',
        ])->all();

        if (isset($data['gps_latitude']) || isset($data['gps_longitude'])) {
            $gps = $this->reportingService->validateGps(
                isset($data['gps_latitude']) && $data['gps_latitude'] !== '' ? (float) $data['gps_latitude'] : null,
                isset($data['gps_longitude']) && $data['gps_longitude'] !== '' ? (float) $data['gps_longitude'] : null,
                isset($data['gps_accuracy_m']) && $data['gps_accuracy_m'] !== '' ? (int) $data['gps_accuracy_m'] : null,
            );
            $updatePayload['gps_latitude'] = $gps['latitude'];
            $updatePayload['gps_longitude'] = $gps['longitude'];
            $updatePayload['gps_accuracy_m'] = $gps['location_accuracy_m'];
        }

        DB::transaction(function () use ($actor, $visit, $updatePayload, $auditNote): void {
            $visit->update($updatePayload);

            if ($visit->visit_status === VisitStatus::Verified && $auditNote !== null) {
                VerificationLog::withoutGlobalScope(TenantScope::class)->create([
                    'tenant_id' => $visit->tenant_id,
                    'field_visit_id' => $visit->id,
                    'public_report_id' => $visit->public_report_id,
                    'actor_id' => $actor->id,
                    'action' => VerificationAction::RequestedChanges,
                    'from_status' => VisitStatus::Verified->value,
                    'to_status' => VisitStatus::Verified->value,
                    'note' => 'Admin post-verification edit: '.trim($auditNote),
                ]);
            }
        });

        activity('field_collection')
            ->causedBy($actor)
            ->performedOn($visit)
            ->withProperties([
                'tenant_id' => $visit->tenant_id,
                'state_id' => $visit->state_id,
                'audit_note' => $auditNote,
            ])
            ->log('Field visit updated');

        return $visit->fresh();
    }

    /**
     * @throws AuthorizationException
     * @throws ValidationException
     */
    public function submitVisit(User $actor, FieldVisit $visit): FieldVisit
    {
        if (! Gate::forUser($actor)->allows('update', $visit)) {
            throw new AuthorizationException('You are not authorized to submit this field visit.');
        }

        if (! in_array($visit->visit_status, [VisitStatus::Draft, VisitStatus::Rejected], true)) {
            throw ValidationException::withMessages([
                'visit_status' => 'Only draft or rejected visits can be submitted for verification.',
            ]);
        }

        $visit->update([
            'visit_status' => VisitStatus::Submitted,
            'submitted_at' => now(),
        ]);

        activity('field_collection')
            ->causedBy($actor)
            ->performedOn($visit)
            ->withProperties([
                'tenant_id' => $visit->tenant_id,
                'state_id' => $visit->state_id,
                'visit_status' => VisitStatus::Submitted->value,
            ])
            ->log('Field visit submitted for verification');

        return $visit->fresh();
    }

    /**
     * Allows a collector to recall a submitted visit back to draft before verification.
     *
     * @throws AuthorizationException
     * @throws ValidationException
     */
    public function recallVisit(User $actor, FieldVisit $visit): FieldVisit
    {
        if (! $actor->isSuperAdmin() && ! $actor->hasRoleInTenant(UserRole::StateAdmin) && $visit->collector_id !== $actor->id) {
            throw new AuthorizationException('You are not authorized to recall this visit.');
        }

        if ($visit->visit_status !== VisitStatus::Submitted) {
            throw ValidationException::withMessages([
                'visit_status' => 'Only submitted (unverified) visits can be recalled to draft.',
            ]);
        }

        $visit->update([
            'visit_status' => VisitStatus::Draft,
            'submitted_at' => null,
        ]);

        return $visit->fresh();
    }

    /**
     * Syncs an offline draft into field_drafts, detecting verified-visit or verified-report conflicts.
     * Never auto-overwrites verified data.
     *
     * @param  array<string, mixed>  $draftData
     * @return array{draft: FieldDraft, status: string, conflict: array<string, mixed>|null}
     *
     * @throws AuthorizationException
     */
    public function syncDraft(User $user, array $draftData): array
    {
        $draftKey = trim((string) $draftData['draft_key']);
        /** @var array<string, mixed> $payload */
        $payload = is_array($draftData['payload'] ?? null) ? $draftData['payload'] : [];

        $communityId = isset($draftData['community_id']) && $draftData['community_id'] !== ''
            ? (int) $draftData['community_id']
            : (isset($payload['community_id']) && $payload['community_id'] !== '' ? (int) $payload['community_id'] : null);

        $publicReportId = isset($draftData['public_report_id']) && $draftData['public_report_id'] !== ''
            ? (int) $draftData['public_report_id']
            : (isset($payload['public_report_id']) && $payload['public_report_id'] !== '' ? (int) $payload['public_report_id'] : null);

        $lgaId = isset($payload['lga_id']) && $payload['lga_id'] !== '' ? (int) $payload['lga_id'] : null;
        if ($lgaId === null && $communityId !== null) {
            $community = Community::withoutGlobalScope(TenantScope::class)->find($communityId);
            $lgaId = $community?->lga_id;
        }

        if ($lgaId !== null && ! Gate::forUser($user)->allows('createInGeography', [FieldVisit::class, $lgaId, null])) {
            throw new AuthorizationException('Draft targets an LGA outside your assignment.');
        }

        $tenantId = $this->tenantContext->id() ?? $user->tenant_id;
        $stateId = $user->state_id ?? (isset($payload['state_id']) ? (int) $payload['state_id'] : null);

        $conflict = $this->detectDraftConflict($user, $tenantId, $communityId, $publicReportId, $payload);

        $syncStatus = $conflict !== null ? DraftSyncStatus::Conflict : DraftSyncStatus::Synced;

        $draft = FieldDraft::withoutGlobalScope(TenantScope::class)->updateOrCreate(
            [
                'user_id' => $user->id,
                'draft_key' => $draftKey,
            ],
            [
                'tenant_id' => $tenantId,
                'state_id' => $stateId,
                'payload' => $payload,
                'community_id' => $communityId,
                'public_report_id' => $publicReportId,
                'last_synced_at' => now(),
                'sync_status' => $syncStatus,
                'conflict_data' => $conflict,
            ],
        );

        return [
            'draft' => $draft,
            'status' => $syncStatus->value,
            'conflict' => $conflict,
        ];
    }

    /**
     * @param  array<string, mixed>  $payload
     * @return array<string, mixed>|null
     */
    private function detectDraftConflict(
        User $user,
        ?int $tenantId,
        ?int $communityId,
        ?int $publicReportId,
        array $payload,
    ): ?array {
        $draftDate = isset($payload['visit_date']) && $payload['visit_date'] !== ''
            ? Carbon::parse((string) $payload['visit_date'])->toDateString()
            : now()->toDateString();

        if ($communityId !== null) {
            $verifiedVisit = FieldVisit::withoutGlobalScope(TenantScope::class)
                ->when($tenantId !== null, fn ($q) => $q->where('tenant_id', $tenantId))
                ->where('community_id', $communityId)
                ->where('visit_status', VisitStatus::Verified)
                ->whereDate('visit_date', '>=', $draftDate)
                ->with(['community', 'verifier'])
                ->latest('visit_date')
                ->first();

            if ($verifiedVisit !== null) {
                $communityName = $verifiedVisit->community->name ?? 'Community';
                $officerName = $verifiedVisit->verifier->name ?? 'an officer';
                $verifiedDate = $verifiedVisit->visit_date->format('Y-m-d');

                return [
                    'type' => 'verified_visit_exists',
                    'verified_visit_id' => $verifiedVisit->id,
                    'community_name' => $communityName,
                    'verified_date' => $verifiedDate,
                    'officer_name' => $officerName,
                    'message' => "Conflict: {$communityName} was already verified on {$verifiedDate} by {$officerName}. Your draft was saved as Conflict.",
                ];
            }
        }

        if ($publicReportId !== null) {
            $verifiedReport = PublicReport::withoutGlobalScope(TenantScope::class)
                ->where('id', $publicReportId)
                ->where('status', ReportStatus::Verified)
                ->where(function ($q) use ($user): void {
                    $q->whereNull('verified_by')->orWhere('verified_by', '!=', $user->id);
                })
                ->with('verifier')
                ->first();

            if ($verifiedReport !== null) {
                $officerName = $verifiedReport->verifier->name ?? 'an officer';
                $verifiedDate = $verifiedReport->verified_at?->format('Y-m-d') ?? now()->format('Y-m-d');

                return [
                    'type' => 'verified_report_exists',
                    'public_report_id' => $verifiedReport->id,
                    'tracking_code' => $verifiedReport->tracking_code,
                    'verified_date' => $verifiedDate,
                    'officer_name' => $officerName,
                    'message' => "Conflict: Report {$verifiedReport->tracking_code} was already verified on {$verifiedDate} by {$officerName}. Your draft was saved as Conflict.",
                ];
            }
        }

        return null;
    }
}
