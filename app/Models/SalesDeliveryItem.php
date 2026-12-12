<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
class SalesDeliveryItem extends Model
{
    protected $connection = 'tenant';
    protected $fillable = ['sales_delivery_id','sales_order_item_id','quantity','notes'];
    protected function casts(): array { return ['quantity'=>'decimal:3']; }
    public function delivery(): BelongsTo { return $this->belongsTo(SalesDelivery::class,'sales_delivery_id'); }
    public function salesOrderItem(): BelongsTo { return $this->belongsTo(SalesOrderItem::class); }
}
