<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('company_settings', function (Blueprint $table): void {
            $table->string('state_code', 10)->nullable()->after('tax_id_gst');
            $table->string('state_name', 100)->nullable()->after('state_code');
        });

        Schema::table('customers', function (Blueprint $table): void {
            $table->string('state_code', 10)->nullable()->after('gstin');
            $table->string('state_name', 100)->nullable()->after('state_code');
        });

        Schema::table('valve_models', function (Blueprint $table): void {
            $table->string('hsn_code', 20)->nullable()->after('testing_standard');
            $table->foreignId('default_tax_group_id')
                ->nullable()
                ->after('hsn_code')
                ->constrained('tax_groups')
                ->nullOnDelete();
        });

        Schema::table('materials', function (Blueprint $table): void {
            $table->string('hsn_code', 20)->nullable()->after('unit');
            $table->foreignId('default_tax_group_id')
                ->nullable()
                ->after('hsn_code')
                ->constrained('tax_groups')
                ->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('materials', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('default_tax_group_id');
            $table->dropColumn('hsn_code');
        });

        Schema::table('valve_models', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('default_tax_group_id');
            $table->dropColumn('hsn_code');
        });

        Schema::table('customers', function (Blueprint $table): void {
            $table->dropColumn(['state_code', 'state_name']);
        });

        Schema::table('company_settings', function (Blueprint $table): void {
            $table->dropColumn(['state_code', 'state_name']);
        });
    }
};
