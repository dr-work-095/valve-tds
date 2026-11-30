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
        Schema::table('tenants', function (Blueprint $table) {
            $table->enum('plan', [
                'starter',
                'growth',
                'pro',
                'monthly',
                'six_month',
                'annual',
                'trial',
            ])->default('starter')->change();
            $table->foreignId('created_by_admin_id')
                ->nullable()
                ->constrained('admins')
                ->nullOnDelete();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        $hasNewPlan = DB::connection('central')
            ->table('tenants')
            ->whereIn('plan', ['monthly', 'six_month', 'annual', 'trial'])
            ->exists();

        if ($hasNewPlan) {
            throw new LogicException('Cannot remove the new tenant plan values while tenants still use them.');
        }

        Schema::table('tenants', function (Blueprint $table) {
            $table->dropForeign(['created_by_admin_id']);
            $table->dropColumn('created_by_admin_id');
            $table->enum('plan', ['starter', 'growth', 'pro'])->default('starter')->change();
        });
    }
};
