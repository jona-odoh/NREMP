<?php

namespace App\Services;

use App\Enums\UserRole;
use App\Models\FieldVisit;
use App\Models\Payment;
use App\Models\TenantSubscription;
use App\Models\User;
use App\Notifications\FieldVisitAssignedNotification;
use App\Notifications\PaymentSuccessNotification;
use App\Scopes\TenantScope;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Notification;

class NotificationService
{
    public function notifyFieldVisitSubmitted(FieldVisit $visit): void
    {
        if ($visit->tenant_id === null) {
            return;
        }

        $users = User::withoutGlobalScope(TenantScope::class)
            ->where('tenant_id', $visit->tenant_id)
            ->get();

        $recipients = $users->filter(static function (User $user) use ($visit): bool {
            if ($user->hasRoleInTenant(UserRole::StateAdmin, $visit->tenant_id)) {
                return true;
            }
            if ($user->hasRoleInTenant(UserRole::LgaOfficer, $visit->tenant_id)) {
                $assigned = is_array($user->assigned_lga_ids) ? array_map('intval', $user->assigned_lga_ids) : [];

                return in_array($visit->lga_id, $assigned, true);
            }

            return false;
        });

        if ($recipients->isEmpty()) {
            return;
        }

        $visit->loadMissing(['community:id,name', 'lga:id,name']);
        $communityName = $visit->community->name ?? 'Community';
        $lgaName = $visit->lga->name ?? 'LGA';

        Notification::send($recipients, new FieldVisitAssignedNotification(
            $visit->id,
            $communityName,
            $lgaName,
            $visit->visit_date->format('Y-m-d'),
        ));

        foreach ($recipients as $recipient) {
            $this->clearUnreadCache($recipient->id);
        }
    }

    public function notifyPaymentSuccess(Payment $payment, TenantSubscription $subscription): void
    {
        $admins = User::withoutGlobalScope(TenantScope::class)
            ->where(function ($q) use ($payment): void {
                $q->where('tenant_id', $payment->tenant_id)->orWhereNull('tenant_id');
            })
            ->get()
            ->filter(static fn (User $u): bool => $u->isSuperAdmin() || $u->hasRoleInTenant(UserRole::StateAdmin, $payment->tenant_id));

        if ($admins->isEmpty()) {
            return;
        }

        $planName = $subscription->plan->name ?? 'Negotiated Agreement';
        $activeUntil = $subscription->ends_at?->format('Y-m-d') ?? 'N/A';

        Notification::send($admins, new PaymentSuccessNotification(
            (float) $payment->amount_ngn,
            $planName,
            $activeUntil,
            $payment->reference,
        ));

        foreach ($admins as $admin) {
            $this->clearUnreadCache($admin->id);
        }
    }

    public function unreadCount(User $user): int
    {
        return (int) Cache::remember(
            "notifications:unread:{$user->id}",
            now()->addMinutes(2),
            static fn (): int => $user->unreadNotifications()->count(),
        );
    }

    public function clearUnreadCache(int $userId): void
    {
        Cache::forget("notifications:unread:{$userId}");
    }
}
