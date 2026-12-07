<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('customers', function (Blueprint $table) {
            $table->dropUnique(['code']);
            $table->unique(['name', 'deleted_at'], 'customers_name_deleted_at_unique');
            $table->unique(['code', 'deleted_at'], 'customers_code_deleted_at_unique');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('customers', function (Blueprint $table) {
            $table->dropUnique('customers_name_deleted_at_unique');
            $table->dropUnique('customers_code_deleted_at_unique');
            $table->unique('code');
        });
    }
};
