<?php

namespace App\Services;

use App\Enums\ReportStatus;
use App\Enums\UserRole;
use App\Enums\VerificationAction;
use App\Enums\VisitStatus;
use App\Jobs\DispatchVerificationNotification;
use App\Models\FieldVisit;
use App\Models\PublicReport;
use App\Models\User;
use App\Models\VerificationLog;
use App\Scopes\TenantScope;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

class VerificationService
{
    /**
     * Returns a PublicReport query strictly scoped to the user's role and assigned LGAs.
     *
     * @return Builder<PublicReport>
     */
    public function scopedReportsQuery(User $user): Builder
    {
        $query = PublicReport::query();

        if ($user->isSuperAdmin() || $user->hasRoleInTenant(UserRole::StateAdmin) || $user->hasRoleInTenant(UserRole::EnergyAnalyst) || $user->hasRoleInTenant(UserRole::StakeholderViewer)) {
            return $query;
        }

        if ($user->hasRoleInTenant(UserRole::LgaOfficer)) {
            $lgaIds = $user->effectiveLgaIds();
            if ($lgaIds === []) {
                // LGA Officer with no assigned LGAs sees empty queue, NOT all.
                return $query->whereRaw('1 = 0');
            }

            return $query->whereIn('lga_id', $lgaIds);
        }

        return $query->whereRaw('1 = 0');
    }

