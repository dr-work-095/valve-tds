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
        Schema::create('purchase_order_sales_order_references', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('purchase_order_id');
            $table->unsignedBigInteger('sales_order_id');
            $table->unsignedBigInteger('created_by_user_id');
            $table->timestamps();

            $table->foreign('purchase_order_id', 'poso_ref_po_fk')
                ->references('id')
                ->on('purchase_orders')
                ->restrictOnDelete();
            $table->foreign('sales_order_id', 'poso_ref_so_fk')
                ->references('id')
                ->on('sales_orders')
                ->restrictOnDelete();
            $table->unique(['purchase_order_id', 'sales_order_id'], 'poso_ref_unique');
            $table->index(['purchase_order_id', 'created_at'], 'poso_ref_po_created');
            $table->index(['sales_order_id', 'created_at'], 'poso_ref_so_created');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('purchase_order_sales_order_references');
    }
};
