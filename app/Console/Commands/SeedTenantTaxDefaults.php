<?php

namespace App\Console\Commands;

use App\Models\Tenant;
use Database\Seeders\TenantTaxGroupSeeder;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('tenants:seed-tax-defaults {--tenant=* : Optional tenant UID(s) to seed}')]
#[Description('Seed default Indian GST tax groups and components for tenants that have none configured')]
class SeedTenantTaxDefaults extends Command
{
    public function handle(TenantTaxGroupSeeder $seeder): int
    {
        $tenantUids = array_filter((array) $this->option('tenant'));

        $tenants = Tenant::on('central')
            ->when($tenantUids !== [], fn ($query) => $query->whereIn('tenant_uid', $tenantUids))
            ->get()
            ->filter(fn (Tenant $tenant): bool => $tenant->provisioningStatus() === 'ready');

        $seededTenants = 0;

        foreach ($tenants as $tenant) {
            try {
                tenancy()->initialize($tenant);
                $created = $seeder->seedIfEmpty();

                if ($created > 0) {
                    $seededTenants++;
                    $this->info("Seeded {$created} GST tax groups for tenant {$tenant->tenant_uid} ({$tenant->company_name}).");
                } else {
                    $this->line("Skipped tenant {$tenant->tenant_uid} ({$tenant->company_name}): tax groups already exist.");
                }
            } finally {
                if (tenancy()->initialized) {
                    tenancy()->end();
                }
            }
        }

        $this->info("Completed. Seeded tax defaults for {$seededTenants} tenant(s).");

        return self::SUCCESS;
    }
}
