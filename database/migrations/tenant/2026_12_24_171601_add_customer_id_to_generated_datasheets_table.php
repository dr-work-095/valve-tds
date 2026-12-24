<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('generated_datasheets', function (Blueprint $table): void {
            $table->foreignId('customer_id')
                ->nullable()
                ->after('valve_model_id')
                ->constrained('customers')
                ->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('generated_datasheets', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('customer_id');
        });
    }
};
