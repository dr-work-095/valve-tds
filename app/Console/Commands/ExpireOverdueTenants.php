<?php

namespace App\Console\Commands;

use App\Models\TenantSubscription;
use App\Support\TenantSubscriptionManager;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('app:expire-overdue-tenants')]
#[Description('Expire tenant subscriptions whose current period has ended')]
class ExpireOverdueTenants extends Command
{
    public function handle(TenantSubscriptionManager $subscriptions): int
    {
        $updated = 0;

        TenantSubscription::on('central')
            ->whereIn('status', ['trialing', 'active'])
            ->whereNotNull('period_ends_at')
            ->where('period_ends_at', '<=', now())
            ->chunkById(100, function ($tenantSubscriptions) use (&$updated, $subscriptions): void {
                foreach ($tenantSubscriptions as $tenantSubscription) {
                    $updated += (int) $subscriptions->expireIfDue($tenantSubscription);
                }
            });

        $this->info("Expired {$updated} overdue subscription(s).");

        return self::SUCCESS;
    }
}
