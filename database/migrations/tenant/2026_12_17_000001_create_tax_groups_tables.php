<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tax_groups', function (Blueprint $table): void {
            $table->id();
            $table->string('name', 100);
            $table->string('code', 50)->nullable();
            $table->string('description', 255)->nullable();
            $table->decimal('total_rate', 6, 2)->default(0);
            $table->boolean('is_default')->default(false);
            $table->boolean('is_active')->default(true);
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamps();
            $table->softDeletes();

            $table->index(['is_active', 'sort_order']);
            $table->index('is_default');
        });

        Schema::create('tax_group_components', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('tax_group_id')->constrained('tax_groups')->cascadeOnDelete();
            $table->string('name', 50);
            $table->string('code', 30)->nullable();
            $table->decimal('rate', 6, 2);
            $table->string('scope', 20);
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamps();

            $table->index(['tax_group_id', 'scope', 'sort_order']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tax_group_components');
        Schema::dropIfExists('tax_groups');
    }
};
