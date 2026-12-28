<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::connection('central')->create('seo_pages', function (Blueprint $table) {
            $table->id();
            $table->string('page_key', 100)->unique();
            $table->string('label', 150);
            $table->string('path', 255)->unique();
            $table->string('meta_title', 160)->nullable();
            $table->string('meta_description', 320)->nullable();
            $table->string('meta_keywords', 255)->nullable();
            $table->string('canonical_url', 500)->nullable();
            $table->string('robots', 50)->default('index,follow');
            $table->string('og_title', 160)->nullable();
            $table->string('og_description', 320)->nullable();
            $table->string('og_image_path', 500)->nullable();
            $table->longText('schema_json')->nullable();
            $table->foreignId('updated_by_admin_id')->nullable()->constrained('admins')->nullOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::connection('central')->dropIfExists('seo_pages');
    }
};
