<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('sales_orders', 'tax_supply_type')) {
            Schema::table('sales_orders', function (Blueprint $table): void {
                $table->string('tax_supply_type', 20)->default('intra_state')->after('notes');
                $table->string('place_of_supply', 100)->nullable()->after('tax_supply_type');
                $table->decimal('taxable_total', 14, 2)->default(0)->after('discount_total');
                $table->json('tax_summary')->nullable()->after('tax_total');
            });
        }

        if (! Schema::hasColumn('sales_order_items', 'hsn_code')) {
            Schema::table('sales_order_items', function (Blueprint $table): void {
                $table->string('hsn_code', 20)->nullable()->after('description');
                $table->foreignId('tax_group_id')
                    ->nullable()
                    ->after('discount_amount')
                    ->constrained('tax_groups')
                    ->nullOnDelete();
                $table->string('tax_group_name', 100)->nullable()->after('tax_group_id');
                $table->decimal('taxable_amount', 14, 2)->default(0)->after('tax_group_name');
            });
        }

        if (! Schema::hasTable('sales_order_item_taxes')) {
            Schema::create('sales_order_item_taxes', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('sales_order_item_id')->constrained('sales_order_items')->cascadeOnDelete();
                $table->foreignId('tax_group_component_id')
                    ->nullable()
                    ->constrained('tax_group_components')
                    ->nullOnDelete();
                $table->string('component_name', 50);
                $table->string('component_code', 30)->nullable();
                $table->string('scope', 20);
                $table->decimal('rate', 6, 2);
                $table->decimal('taxable_amount', 14, 2);
                $table->decimal('tax_amount', 14, 2);
                $table->unsignedSmallInteger('sort_order')->default(0);
                $table->timestamps();

                $table->index(['sales_order_item_id', 'sort_order'], 'so_item_taxes_item_sort_idx');
                $table->index(['component_code', 'rate'], 'so_item_taxes_code_rate_idx');
            });
        }

        if (! Schema::hasColumn('purchase_orders', 'tax_supply_type')) {
            Schema::table('purchase_orders', function (Blueprint $table): void {
                $table->string('tax_supply_type', 20)->default('intra_state')->after('notes');
                $table->string('place_of_supply', 100)->nullable()->after('tax_supply_type');
                $table->decimal('taxable_total', 14, 2)->default(0)->after('discount_total');
                $table->json('tax_summary')->nullable()->after('tax_total');
            });
        }

        if (! Schema::hasColumn('purchase_order_items', 'hsn_code')) {
            Schema::table('purchase_order_items', function (Blueprint $table): void {
                $table->string('hsn_code', 20)->nullable()->after('description');
                $table->foreignId('tax_group_id')
                    ->nullable()
                    ->after('discount_amount')
                    ->constrained('tax_groups')
                    ->nullOnDelete();
                $table->string('tax_group_name', 100)->nullable()->after('tax_group_id');
                $table->decimal('taxable_amount', 14, 2)->default(0)->after('tax_group_name');
            });
        }

        if (! Schema::hasTable('purchase_order_item_taxes')) {
            Schema::create('purchase_order_item_taxes', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('purchase_order_item_id')->constrained('purchase_order_items')->cascadeOnDelete();
                $table->foreignId('tax_group_component_id')
                    ->nullable()
                    ->constrained('tax_group_components')
                    ->nullOnDelete();
                $table->string('component_name', 50);
                $table->string('component_code', 30)->nullable();
                $table->string('scope', 20);
                $table->decimal('rate', 6, 2);
                $table->decimal('taxable_amount', 14, 2);
                $table->decimal('tax_amount', 14, 2);
                $table->unsignedSmallInteger('sort_order')->default(0);
                $table->timestamps();

                $table->index(['purchase_order_item_id', 'sort_order'], 'po_item_taxes_item_sort_idx');
                $table->index(['component_code', 'rate'], 'po_item_taxes_code_rate_idx');
            });
        } else {
            if (! Schema::hasIndex('purchase_order_item_taxes', 'po_item_taxes_item_sort_idx')) {
                Schema::table('purchase_order_item_taxes', function (Blueprint $table): void {
                    $table->index(['purchase_order_item_id', 'sort_order'], 'po_item_taxes_item_sort_idx');
                });
            }
            if (! Schema::hasIndex('purchase_order_item_taxes', 'po_item_taxes_code_rate_idx')) {
                Schema::table('purchase_order_item_taxes', function (Blueprint $table): void {
                    $table->index(['component_code', 'rate'], 'po_item_taxes_code_rate_idx');
                });
            }
        }

        // Backfill taxable_amount and taxable_total for pre-existing orders
        DB::connection('tenant')->table('sales_order_items')->update([
            'taxable_amount' => DB::raw('ROUND((quantity * unit_price) - discount_amount, 2)'),
        ]);
        DB::connection('tenant')->table('sales_orders')->update([
            'taxable_total' => DB::raw('ROUND(subtotal - discount_total, 2)'),
        ]);
        DB::connection('tenant')->table('purchase_order_items')->update([
            'taxable_amount' => DB::raw('ROUND((quantity * unit_price) - discount_amount, 2)'),
        ]);
        DB::connection('tenant')->table('purchase_orders')->update([
            'taxable_total' => DB::raw('ROUND(subtotal - discount_total, 2)'),
        ]);
    }

    public function down(): void
    {
        Schema::dropIfExists('purchase_order_item_taxes');
        Schema::table('purchase_order_items', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('tax_group_id');
            $table->dropColumn(['hsn_code', 'tax_group_name', 'taxable_amount']);
        });
        Schema::table('purchase_orders', function (Blueprint $table): void {
            $table->dropColumn(['tax_supply_type', 'place_of_supply', 'taxable_total', 'tax_summary']);
        });

        Schema::dropIfExists('sales_order_item_taxes');
        Schema::table('sales_order_items', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('tax_group_id');
            $table->dropColumn(['hsn_code', 'tax_group_name', 'taxable_amount']);
        });
        Schema::table('sales_orders', function (Blueprint $table): void {
            $table->dropColumn(['tax_supply_type', 'place_of_supply', 'taxable_total', 'tax_summary']);
        });
    }
};
