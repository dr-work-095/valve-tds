<?php
namespace App\Support;
use App\Enums\PurchaseLineReceivingStatus;
use App\Models\PurchaseOrder;
use App\Models\PurchaseReceipt;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class PurchaseReceiptService
{
    public function __construct(private PurchaseReceiptNumberGenerator $gen) {}

    /** @param array{received_date:string,supplier_challan_number?:?string,notes?:?string,lines:array<int,array{item_id:int,accepted:float,rejected:float}>} $data */
    public function record(PurchaseOrder $order, array $data): PurchaseReceipt
    {
        return DB::connection('tenant')->transaction(function () use ($order,$data) {
            $locked = PurchaseOrder::whereKey($order->getKey())->lockForUpdate()->firstOrFail();
            if ($locked->status !== 'approved')
                throw ValidationException::withMessages(['purchase_order'=>'Goods receipt can be recorded only for approved purchase orders.']);
            $settings = DeliveryReceivingSettings::get();
            $lines = $data['lines'] ?? [];
            if ($lines === []) throw ValidationException::withMessages(['lines'=>'Enter received quantity for at least one item.']);
            $items = $locked->items()->lockForUpdate()->get()->keyBy('id');
            $prepared = [];
            foreach ($lines as $line) {
                $item = $items->get((int)$line['item_id']);
                if (!$item) throw ValidationException::withMessages(['lines'=>'One item does not belong to this purchase order.']);
                $acc = round((float)($line['accepted']??0),3); $rej = round((float)($line['rejected']??0),3);
                if ($acc<=0 && $rej<=0) continue;
                if (PurchaseLineReceivingStatus::fromValue($item->receiving_status) === PurchaseLineReceivingStatus::Closed)
                    throw ValidationException::withMessages(['lines'=>"Item {$item->line_number} is closed. Remaining quantity will not be received."]);
                $allowed = $this->maxAllowed((float)$item->quantity,$settings);
                if ((float)$item->received_quantity + $acc > $allowed + 0.0005) {
                    $msg = $settings['allow_over_delivery']
                        ? "Accepted quantity for item {$item->line_number} is more than allowed. Maximum is {$allowed} {$item->unit}."
                        : "Accepted quantity for item {$item->line_number} is more than ordered quantity ({$item->quantity} {$item->unit}).";
                    throw ValidationException::withMessages(['lines'=>$msg]);
                }
                $prepared[] = [$item,$acc,$rej];
            }
            if ($prepared === []) throw ValidationException::withMessages(['lines'=>'Enter received quantity for at least one item.']);
            $year = (int) date('Y', strtotime($data['received_date']));
            $receipt = PurchaseReceipt::create([
                'purchase_order_id'=>$locked->getKey(),'receipt_number'=>$this->gen->next($year),
                'received_date'=>$data['received_date'],'supplier_challan_number'=>$data['supplier_challan_number']??null,
                'notes'=>$data['notes']??null,'created_by_user_id'=>(int)Auth::guard('web')->id(),
            ]);
            foreach ($prepared as [$item,$acc,$rej]) {
                $receipt->items()->create(['purchase_order_item_id'=>$item->getKey(),'accepted_quantity'=>$acc,'rejected_quantity'=>$rej]);
                $newAcc = round((float)$item->received_quantity + $acc,3);
                $newRej = round((float)$item->rejected_quantity + $rej,3);
                $item->update(['received_quantity'=>$newAcc,'rejected_quantity'=>$newRej,'receiving_status'=>PurchaseLineReceivingStatus::determine((float)$item->quantity,$newAcc)->value]);
            }
            $this->syncHeader($locked->fresh('items'));
            return $receipt;
        });
    }

    public function closeLine(PurchaseOrder $order, int $itemId): void
    {
        DB::connection('tenant')->transaction(function () use ($order,$itemId) {
            $locked = PurchaseOrder::whereKey($order->getKey())->lockForUpdate()->firstOrFail();
            if ($locked->status !== 'approved') throw ValidationException::withMessages(['purchase_order'=>'Only approved purchase orders can be closed.']);
            $item = $locked->items()->whereKey($itemId)->lockForUpdate()->firstOrFail();
            if (PurchaseLineReceivingStatus::fromValue($item->receiving_status) === PurchaseLineReceivingStatus::Received) return;
            $item->update(['receiving_status'=>PurchaseLineReceivingStatus::Closed->value]);
            $this->syncHeader($locked->fresh('items'));
        });
    }

    private function maxAllowed(float $ordered, array $settings): float
    {
        if (!$settings['allow_over_delivery'] || $settings['over_delivery_limit_percent']<=0) return $ordered;
        return round($ordered + ($ordered*$settings['over_delivery_limit_percent']/100),3);
    }

    private function syncHeader(PurchaseOrder $order): void
    {
        $items = $order->items;
        if ($items->isEmpty()) return;
        $allDone = $items->every(fn($i)=>in_array($i->receiving_status,[PurchaseLineReceivingStatus::Received->value,PurchaseLineReceivingStatus::Closed->value],true));
        $any = $items->some(fn($i)=>(float)$i->received_quantity>0);
        $target = $allDone ? 'received' : ($any ? 'partially_received' : 'pending');
        $order->update(['receiving_status'=>$target]);
    }
}
