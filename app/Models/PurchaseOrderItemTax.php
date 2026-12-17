<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PurchaseOrderItemTax extends Model
{
    protected $connection = 'tenant';

    protected $fillable = [
        'purchase_order_item_id',
        'tax_group_component_id',
        'component_name',
        'component_code',
        'scope',
        'rate',
        'taxable_amount',
        'tax_amount',
        'sort_order',
    ];

    protected function casts(): array
    {
        return [
            'rate' => 'decimal:2',
            'taxable_amount' => 'decimal:2',
            'tax_amount' => 'decimal:2',
            'sort_order' => 'integer',
        ];
    }

    public function purchaseOrderItem(): BelongsTo
    {
        return $this->belongsTo(PurchaseOrderItem::class);
    }

    public function taxGroupComponent(): BelongsTo
    {
        return $this->belongsTo(TaxGroupComponent::class);
    }
}
