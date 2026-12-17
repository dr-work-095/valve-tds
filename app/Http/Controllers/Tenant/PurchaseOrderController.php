<?php

namespace App\Http\Controllers\Tenant;

use App\Http\Controllers\Controller;
use App\Http\Requests\Tenant\StorePurchaseOrderRequest;
use App\Http\Requests\Tenant\UpdatePurchaseOrderRequest;
use App\Models\Customer;
use App\Models\Material;
use App\Models\PurchaseOrder;
use App\Models\PurchaseOrderSalesOrderReference;
use App\Models\PurchaseReceipt;
use App\Models\State;
use App\Models\TaxGroup;
use App\Models\ValveModel;
use App\Support\DeliveryReceivingSettings;
use App\Support\GstTaxCalculator;
use App\Support\PurchaseOrderManager;
use App\Support\UserActivityService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class PurchaseOrderController extends Controller
{
    public function __construct(private UserActivityService $activities) {}

    public function index(): View
    {
        $this->activities->addActivityForCurrentUser(
            'purchase_order',
            null,
            'Visited purchase orders list.',
        );

        return view('tenant.purchase-orders.index', [
            'user' => Auth::guard('web')->user(),
            'tenant' => tenancy()->tenant,
        ]);
    }

    public function create(): View
    {
        $this->activities->addActivityForCurrentUser(
            'purchase_order',
            null,
            'Opened create purchase order page.',
        );

        return view('tenant.purchase-orders.create', [
            ...$this->formData(),
            'purchaseOrder' => null,
        ]);
    }

    public function store(StorePurchaseOrderRequest $request, PurchaseOrderManager $manager): RedirectResponse
    {
        $purchaseOrder = $manager->create($request->validated());
        $message = $purchaseOrder->status === 'approved'
            ? "Purchase order {$purchaseOrder->order_number} created and approved."
            : "Purchase order {$purchaseOrder->order_number} created in draft.";
        $this->activities->addActivityForCurrentUser(
            'purchase_order',
            (int) $purchaseOrder->getKey(),
            $message,
        );

        return redirect()->route('tenant.purchase-orders.show', $purchaseOrder)
            ->with('status', $purchaseOrder->status === 'approved' ? 'Purchase order saved and approved.' : 'Purchase order saved as draft.');
    }

    public function show(int $purchaseOrder): View
    {
        $purchaseOrder = PurchaseOrder::with('items.taxes')->findOrFail($purchaseOrder);
        $salesOrderReferences = PurchaseOrderSalesOrderReference::query()
            ->where('purchase_order_id', $purchaseOrder->getKey())
            ->with(['salesOrder' => fn ($query) => $query->withTrashed()])
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->get();
        $this->activities->addActivityForCurrentUser(
            'purchase_order',
            (int) $purchaseOrder->getKey(),
            "Viewed purchase order {$purchaseOrder->order_number}.",
        );

        return view('tenant.purchase-orders.show', [
            'purchaseOrder' => $purchaseOrder,
            'salesOrderReferences' => $salesOrderReferences,
            'receipts' => PurchaseReceipt::with('items.purchaseOrderItem')->where('purchase_order_id', $purchaseOrder->getKey())->orderByDesc('received_date')->orderByDesc('id')->get(),
            'deliverySettings' => DeliveryReceivingSettings::get(),
            'user' => Auth::guard('web')->user(),
            'tenant' => tenancy()->tenant,
        ]);
    }

    public function edit(int $purchaseOrder): View
    {
        $purchaseOrder = PurchaseOrder::with('items.taxes')->findOrFail($purchaseOrder);
        $this->ensureDraft($purchaseOrder);
        $this->activities->addActivityForCurrentUser(
            'purchase_order',
            (int) $purchaseOrder->getKey(),
            "Opened edit page for purchase order {$purchaseOrder->order_number}.",
        );

        return view('tenant.purchase-orders.edit', [
            ...$this->formData($purchaseOrder),
            'purchaseOrder' => $purchaseOrder,
        ]);
    }

    public function update(
        UpdatePurchaseOrderRequest $request,
        int $purchaseOrder,
        PurchaseOrderManager $manager,
    ): RedirectResponse {
        $purchaseOrder = PurchaseOrder::findOrFail($purchaseOrder);
        $this->ensureDraft($purchaseOrder);
        $manager->update($purchaseOrder, $request->validated());
        $purchaseOrder = $purchaseOrder->fresh();
        $message = $purchaseOrder->status === 'approved'
            ? "Purchase order {$purchaseOrder->order_number} updated and approved."
            : "Purchase order {$purchaseOrder->order_number} updated in draft.";
        $this->activities->addActivityForCurrentUser(
            'purchase_order',
            (int) $purchaseOrder->getKey(),
            $message,
        );

        return redirect()->route('tenant.purchase-orders.show', $purchaseOrder)
            ->with('status', $purchaseOrder->status === 'approved' ? 'Purchase order saved and approved.' : 'Purchase order saved as draft.');
    }

    public function destroy(int $purchaseOrder): RedirectResponse
    {
        $purchaseOrder = PurchaseOrder::findOrFail($purchaseOrder);
        $this->ensureDraft($purchaseOrder);
        $orderNumber = $purchaseOrder->order_number;
        $purchaseOrder->delete();
        $this->activities->addActivityForCurrentUser(
            'purchase_order',
            (int) $purchaseOrder->getKey(),
            "Purchase order {$orderNumber} deleted.",
        );

        return redirect()->route('tenant.purchase-orders.index')->with('status', 'Purchase order deleted.');
    }

    public function pdf(int $purchaseOrder, GstTaxCalculator $taxCalculator): Response
    {
        $purchaseOrder = PurchaseOrder::with('items.taxes')->findOrFail($purchaseOrder);
        $company = (array) (DB::connection('tenant')->table('company_settings')->where('id', 1)->first() ?? []);
        $hsnSummary = $taxCalculator->buildHsnSummary($purchaseOrder->items);
        $pdf = Pdf::loadView('tenant.purchase-orders.pdf', compact('purchaseOrder', 'company', 'hsnSummary'))
            ->setPaper('a4', 'portrait')
            ->setOption('defaultFont', 'DejaVu Sans')
            ->setOption('isRemoteEnabled', false)
            ->setOption('isPhpEnabled', false);
        $filename = preg_replace('/[^A-Za-z0-9._-]+/', '-', $purchaseOrder->order_number) ?: 'purchase-order';
        $this->activities->addActivityForCurrentUser(
            'purchase_order',
            (int) $purchaseOrder->getKey(),
            "Downloaded PDF for purchase order {$purchaseOrder->order_number}.",
        );

        return $pdf->stream($filename.'.pdf', [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'inline; filename="'.$filename.'.pdf"',
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'private, no-store, no-cache',
        ]);
    }

    private function formData(?PurchaseOrder $purchaseOrder = null): array
    {
        $companyStateCode = DB::connection('tenant')->table('company_settings')->where('id', 1)->value('state_code');
        $attachedTaxGroupIds = $purchaseOrder?->items->pluck('tax_group_id')->filter()->unique()->all() ?? [];
        $taxGroups = TaxGroup::query()
            ->with('components')
            ->where(function ($query) use ($attachedTaxGroupIds): void {
                $query->where('is_active', true);
                if ($attachedTaxGroupIds !== []) {
                    $query->orWhereIn('id', $attachedTaxGroupIds);
                }
            })
            ->orderBy('sort_order')
            ->orderBy('total_rate')
            ->orderBy('name')
            ->get();
        $defaultTaxGroupId = $taxGroups->firstWhere('is_default', true)?->getKey();

        $valves = ValveModel::query()
            ->where('is_active', true)
            ->with('dimensions')
            ->orderBy('name')
            ->get()
            ->flatMap(fn (ValveModel $model) => $model->dimensions->map(fn ($dimension): array => [
                'value' => 'valve:'.$model->id.':'.$dimension->id,
                'label' => implode(' — ', array_filter([$model->name, $dimension->size_dn, $dimension->size_inch, $dimension->pressure_class, $dimension->end_connection])),
                'description' => implode(' / ', array_filter([$model->name, $dimension->size_dn ?: $dimension->size_inch, $dimension->pressure_class, $dimension->end_connection])),
                'hsn_code' => $model->hsn_code,
                'default_tax_group_id' => $model->default_tax_group_id,
            ]));
        $materials = Material::query()->where('is_active', true)->orderBy('code')->get(['id', 'code', 'name', 'category', 'hsn_code', 'default_tax_group_id'])
            ->map(fn (Material $material): array => [
                'value' => 'material:'.$material->id,
                'label' => implode(' — ', array_filter([$material->code, $material->name, $material->category])),
                'description' => implode(' / ', array_filter([$material->code, $material->name])),
                'hsn_code' => $material->hsn_code,
                'default_tax_group_id' => $material->default_tax_group_id,
            ]);

        return [
            'user' => Auth::guard('web')->user(),
            'tenant' => tenancy()->tenant,
            'companyStateCode' => $companyStateCode,
            'states' => State::activeOrdered()->get(['code', 'name']),
            'taxGroups' => $taxGroups,
            'defaultTaxGroupId' => $defaultTaxGroupId,
            'suppliers' => Customer::query()->where('is_active', true)->orderBy('name')->get(['id', 'name', 'code', 'state_code', 'state_name', 'gstin'])
                ->map(fn (Customer $supplier): array => $supplier->only(['id', 'name', 'code', 'state_code', 'state_name', 'gstin']))->values()->all(),
            'itemOptions' => $valves->concat($materials)->values()->all(),
        ];
    }

    private function ensureDraft(PurchaseOrder $purchaseOrder): void
    {
        abort_unless($purchaseOrder->status === 'draft', 403, 'Only draft purchase orders can be changed.');
    }
}
