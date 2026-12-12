<?php

namespace App\Console\Commands;

use App\Enums\SubscriptionStatus;
use App\Enums\UserRole;
use App\Models\TenantSubscription;
use App\Models\User;
use App\Notifications\SubscriptionExpiredNotification;
use App\Scopes\TenantScope;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Notification;

class ExpireSubscriptionsCommand extends Command
{
    protected $signature = 'remp:expire-subscriptions';

    protected $description = 'Expire active/trial subscriptions past ends_at and notify tenant & super admins.';

    public function handle(): int
    {
        $expiredSubs = TenantSubscription::query()
            ->with(['tenant', 'plan'])
            ->whereIn('status', [SubscriptionStatus::Active->value, SubscriptionStatus::Trial->value])
            ->whereNotNull('ends_at')
            ->where('ends_at', '<', now())
            ->get();

        $count = 0;
        foreach ($expiredSubs as $sub) {
            $sub->update(['status' => SubscriptionStatus::Expired]);
            $count++;

            $recipients = User::withoutGlobalScope(TenantScope::class)
                ->where(function ($q) use ($sub): void {
                    $q->where('tenant_id', $sub->tenant_id)->orWhereNull('tenant_id');
                })
                ->get()
                ->filter(static fn (User $u): bool => $u->isSuperAdmin() || $u->hasRoleInTenant(UserRole::StateAdmin, $sub->tenant_id));

            if ($recipients->isNotEmpty()) {
                Notification::send($recipients, new SubscriptionExpiredNotification(
                    $sub->tenant->name ?? 'Tenant',
                    $sub->plan->name ?? 'REMP Plan',
                ));
            }
        }

        $this->info("Expired {$count} subscription(s).");

        return self::SUCCESS;
    }
}
