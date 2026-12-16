<?php

namespace App\Services;

use App\Enums\UserRole;
use App\Enums\VerificationAction;
use App\Enums\VisitStatus;
use App\Jobs\DispatchVerificationNotification;
use App\Models\FieldVisit;
use App\Models\User;
use App\Models\VerificationLog;
use App\Scopes\TenantScope;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

/**
 * Field collection verification service.
 * Public reporting portal has been removed; verification operates exclusively on FieldVisits.
 */
class VerificationService
{
    /**
     * Returns a FieldVisit query strictly scoped to the user's role and assigned LGAs.
     *
     * @return Builder<FieldVisit>
     */
    public function scopedQueueQuery(User $user): Builder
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

        $lgaIds = $user->effectiveLgaIds();
        if ($lgaIds === []) {
            return $query->whereRaw('1 = 0');
        }

        return $query->whereIn('lga_id', $lgaIds);
    }

    public function isUnassignedLgaOfficer(User $user): bool
    {
        if (
            $user->isSuperAdmin()
            || $user->hasRoleInTenant(UserRole::StateAdmin)
            || $user->hasRoleInTenant(UserRole::EnergyAnalyst)
            || $user->hasRoleInTenant(UserRole::StakeholderViewer)
        ) {
            return false;
        }

        return $user->effectiveLgaIds() === [];
    }

    /**
     * @return array{pending: int, verified_today: int, rejected: int, avg_verification_hours: float}
     */
    public function queueStats(User $user): array
    {
        $base = $this->scopedQueueQuery($user);

        $pending = (clone $base)->where('visit_status', VisitStatus::Submitted)->count();
        $verifiedToday = (clone $base)
            ->where('visit_status', VisitStatus::Verified)
            ->whereDate('verified_at', today())
            ->count();
        $rejected = (clone $base)->where('visit_status', VisitStatus::Rejected)->count();

        $verifiedVisits = (clone $base)
            ->where('visit_status', VisitStatus::Verified)
            ->whereNotNull('verified_at')
            ->whereNotNull('submitted_at')
            ->latest('verified_at')
            ->limit(100)
            ->get(['submitted_at', 'verified_at']);

        $avgHours = 0.0;
        if ($verifiedVisits->isNotEmpty()) {
            $totalMinutes = $verifiedVisits->sum(function (FieldVisit $v): float {
                if ($v->submitted_at === null || $v->verified_at === null) {
                    return 0.0;
                }

                return (float) max(0, $v->submitted_at->diffInMinutes($v->verified_at));
            });
            $avgHours = round(($totalMinutes / $verifiedVisits->count()) / 60, 1);
        }

        return [
            'pending' => $pending,
            'verified_today' => $verifiedToday,
            'rejected' => $rejected,
            'avg_verification_hours' => $avgHours,
        ];
    }

    /**
     * @throws AuthorizationException
     * @throws ValidationException
     */
    public function verifyVisit(User $actor, FieldVisit $visit, string $note): FieldVisit
    {
        if (! Gate::forUser($actor)->allows('verify', $visit)) {
            throw new AuthorizationException('You are not authorized to verify this field visit.');
        }

        if (trim($note) === '') {
            throw ValidationException::withMessages([
                'verification_note' => 'A verification note is required.',
            ]);
        }

        if ($visit->visit_status !== VisitStatus::Submitted) {
            throw ValidationException::withMessages([
                'visit_status' => "Cannot verify a visit with status '{$visit->visit_status->value}'. Only submitted visits can be verified.",
            ]);
        }

        $fromStatus = $visit->visit_status->value;

        DB::transaction(function () use ($actor, $visit, $fromStatus, $note): void {
            $visit->update([
                'visit_status' => VisitStatus::Verified,
                'verified_by' => $actor->id,
                'verified_at' => now(),
                'verification_note' => trim($note),
            ]);

            VerificationLog::withoutGlobalScope(TenantScope::class)->create([
                'tenant_id' => $visit->tenant_id,
                'field_visit_id' => $visit->id,
                'public_report_id' => null,
                'actor_id' => $actor->id,
                'action' => VerificationAction::Verified,
                'from_status' => $fromStatus,
                'to_status' => VisitStatus::Verified->value,
                'note' => trim($note),
            ]);
        });

        activity('verification')
            ->causedBy($actor)
            ->performedOn($visit)
            ->withProperties([
                'tenant_id' => $visit->tenant_id,
                'state_id' => $visit->state_id,
                'from_status' => $fromStatus,
                'to_status' => VisitStatus::Verified->value,
            ])
            ->log('Field visit verified');

        DispatchVerificationNotification::dispatch(
            FieldVisit::class,
            $visit->id,
            VerificationAction::Verified->value,
            $visit->tenant_id,
            $visit->state_id,
            trim($note),
        );

        app(GisService::class)->clearCacheForTenant($visit->tenant_id);
        app(DashboardService::class)->clearDashboardCache($visit->tenant_id, $visit->state_id);

        return $visit->fresh();
    }

    /**
     * @throws AuthorizationException
     * @throws ValidationException
     */
    public function rejectVisit(User $actor, FieldVisit $visit, string $reason): FieldVisit
    {
        if (! Gate::forUser($actor)->allows('reject', $visit)) {
            throw new AuthorizationException('You are not authorized to reject this field visit.');
        }

        if (trim($reason) === '') {
            throw ValidationException::withMessages([
                'rejection_reason' => 'A rejection reason is required.',
            ]);
        }

        if ($visit->visit_status !== VisitStatus::Submitted) {
            throw ValidationException::withMessages([
                'visit_status' => "Cannot reject a visit with status '{$visit->visit_status->value}'. Only submitted visits can be rejected.",
            ]);
        }

        $fromStatus = $visit->visit_status->value;

        DB::transaction(function () use ($actor, $visit, $fromStatus, $reason): void {
            $visit->update([
                'visit_status' => VisitStatus::Rejected,
                'verified_by' => $actor->id,
                'verified_at' => now(),
                'rejection_reason' => trim($reason),
            ]);

            VerificationLog::withoutGlobalScope(TenantScope::class)->create([
                'tenant_id' => $visit->tenant_id,
                'field_visit_id' => $visit->id,
                'public_report_id' => null,
                'actor_id' => $actor->id,
                'action' => VerificationAction::Rejected,
                'from_status' => $fromStatus,
                'to_status' => VisitStatus::Rejected->value,
                'note' => trim($reason),
            ]);
        });

        activity('verification')
            ->causedBy($actor)
            ->performedOn($visit)
            ->withProperties([
                'tenant_id' => $visit->tenant_id,
                'state_id' => $visit->state_id,
                'from_status' => $fromStatus,
                'to_status' => VisitStatus::Rejected->value,
            ])
            ->log('Field visit rejected');

        DispatchVerificationNotification::dispatch(
            FieldVisit::class,
            $visit->id,
            VerificationAction::Rejected->value,
            $visit->tenant_id,
            $visit->state_id,
            trim($reason),
        );

        app(DashboardService::class)->clearDashboardCache($visit->tenant_id, $visit->state_id);

        return $visit->fresh();
    }
}
