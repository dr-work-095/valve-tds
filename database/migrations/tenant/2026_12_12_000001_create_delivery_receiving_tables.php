<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('company_settings', function (Blueprint $table): void {
            if (! Schema::hasColumn('company_settings', 'allow_over_delivery')) {
                $table->boolean('allow_over_delivery')->default(false)->after('tax_id_gst');
                $table->decimal('over_delivery_limit_percent', 5, 2)->default(0)->after('allow_over_delivery');
            }
        });

        Schema::create('sales_delivery_sequences', function (Blueprint $table) {
            $table->unsignedSmallInteger('year')->primary();
            $table->unsignedInteger('last_number')->default(0);
            $table->timestamps();
        });
        Schema::create('purchase_receipt_sequences', function (Blueprint $table) {
            $table->unsignedSmallInteger('year')->primary();
            $table->unsignedInteger('last_number')->default(0);
            $table->timestamps();
        });

        Schema::table('sales_order_items', function (Blueprint $table): void {
            $table->decimal('delivered_quantity', 12, 3)->default(0)->after('quantity');
            $table->string('fulfilment_status', 30)->default('pending')->after('delivered_quantity');
            $table->index(['fulfilment_status']);
        });
        Schema::table('purchase_order_items', function (Blueprint $table): void {
            $table->decimal('received_quantity', 12, 3)->default(0)->after('quantity');
            $table->decimal('rejected_quantity', 12, 3)->default(0)->after('received_quantity');
            $table->string('receiving_status', 30)->default('pending')->after('rejected_quantity');
            $table->index(['receiving_status']);
        });
        Schema::table('purchase_orders', function (Blueprint $table): void {
            $table->string('receiving_status', 30)->default('pending')->after('status');
            $table->index(['receiving_status']);
        });

        Schema::create('sales_deliveries', function (Blueprint $table) {
            $table->id();
            $table->foreignId('sales_order_id')->constrained('sales_orders')->cascadeOnDelete();
            $table->string('delivery_number', 50)->unique();
            $table->date('delivery_date');
            $table->string('challan_number', 100)->nullable();
            $table->string('transporter', 150)->nullable();
            $table->text('notes')->nullable();
            $table->unsignedBigInteger('created_by_user_id')->nullable();
            $table->timestamps();
            $table->index(['delivery_date', 'sales_order_id']);
        });
        Schema::create('sales_delivery_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('sales_delivery_id')->constrained('sales_deliveries')->cascadeOnDelete();
            $table->foreignId('sales_order_item_id')->constrained('sales_order_items')->cascadeOnDelete();
            $table->decimal('quantity', 12, 3);
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->index(['sales_order_item_id']);
        });

        Schema::create('purchase_receipts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('purchase_order_id')->constrained('purchase_orders')->cascadeOnDelete();
            $table->string('receipt_number', 50)->unique();
            $table->date('received_date');
            $table->string('supplier_challan_number', 100)->nullable();
            $table->text('notes')->nullable();
            $table->unsignedBigInteger('created_by_user_id')->nullable();
            $table->timestamps();
            $table->index(['received_date', 'purchase_order_id']);
        });
        Schema::create('purchase_receipt_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('purchase_receipt_id')->constrained('purchase_receipts')->cascadeOnDelete();
            $table->foreignId('purchase_order_item_id')->constrained('purchase_order_items')->cascadeOnDelete();
            $table->decimal('accepted_quantity', 12, 3)->default(0);
            $table->decimal('rejected_quantity', 12, 3)->default(0);
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->index(['purchase_order_item_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('purchase_receipt_items');
        Schema::dropIfExists('purchase_receipts');
        Schema::dropIfExists('sales_delivery_items');
        Schema::dropIfExists('sales_deliveries');
        Schema::dropIfExists('purchase_receipt_sequences');
        Schema::dropIfExists('sales_delivery_sequences');
        Schema::table('purchase_orders', function (Blueprint $table): void {
            $table->dropColumn('receiving_status');
        });
        Schema::table('purchase_order_items', function (Blueprint $table): void {
            $table->dropColumn(['received_quantity', 'rejected_quantity', 'receiving_status']);
        });
        Schema::table('sales_order_items', function (Blueprint $table): void {
            $table->dropColumn(['delivered_quantity', 'fulfilment_status']);
        });
        Schema::table('company_settings', function (Blueprint $table): void {
            $table->dropColumn(['allow_over_delivery', 'over_delivery_limit_percent']);
        });
    }
};
