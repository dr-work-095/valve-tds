<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tenant_subscriptions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->unique()->constrained('tenants')->cascadeOnDelete();
            $table->foreignId('plan_id')->nullable()->constrained('plans')->restrictOnDelete();
            $table->string('plan_code', 100);
            $table->string('plan_name');
            $table->decimal('price', 12, 2)->nullable();
            $table->char('currency', 3)->default('INR');
            $table->string('interval_unit', 16)->nullable();
            $table->unsignedSmallInteger('interval_count')->nullable();
            $table->boolean('is_trial')->default(false);
            $table->string('status', 32);
            $table->timestamp('started_at');
            $table->timestamp('period_starts_at');
            $table->timestamp('period_ends_at')->nullable();
            $table->timestamp('trial_ends_at')->nullable();
            $table->timestamp('ended_at')->nullable();
            $table->foreignId('action_by_admin_id')->nullable()->constrained('admins')->nullOnDelete();
            $table->string('action_by_name')->nullable();
            $table->unsignedInteger('active_users_limit')->nullable();
            $table->unsignedInteger('active_valve_models_limit')->nullable();
            $table->unsignedInteger('monthly_pdfs_limit')->nullable();
            $table->timestamps();
            $table->index(['status', 'period_ends_at']);
        });

        Schema::table('tenant_plan_histories', function (Blueprint $table): void {
            $table->foreignId('tenant_subscription_id')->nullable()->after('tenant_id')
                ->constrained('tenant_subscriptions')->nullOnDelete();
            $table->foreignId('plan_id')->nullable()->after('tenant_id')->constrained('plans')->restrictOnDelete();
            $table->string('plan_name')->nullable()->after('plan');
            $table->string('interval_unit', 16)->nullable();
            $table->unsignedSmallInteger('interval_count')->nullable();
            $table->timestamp('period_starts_at')->nullable();
            $table->timestamp('period_ends_at')->nullable();
            $table->string('plan', 100)->change();
            $table->string('action', 32)->change();
        });

        $connection = DB::connection('central');
        $migrationTime = now()->toDateTimeString();

        $connection->table('tenant_plan_histories')
            ->select(['id', 'plan', 'effective_from', 'effective_to'])
            ->orderBy('id')
            ->chunkById(100, function ($histories) use ($connection): void {
                foreach ($histories as $history) {
                    $connection->table('tenant_plan_histories')
                        ->where('id', $history->id)
                        ->update([
                            'plan_name' => $this->planName($history->plan),
                            'period_starts_at' => $history->effective_from,
                            'period_ends_at' => $history->effective_to,
                        ]);
                }
            });

        $connection->table('tenants')
            ->select(['id', 'plan', 'status', 'subscription_ends_at', 'created_at', 'updated_at'])
            ->orderBy('id')
            ->chunkById(100, function ($tenants) use ($connection, $migrationTime): void {
                foreach ($tenants as $tenant) {
                    $historyRows = $connection->table('tenant_plan_histories')
                        ->where('tenant_id', $tenant->id)
                        ->whereNull('effective_to')
                        ->orderByDesc('id')
                        ->get();

                    if ($historyRows->count() > 1) {
                        throw new LogicException("Tenant {$tenant->id} has multiple open plan history records.");
                    }

                    $history = $historyRows->first();

                    if ($history === null) {
                        $startedAt = $tenant->created_at ?? $migrationTime;
                        $historyId = $connection->table('tenant_plan_histories')->insertGetId([
                            'tenant_id' => $tenant->id,
                            'plan' => $tenant->plan,
                            'plan_name' => $this->planName($tenant->plan),
                            'price' => null,
                            'currency' => 'INR',
                            'effective_from' => $startedAt,
                            'effective_to' => null,
                            'period_starts_at' => $startedAt,
                            'period_ends_at' => $tenant->subscription_ends_at,
                            'action' => 'legacy_import',
                            'action_by_admin_id' => null,
                            'action_by_name' => 'Historical record imported',
                            'created_at' => $startedAt,
                            'updated_at' => $startedAt,
                        ]);
                        $history = $connection->table('tenant_plan_histories')->where('id', $historyId)->first();
                    }

                    if ($history->plan !== $tenant->plan) {
                        throw new LogicException("Tenant {$tenant->id} does not match its open plan history record.");
                    }

                    $startedAt = $history->effective_from ?? $tenant->created_at ?? $migrationTime;
                    $periodEnd = $tenant->subscription_ends_at;
                    $status = match ($tenant->status) {
                        'trial' => 'trialing',
                        'active' => 'active',
                        'suspended' => 'suspended',
                        'expired' => 'expired',
                        default => throw new LogicException("Tenant {$tenant->id} has an unsupported subscription status."),
                    };

                    if (in_array($status, ['active', 'trialing'], true)
                        && $periodEnd !== null
                        && $periodEnd <= $migrationTime) {
                        $status = 'expired';
                    }

                    $connection->table('tenant_plan_histories')
                        ->where('id', $history->id)
                        ->update([
                            'plan_name' => $this->planName($history->plan),
                            'period_starts_at' => $startedAt,
                            'period_ends_at' => $periodEnd,
                        ]);

                    $subscriptionId = $connection->table('tenant_subscriptions')->insertGetId([
                        'tenant_id' => $tenant->id,
                        'plan_id' => null,
                        'plan_code' => $history->plan,
                        'plan_name' => $this->planName($history->plan),
                        'price' => $history->price,
                        'currency' => $history->currency ?: 'INR',
                        'interval_unit' => null,
                        'interval_count' => null,
                        'is_trial' => $history->plan === 'trial',
                        'status' => $status,
                        'started_at' => $startedAt,
                        'period_starts_at' => $startedAt,
                        'period_ends_at' => $periodEnd,
                        'trial_ends_at' => $status === 'trialing' || $history->plan === 'trial'
                            ? $periodEnd
                            : null,
                        'ended_at' => $status === 'expired' ? $periodEnd : null,
                        'action_by_admin_id' => $history->action_by_admin_id,
                        'action_by_name' => $history->action_by_name,
                        'active_users_limit' => null,
                        'active_valve_models_limit' => null,
                        'monthly_pdfs_limit' => null,
                        'created_at' => $tenant->created_at ?? $migrationTime,
                        'updated_at' => $tenant->updated_at ?? $migrationTime,
                    ]);

                    $connection->table('tenant_plan_histories')
                        ->where('tenant_id', $tenant->id)
                        ->update(['tenant_subscription_id' => $subscriptionId]);
                }
            });

        Schema::table('tenants', function (Blueprint $table): void {
            $table->dropColumn(['plan', 'status', 'subscription_ends_at']);
        });
    }

    public function down(): void
    {
        throw new LogicException(
            'This migration converts legacy tenant subscription data into a catalog and ledger. '
            .'It cannot be safely rolled back after data has been written; deploy a forward migration instead.'
        );
    }

    private function planName(string $code): string
    {
        return match ($code) {
            'monthly' => 'Monthly',
            'six_month' => '6 months',
            'annual' => 'Annual',
            'trial' => 'Trial',
            default => Str::headline($code),
        };
    }
};
