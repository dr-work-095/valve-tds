<?php
namespace App\Http\Controllers\Tenant;
use App\Http\Controllers\Controller;
use App\Http\Requests\Tenant\StoreSalesDeliveryRequest;
use App\Models\SalesOrder;
use App\Support\SalesDeliveryService;
use App\Support\UserActivityService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
class SalesDeliveryController extends Controller
{
    public function __construct(private UserActivityService $activities) {}
    public function store(StoreSalesDeliveryRequest $request, int $salesOrder, SalesDeliveryService $service): RedirectResponse
    {
        $order = SalesOrder::findOrFail($salesOrder);
        $v = $request->validated();
        $lines = [];
        foreach (($v['lines']??[]) as $l) { if ((float)($l['quantity']??0)>0) $lines[]=['item_id'=>(int)$l['item_id'],'quantity'=>(float)$l['quantity']]; }
        $delivery = $service->record($order, ['delivery_date'=>$v['delivery_date'],'challan_number'=>$v['challan_number']??null,'transporter'=>$v['transporter']??null,'notes'=>$v['notes']??null,'lines'=>$lines]);
        $this->activities->addActivityForCurrentUser('sales_order',(int)$order->getKey(),"Delivery {$delivery->delivery_number} recorded for sales order {$order->order_number}.");
        return redirect()->route('tenant.sales-orders.show',$order)->with('status',"Delivery {$delivery->delivery_number} recorded. Quantities updated.");
    }
    public function closeLine(Request $request, int $salesOrder, int $item, SalesDeliveryService $service): RedirectResponse
    {
        $order = SalesOrder::findOrFail($salesOrder);
        $service->closeLine($order,$item);
        $this->activities->addActivityForCurrentUser('sales_order',(int)$order->getKey(),"Closed remaining quantity for an item on sales order {$order->order_number}.");
        return redirect()->route('tenant.sales-orders.show',$order)->with('status','Item closed. Remaining quantity will not be sent.');
    }
}