    /**
     * @return array{pending: int, verified_today: int, rejected: int, avg_verification_hours: float}
     */
    public function queueStats(User $user): array
    {
        $base = $this->scopedReportsQuery($user);

        $pending = (clone $base)->where('status', ReportStatus::Pending)->count();
        $verifiedToday = (clone $base)
            ->where('status', ReportStatus::Verified)
            ->whereDate('verified_at', today())
            ->count();
        $rejected = (clone $base)->where('status', ReportStatus::Rejected)->count();

        $verifiedReports = (clone $base)
            ->whereNotNull('verified_at')
            ->get(['created_at', 'verified_at']);

        $avgHours = 0.0;
        if ($verifiedReports->isNotEmpty()) {
            $totalMinutes = $verifiedReports->sum(function (PublicReport $r): float {
                if ($r->created_at === null || $r->verified_at === null) {
                    return 0.0;
                }

                return max(0.0, $r->created_at->diffInMinutes($r->verified_at));
            });
            $avgHours = round(($totalMinutes / $verifiedReports->count()) / 60, 1);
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
    public function assignReport(User $actor, PublicReport $report, int $assigneeId, ?string $note = null): PublicReport
    {
        if (! Gate::forUser($actor)->allows('assign', $report)) {
            throw new AuthorizationException('You are not authorized to assign this report.');
        }

        $assignee = User::withoutGlobalScope(TenantScope::class)->findOrFail($assigneeId);
        if ($report->tenant_id !== null && $assignee->tenant_id !== $report->tenant_id) {
            throw ValidationException::withMessages([
                'assigned_to' => 'Assigned officer must belong to the same state tenant.',
            ]);
        }

        $action = $report->assigned_to !== null ? VerificationAction::Reassigned : VerificationAction::Assigned;
        $statusValue = $report->status->value;

        DB::transaction(function () use ($actor, $report, $assignee, $action, $statusValue, $note): void {
            $report->update(['assigned_to' => $assignee->id]);

            VerificationLog::withoutGlobalScope(TenantScope::class)->create([
                'tenant_id' => $report->tenant_id,
                'public_report_id' => $report->id,
                'actor_id' => $actor->id,
                'action' => $action,
                'from_status' => $statusValue,
                'to_status' => $statusValue,
                'note' => $note ?? "Assigned to {$assignee->name}",
            ]);
        });

        activity('verification')
            ->causedBy($actor)
            ->performedOn($report)
            ->withProperties([
                'tenant_id' => $report->tenant_id,
                'state_id' => $report->state_id,
                'assigned_to' => $assignee->id,
                'action' => $action->value,
            ])
            ->log('Public report assigned');

        app(DashboardService::class)->clearDashboardCache($report->tenant_id, $report->state_id);

        DispatchVerificationNotification::dispatch(
            PublicReport::class,
            $report->id,
            $action->value,
            $report->tenant_id,
            $report->state_id,
            $note,
        );

        return $report->fresh();
    }

    /**
     * @throws AuthorizationException
     * @throws ValidationException
     */
    public function verifyReport(User $actor, PublicReport $report, string $note): PublicReport
    {
        if (! Gate::forUser($actor)->allows('verify', $report)) {
            throw new AuthorizationException('You are not authorized to verify this report.');
        }

        if (trim($note) === '') {
            throw ValidationException::withMessages([
                'verification_note' => 'A verification note is required.',
            ]);
        }

        if ($report->status !== ReportStatus::Pending) {
            throw ValidationException::withMessages([
                'status' => "Cannot verify a report with status '{$report->status->value}'. Only pending reports can be verified.",
            ]);
        }

        $fromStatus = $report->status->value;

        DB::transaction(function () use ($actor, $report, $fromStatus, $note): void {
            $report->update([
                'status' => ReportStatus::Verified,
                'verified_by' => $actor->id,
                'verified_at' => now(),
                'verification_note' => trim($note),
            ]);

            VerificationLog::withoutGlobalScope(TenantScope::class)->create([
                'tenant_id' => $report->tenant_id,
                'public_report_id' => $report->id,
                'actor_id' => $actor->id,
                'action' => VerificationAction::Verified,
                'from_status' => $fromStatus,
                'to_status' => ReportStatus::Verified->value,
                'note' => trim($note),
            ]);
        });

        activity('verification')
            ->causedBy($actor)
            ->performedOn($report)
            ->withProperties([
                'tenant_id' => $report->tenant_id,
                'state_id' => $report->state_id,
                'from_status' => $fromStatus,
                'to_status' => ReportStatus::Verified->value,
            ])
            ->log('Public report verified');

        app(DashboardService::class)->clearDashboardCache($report->tenant_id, $report->state_id);

        DispatchVerificationNotification::dispatch(
            PublicReport::class,
            $report->id,
            VerificationAction::Verified->value,
            $report->tenant_id,
            $report->state_id,
            trim($note),
        );

        app(GisService::class)->clearCacheForTenant($report->tenant_id);

        return $report->fresh();
    }

    /**
     * @throws AuthorizationException
     * @throws ValidationException
     */
    public function rejectReport(User $actor, PublicReport $report, string $reason): PublicReport
    {
        if (! Gate::forUser($actor)->allows('reject', $report)) {
            throw new AuthorizationException('You are not authorized to reject this report.');
        }

        if (trim($reason) === '') {
            throw ValidationException::withMessages([
                'rejection_reason' => 'A rejection reason is required.',
            ]);
        }

        if ($report->status !== ReportStatus::Pending) {
            throw ValidationException::withMessages([
                'status' => "Cannot reject a report with status '{$report->status->value}'. Only pending reports can be rejected.",
            ]);
        }

        $fromStatus = $report->status->value;

        DB::transaction(function () use ($actor, $report, $fromStatus, $reason): void {
            $report->update([
                'status' => ReportStatus::Rejected,
                'verified_by' => $actor->id,
                'verified_at' => now(),
                'verification_note' => trim($reason),
            ]);

            VerificationLog::withoutGlobalScope(TenantScope::class)->create([
                'tenant_id' => $report->tenant_id,
                'public_report_id' => $report->id,
                'actor_id' => $actor->id,
                'action' => VerificationAction::Rejected,
                'from_status' => $fromStatus,
                'to_status' => ReportStatus::Rejected->value,
                'note' => trim($reason),
            ]);
        });

        activity('verification')
            ->causedBy($actor)
            ->performedOn($report)
            ->withProperties([
                'tenant_id' => $report->tenant_id,
                'state_id' => $report->state_id,
                'from_status' => $fromStatus,
                'to_status' => ReportStatus::Rejected->value,
            ])
            ->log('Public report rejected');

        app(DashboardService::class)->clearDashboardCache($report->tenant_id, $report->state_id);

        DispatchVerificationNotification::dispatch(
            PublicReport::class,
            $report->id,
            VerificationAction::Rejected->value,
            $report->tenant_id,
            $report->state_id,
            trim($reason),
        );

        return $report->fresh();
    }

    /**
     * Reopens a rejected public report back to pending (State Admin / Super Admin only, requires note).
     *
     * @throws AuthorizationException
     * @throws ValidationException
     */
    public function reopenReport(User $actor, PublicReport $report, string $note): PublicReport
    {
        if (! Gate::forUser($actor)->allows('reopen', $report)) {
            throw new AuthorizationException('Only a State Admin can reopen a rejected report.');
        }

        if (trim($note) === '') {
            throw ValidationException::withMessages([
                'note' => 'A note is required when reopening a rejected report.',
            ]);
        }

        if ($report->status !== ReportStatus::Rejected) {
            throw ValidationException::withMessages([
                'status' => 'Only rejected reports can be reopened to pending.',
            ]);
        }

        $fromStatus = $report->status->value;

        DB::transaction(function () use ($actor, $report, $fromStatus, $note): void {
            $report->update([
                'status' => ReportStatus::Pending,
                'verified_by' => null,
                'verified_at' => null,
                'verification_note' => trim($note),
            ]);

            VerificationLog::withoutGlobalScope(TenantScope::class)->create([
                'tenant_id' => $report->tenant_id,
                'public_report_id' => $report->id,
                'actor_id' => $actor->id,
                'action' => VerificationAction::RequestedChanges,
                'from_status' => $fromStatus,
                'to_status' => ReportStatus::Pending->value,
                'note' => trim($note),
            ]);
        });

        activity('verification')
            ->causedBy($actor)
            ->performedOn($report)
            ->withProperties([
                'tenant_id' => $report->tenant_id,
                'state_id' => $report->state_id,
                'from_status' => $fromStatus,
                'to_status' => ReportStatus::Pending->value,
            ])
            ->log('Rejected public report reopened');

        return $report->fresh();
    }

    /**
     * @throws AuthorizationException
     * @throws ValidationException
     */
    public function requestChanges(User $actor, PublicReport $report, string $note): PublicReport
    {
        if (! Gate::forUser($actor)->allows('requestChanges', $report)) {
            throw new AuthorizationException('You are not authorized to request changes on this report.');
        }

        if (trim($note) === '') {
            throw ValidationException::withMessages([
                'note' => 'Please provide a note detailing the requested clarification.',
            ]);
        }

        if ($report->status !== ReportStatus::Pending) {
            throw ValidationException::withMessages([
                'status' => 'Changes can only be requested on pending reports.',
            ]);
        }

        DB::transaction(function () use ($actor, $report, $note): void {
            $report->update(['verification_note' => trim($note)]);

            VerificationLog::withoutGlobalScope(TenantScope::class)->create([
                'tenant_id' => $report->tenant_id,
                'public_report_id' => $report->id,
                'actor_id' => $actor->id,
                'action' => VerificationAction::RequestedChanges,
                'from_status' => $report->status->value,
                'to_status' => $report->status->value,
                'note' => trim($note),
            ]);
        });

        activity('verification')
            ->causedBy($actor)
            ->performedOn($report)
            ->withProperties([
                'tenant_id' => $report->tenant_id,
                'state_id' => $report->state_id,
                'action' => VerificationAction::RequestedChanges->value,
            ])
            ->log('Changes requested on public report');

        app(DashboardService::class)->clearDashboardCache($report->tenant_id, $report->state_id);

        DispatchVerificationNotification::dispatch(
            PublicReport::class,
            $report->id,
            VerificationAction::RequestedChanges->value,
            $report->tenant_id,
            $report->state_id,
            trim($note),
        );

        return $report->fresh();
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
                'public_report_id' => $visit->public_report_id,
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
                'public_report_id' => $visit->public_report_id,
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

        return $visit->fresh();
    }
}
