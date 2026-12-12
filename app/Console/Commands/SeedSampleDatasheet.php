<?php

namespace App\Console\Commands;

use Database\Seeders\TenantSampleDatasheetSeeder;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('app:seed-sample-datasheet {--only-additional : Seed only the extra demo customers/valves/orders (skips the sample datasheet)}')]
#[Description('Seed illustrative datasheet data into the first tenant')]
class SeedSampleDatasheet extends Command
{
    public function handle(TenantSampleDatasheetSeeder $seeder): int
    {
        if ($this->option('only-additional')) {
            $seeder->runAdditionalOnly();

            $this->info('Additional demo data seeded for the first tenant (sample datasheet not re-seeded).');

            return self::SUCCESS;
        }

        $seeder->run();

        $this->info('Sample datasheet data seeded for the first tenant.');

        return self::SUCCESS;
    }
}
