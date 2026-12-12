<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
class PurchaseReceiptItem extends Model
{
    protected $connection = 'tenant';
    protected $fillable = ['purchase_receipt_id','purchase_order_item_id','accepted_quantity','rejected_quantity','notes'];
    protected function casts(): array { return ['accepted_quantity'=>'decimal:3','rejected_quantity'=>'decimal:3']; }
    public function receipt(): BelongsTo { return $this->belongsTo(PurchaseReceipt::class,'purchase_receipt_id'); }
    public function purchaseOrderItem(): BelongsTo { return $this->belongsTo(PurchaseOrderItem::class); }
}
