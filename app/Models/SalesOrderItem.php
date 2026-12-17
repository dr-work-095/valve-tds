<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class SalesOrderItem extends Model
{
    protected $connection = 'tenant';

    protected $fillable = [
        'sales_order_id',
        'line_number',
        'valve_model_id',
        'valve_dimension_id',
        'valve_snapshot',
        'description',
        'hsn_code',
        'quantity',
        'unit',
        'unit_price',
        'discount_percentage',
        'discount_amount',
        'tax_group_id',
        'tax_group_name',
        'taxable_amount',
        'tax_percentage',
        'tax_amount',
        'line_total',
        'delivery_date',
        'fulfilment_type',
        'delivered_quantity',
        'fulfilment_status',
    ];

    protected function casts(): array
    {
        return [
            'valve_snapshot' => 'array',
            'quantity' => 'decimal:3',
            'delivered_quantity' => 'decimal:3',
            'unit_price' => 'decimal:2',
            'discount_percentage' => 'decimal:2',
            'discount_amount' => 'decimal:2',
            'taxable_amount' => 'decimal:2',
            'tax_percentage' => 'decimal:2',
            'tax_amount' => 'decimal:2',
            'line_total' => 'decimal:2',
            'delivery_date' => 'date',
        ];
    }

    public function salesOrder(): BelongsTo
    {
        return $this->belongsTo(SalesOrder::class);
    }

    public function valveModel(): BelongsTo
    {
        return $this->belongsTo(ValveModel::class);
    }

    public function valveDimension(): BelongsTo
    {
        return $this->belongsTo(ValveDimension::class);
    }

    public function taxGroup(): BelongsTo
    {
        return $this->belongsTo(TaxGroup::class);
    }

    public function taxes(): HasMany
    {
        return $this->hasMany(SalesOrderItemTax::class)->orderBy('sort_order')->orderBy('id');
    }
}
