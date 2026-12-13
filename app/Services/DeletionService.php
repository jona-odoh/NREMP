<?php

namespace App\Services;

use App\Enums\UserStatus;
use App\Models\DeletionRequest;
use App\Models\PublicReport;
use App\Models\User;
use App\Scopes\TenantScope;
use Illuminate\Support\Facades\DB;

class DeletionService
{
    public function requestDeletion(User $user, ?string $reason = null): DeletionRequest
    {
        $existing = DeletionRequest::query()
            ->where('user_id', $user->id)
            ->where('status', DeletionRequest::STATUS_PENDING)
            ->first();

        if ($existing !== null) {
            return $existing;
        }

        $request = DeletionRequest::query()->create([
            'user_id' => $user->id,
            'tenant_id' => $user->tenant_id,
            'reason' => $reason !== null && trim($reason) !== '' ? trim($reason) : null,
            'status' => DeletionRequest::STATUS_PENDING,
            'requested_at' => now(),
        ]);

        activity('compliance')
            ->causedBy($user)
            ->performedOn($request)
            ->withProperties([
                'tenant_id' => $user->tenant_id,
                'user_id' => $user->id,
            ])
            ->log('User submitted data deletion request');

        return $request;
    }

    /**
     * Approves a deletion request and anonymises the user and any personal reporter fields
     * on public_reports, while retaining anonymised community planning records for audit.
     */
    public function approveAndAnonymise(DeletionRequest $deletionRequest, User $actor): DeletionRequest
    {
        return DB::transaction(function () use ($deletionRequest, $actor): DeletionRequest {
            /** @var User|null $user */
            $user = User::withoutGlobalScope(TenantScope::class)->find($deletionRequest->user_id);

            if ($user !== null) {
                $originalEmail = $user->email;
                $originalPhone = $user->phone;

                $user->forceFill([
                    'name' => 'Deleted User',
                    'email' => "deleted-{$user->id}@deleted.local",
                    'phone' => null,
                    'avatar_path' => null,
                    'status' => UserStatus::Suspended,
                ])->save();

                $reportQuery = PublicReport::withoutGlobalScope(TenantScope::class)
                    ->where(function ($q) use ($originalEmail, $originalPhone): void {
                        $q->where('reporter_email', $originalEmail);
                        if ($originalPhone !== null && $originalPhone !== '') {
                            $q->orWhere('reporter_phone', $originalPhone);
                        }
                    });

                $reportQuery->update([
                    'reporter_name' => 'Anonymised Reporter',
                    'reporter_phone' => null,
                    'reporter_email' => null,
                ]);
            }

            $deletionRequest->forceFill([
                'status' => DeletionRequest::STATUS_COMPLETED,
                'completed_at' => now(),
                'processed_by' => $actor->id,
            ])->save();

            activity('compliance')
                ->causedBy($actor)
                ->performedOn($deletionRequest)
                ->withProperties([
                    'tenant_id' => $deletionRequest->tenant_id,
                    'anonymised_user_id' => $deletionRequest->user_id,
                ])
                ->log('Super Admin approved data deletion request and anonymised personal data');

            return $deletionRequest->fresh() ?? $deletionRequest;
        });
    }
}
