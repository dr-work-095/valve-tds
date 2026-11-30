<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('tenant_plan_histories', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained('tenants')->restrictOnDelete();
            $table->enum('plan', [
                'starter',
                'growth',
                'pro',
                'monthly',
                'six_month',
                'annual',
                'trial',
            ]);
            $table->decimal('price', 12, 2)->nullable();
            $table->char('currency', 3)->default('INR');
            $table->timestamp('effective_from');
            $table->timestamp('effective_to')->nullable();
            $table->enum('action', ['assigned', 'changed', 'legacy_import']);
            $table->foreignId('action_by_admin_id')->nullable()->constrained('admins')->nullOnDelete();
            $table->string('action_by_name');
            $table->timestamps();
            $table->index(['tenant_id', 'effective_to']);
            $table->index(['tenant_id', 'effective_from']);
        });

        DB::connection('central')
            ->table('tenants')
            ->select(['id', 'plan', 'created_at'])
            ->orderBy('id')
            ->chunkById(100, function ($tenants): void {
                foreach ($tenants as $tenant) {
                    $timestamp = $tenant->created_at ?? now();

                    DB::connection('central')->table('tenant_plan_histories')->insert([
                        'tenant_id' => $tenant->id,
                        'plan' => $tenant->plan,
                        'price' => null,
                        'currency' => 'INR',
                        'effective_from' => $timestamp,
                        'effective_to' => null,
                        'action' => 'legacy_import',
                        'action_by_admin_id' => null,
                        'action_by_name' => 'Historical record imported',
                        'created_at' => $timestamp,
                        'updated_at' => $timestamp,
                    ]);
                }
            });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('tenant_plan_histories');
    }
};
