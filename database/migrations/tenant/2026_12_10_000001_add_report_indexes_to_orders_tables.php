<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('sales_orders', function (Blueprint $table) {
            $table->index(['status', 'requested_delivery_date'], 'so_status_req_delivery_idx');
            $table->index('project_reference', 'so_project_ref_idx');
        });

        Schema::table('sales_order_items', function (Blueprint $table) {
            $table->index(['delivery_date', 'fulfilment_type'], 'soi_delivery_fulfilment_idx');
            $table->index(['valve_model_id', 'valve_dimension_id'], 'soi_valve_model_dim_idx');
        });

        Schema::table('purchase_orders', function (Blueprint $table) {
            $table->index(['status', 'expected_delivery_date'], 'po_status_exp_delivery_idx');
            $table->index(['supplier_id', 'order_date'], 'po_supplier_order_date_idx');
        });

        Schema::table('purchase_order_items', function (Blueprint $table) {
            $table->index(['delivery_date', 'supply_type'], 'poi_delivery_supply_idx');
            $table->index('material_id', 'poi_material_idx');
        });
    }

    public function down(): void
    {
        Schema::table('sales_orders', function (Blueprint $table) {
            $table->dropIndex('so_status_req_delivery_idx');
            $table->dropIndex('so_project_ref_idx');
        });

        Schema::table('sales_order_items', function (Blueprint $table) {
            $table->dropIndex('soi_delivery_fulfilment_idx');
            $table->dropIndex('soi_valve_model_dim_idx');
        });

        Schema::table('purchase_orders', function (Blueprint $table) {
            $table->dropIndex('po_status_exp_delivery_idx');
            $table->dropIndex('po_supplier_order_date_idx');
        });

        Schema::table('purchase_order_items', function (Blueprint $table) {
            $table->dropIndex('poi_delivery_supply_idx');
            $table->dropIndex('poi_material_idx');
        });
    }
};
