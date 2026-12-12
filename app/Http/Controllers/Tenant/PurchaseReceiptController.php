<?php
namespace App\Http\Controllers\Tenant;
use App\Http\Controllers\Controller;
use App\Http\Requests\Tenant\StorePurchaseReceiptRequest;
use App\Models\PurchaseOrder;
use App\Support\PurchaseReceiptService;
use App\Support\UserActivityService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
class PurchaseReceiptController extends Controller
{
    public function __construct(private UserActivityService $activities) {}
    public function store(StorePurchaseReceiptRequest $request, int $purchaseOrder, PurchaseReceiptService $service): RedirectResponse
    {
        $order = PurchaseOrder::findOrFail($purchaseOrder);
        $v = $request->validated();
        $lines = [];
        foreach (($v['lines']??[]) as $l) { if ((float)($l['accepted']??0)>0 || (float)($l['rejected']??0)>0) $lines[]=['item_id'=>(int)$l['item_id'],'accepted'=>(float)($l['accepted']??0),'rejected'=>(float)($l['rejected']??0)]; }
        $receipt = $service->record($order, ['received_date'=>$v['received_date'],'supplier_challan_number'=>$v['supplier_challan_number']??null,'notes'=>$v['notes']??null,'lines'=>$lines]);
        $this->activities->addActivityForCurrentUser('purchase_order',(int)$order->getKey(),"Goods receipt {$receipt->receipt_number} recorded for purchase order {$order->order_number}.");
        return redirect()->route('tenant.purchase-orders.show',$order)->with('status',"Goods receipt {$receipt->receipt_number} recorded.");
    }
    public function closeLine(Request $request, int $purchaseOrder, int $item, PurchaseReceiptService $service): RedirectResponse
    {
        $order = PurchaseOrder::findOrFail($purchaseOrder);
        $service->closeLine($order,$item);
        $this->activities->addActivityForCurrentUser('purchase_order',(int)$order->getKey(),"Closed remaining quantity for an item on purchase order {$order->order_number}.");
        return redirect()->route('tenant.purchase-orders.show',$order)->with('status','Item closed. Remaining quantity will not be received.');
    }
}
