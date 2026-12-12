<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
class SalesDelivery extends Model
{
    protected $connection = 'tenant';
    protected $fillable = ['sales_order_id','delivery_number','delivery_date','challan_number','transporter','notes','created_by_user_id'];
    protected function casts(): array { return ['delivery_date'=>'date']; }
    public function salesOrder(): BelongsTo { return $this->belongsTo(SalesOrder::class); }
    public function items(): HasMany { return $this->hasMany(SalesDeliveryItem::class); }
}
