<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
class PurchaseReceipt extends Model
{
    protected $connection = 'tenant';
    protected $fillable = ['purchase_order_id','receipt_number','received_date','supplier_challan_number','notes','created_by_user_id'];
    protected function casts(): array { return ['received_date'=>'date']; }
    public function purchaseOrder(): BelongsTo { return $this->belongsTo(PurchaseOrder::class); }
    public function items(): HasMany { return $this->hasMany(PurchaseReceiptItem::class); }
}
