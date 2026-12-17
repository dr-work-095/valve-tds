<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SalesOrderItemTax extends Model
{
    protected $connection = 'tenant';

    protected $fillable = [
        'sales_order_item_id',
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

    public function salesOrderItem(): BelongsTo
    {
        return $this->belongsTo(SalesOrderItem::class);
    }

    public function taxGroupComponent(): BelongsTo
    {
        return $this->belongsTo(TaxGroupComponent::class);
    }
}
