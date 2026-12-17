<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class PurchaseOrder extends Model
{
    use SoftDeletes;

    protected $connection = 'tenant';

    protected $fillable = [
        'order_number', 'supplier_id', 'supplier_name', 'supplier_code', 'supplier_snapshot',
        'order_date', 'expected_delivery_date', 'status', 'receiving_status', 'notes',
        'tax_supply_type', 'place_of_supply', 'subtotal', 'discount_total',
        'taxable_total', 'tax_total', 'tax_summary', 'grand_total', 'created_by_user_id', 'updated_by_user_id',
    ];

    protected function casts(): array
    {
        return [
            'supplier_snapshot' => 'array',
            'order_date' => 'date',
            'expected_delivery_date' => 'date',
            'subtotal' => 'decimal:2',
            'discount_total' => 'decimal:2',
            'taxable_total' => 'decimal:2',
            'tax_total' => 'decimal:2',
            'tax_summary' => 'array',
            'grand_total' => 'decimal:2',
        ];
    }

    public function supplier(): BelongsTo
    {
        return $this->belongsTo(Customer::class, 'supplier_id');
    }

    public function items(): HasMany
    {
        return $this->hasMany(PurchaseOrderItem::class)->orderBy('line_number');
    }

    public function receipts(): HasMany
    {
        return $this->hasMany(PurchaseReceipt::class)->orderByDesc('received_date')->orderByDesc('id');
    }

    public function salesOrderReferences(): HasMany
    {
        return $this->hasMany(PurchaseOrderSalesOrderReference::class)
            ->orderByDesc('created_at')
            ->orderByDesc('id');
    }
}
