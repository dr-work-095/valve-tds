<?php

namespace App\Models;

use App\Enums\SalesOrderStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class SalesOrder extends Model
{
    use SoftDeletes;

    protected $connection = 'tenant';

    protected $fillable = [
        'order_number',
        'customer_id',
        'customer_name',
        'customer_code',
        'customer_snapshot',
        'customer_po_number',
        'project_reference',
        'order_date',
        'requested_delivery_date',
        'status',
        'notes',
        'tax_supply_type',
        'place_of_supply',
        'subtotal',
        'discount_total',
        'taxable_total',
        'tax_total',
        'tax_summary',
        'grand_total',
        'created_by_user_id',
        'updated_by_user_id',
    ];

    protected function casts(): array
    {
        return [
            'customer_snapshot' => 'array',
            'order_date' => 'date',
            'requested_delivery_date' => 'date',
            'subtotal' => 'decimal:2',
            'discount_total' => 'decimal:2',
            'taxable_total' => 'decimal:2',
            'tax_total' => 'decimal:2',
            'tax_summary' => 'array',
            'grand_total' => 'decimal:2',
        ];
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(SalesOrderItem::class)->orderBy('line_number');
    }

    public function deliveries(): HasMany
    {
        return $this->hasMany(SalesDelivery::class)->orderByDesc('delivery_date')->orderByDesc('id');
    }

    public function purchaseOrderReferences(): HasMany
    {
        return $this->hasMany(SalesOrderPurchaseOrderReference::class)
            ->orderByDesc('created_at')
            ->orderByDesc('id');
    }

    public function statusEnum(): SalesOrderStatus
    {
        return SalesOrderStatus::fromValue($this->status);
    }

    public function statusLabel(): string
    {
        return $this->statusEnum()->label();
    }

    /**
     * @return list<SalesOrderStatus>
     */
    public function allowedNextStatuses(): array
    {
        return $this->statusEnum()->allowedTransitions();
    }

    public function canCreatePurchaseOrder(): bool
    {
        return $this->statusEnum()->canCreatePurchaseOrder();
    }
}
