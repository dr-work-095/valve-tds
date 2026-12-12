<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PurchaseOrderItem extends Model
{
    protected $connection = 'tenant';

    protected $fillable = [
        'purchase_order_id', 'line_number', 'item_type', 'item_id', 'valve_model_id',
        'valve_dimension_id', 'material_id', 'item_snapshot', 'description', 'quantity',
        'unit', 'unit_price', 'discount_percentage', 'discount_amount', 'tax_percentage',
        'tax_amount', 'line_total', 'delivery_date', 'supply_type', 'received_quantity', 'rejected_quantity', 'receiving_status',
    ];

    protected function casts(): array
    {
        return [
            'item_snapshot' => 'array',
            'quantity' => 'decimal:3',
            'received_quantity' => 'decimal:3',
            'rejected_quantity' => 'decimal:3',
            'unit_price' => 'decimal:2',
            'discount_percentage' => 'decimal:2',
            'discount_amount' => 'decimal:2',
            'tax_percentage' => 'decimal:2',
            'tax_amount' => 'decimal:2',
            'line_total' => 'decimal:2',
            'delivery_date' => 'date',
        ];
    }

    public function purchaseOrder(): BelongsTo
    {
        return $this->belongsTo(PurchaseOrder::class);
    }
}
