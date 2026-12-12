<?php

namespace App\Services;

use App\Enums\UserRole;
use App\Models\Payment;
use App\Models\PublicReport;
use App\Models\TenantSubscription;
use App\Models\User;
use App\Notifications\PaymentSuccessNotification;
use App\Notifications\ReportSubmittedNotification;
use App\Scopes\TenantScope;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Notification;

class NotificationService
{
    public function notifyReportSubmitted(PublicReport $report): void
    {
        if ($report->tenant_id === null) {
            return;
        }

        $users = User::withoutGlobalScope(TenantScope::class)
            ->where('tenant_id', $report->tenant_id)
            ->get();

        $recipients = $users->filter(static function (User $user) use ($report): bool {
            if ($user->hasRoleInTenant(UserRole::StateAdmin, $report->tenant_id)) {
                return true;
            }
            if ($user->hasRoleInTenant(UserRole::LgaOfficer, $report->tenant_id)) {
                $assigned = is_array($user->assigned_lga_ids) ? array_map('intval', $user->assigned_lga_ids) : [];

                return in_array($report->lga_id, $assigned, true);
            }

            return false;
        });

        if ($recipients->isEmpty()) {
            return;
        }

        $report->loadMissing(['community:id,name', 'lga:id,name']);
        $communityName = $report->community->name ?? $report->community_name ?? 'Community';
        $lgaName = $report->lga->name ?? 'LGA';

        Notification::send($recipients, new ReportSubmittedNotification(
            $report->id,
            $report->tracking_code,
            $communityName,
            $lgaName,
            $report->priority_need->value,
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

        $planName = $subscription->plan->name ?? 'REMP Plan';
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
