<?php

namespace App\Console\Commands;

use App\Enums\SubscriptionStatus;
use App\Enums\UserRole;
use App\Models\TenantSubscription;
use App\Models\User;
use App\Notifications\SubscriptionExpiringNotification;
use App\Scopes\TenantScope;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Notification;

class NotifyExpiringSubscriptionsCommand extends Command
{
    protected $signature = 'remp:notify-expiring-subscriptions';

    protected $description = 'Notify tenant admins whose subscriptions expire in 7, 3, or 1 day(s).';

    public function handle(): int
    {
        $sent = 0;

        foreach ([7, 3, 1] as $days) {
            $targetDate = now()->addDays($days)->toDateString();

            $subs = TenantSubscription::query()
                ->with(['tenant', 'plan'])
                ->whereIn('status', [SubscriptionStatus::Active->value, SubscriptionStatus::Trial->value])
                ->whereDate('ends_at', $targetDate)
                ->get();

            foreach ($subs as $sub) {
                $admins = User::withoutGlobalScope(TenantScope::class)
                    ->where('tenant_id', $sub->tenant_id)
                    ->get()
                    ->filter(static fn (User $u): bool => $u->hasRoleInTenant(UserRole::StateAdmin, $sub->tenant_id));

                if ($admins->isNotEmpty()) {
                    Notification::send($admins, new SubscriptionExpiringNotification(
                        $sub->plan->name ?? 'REMP Plan',
                        $days,
                    ));
                    $sent += $admins->count();
                }
            }
        }

        $this->info("Sent {$sent} expiring subscription notification(s).");

        return self::SUCCESS;
    }
}
