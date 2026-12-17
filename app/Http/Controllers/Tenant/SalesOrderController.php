<?php

namespace App\Http\Controllers\Tenant;

use App\Enums\SalesOrderStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Tenant\StoreSalesOrderRequest;
use App\Http\Requests\Tenant\UpdateSalesOrderRequest;
use App\Http\Requests\Tenant\UpdateSalesOrderStatusRequest;
use App\Models\Customer;
use App\Models\SalesDelivery;
use App\Models\SalesOrder;
use App\Models\SalesOrderPurchaseOrderReference;
use App\Models\State;
use App\Models\TaxGroup;
use App\Models\User;
use App\Models\ValveModel;
use App\Support\DeliveryReceivingSettings;
use App\Support\GstTaxCalculator;
use App\Support\SalesOrderManager;
use App\Support\UserActivityService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class SalesOrderController extends Controller
{
    public function __construct(private UserActivityService $activities) {}

    public function index(): View
    {
        $this->activities->addActivityForCurrentUser(
            'sales_order',
            null,
            'Visited sales orders list.',
        );

        return view('tenant.sales-orders.index', [
            'user' => Auth::guard('web')->user(),
            'tenant' => tenancy()->tenant,
        ]);
    }

    public function create(): View
    {
        $this->activities->addActivityForCurrentUser(
            'sales_order',
            null,
            'Opened create sales order page.',
        );

        return view('tenant.sales-orders.create', [
            ...$this->formData(),
            'salesOrder' => null,
        ]);
    }

    public function store(StoreSalesOrderRequest $request, SalesOrderManager $manager): RedirectResponse
    {
        $salesOrder = $manager->create($request->validated());
        $message = $salesOrder->status === 'approved'
            ? 'Sales order saved and approved.'
            : 'Sales order saved as draft.';
        $this->activities->addActivityForCurrentUser(
            'sales_order',
            (int) $salesOrder->getKey(),
            $salesOrder->status === 'approved'
                ? "Sales order {$salesOrder->order_number} created and approved."
                : "Sales order {$salesOrder->order_number} created in draft.",
        );

        return redirect()->route('tenant.sales-orders.show', $salesOrder)
            ->with('status', $message);
    }

    public function show(int $salesOrder): View
    {
        $salesOrder = SalesOrder::with(['items.taxes'])->findOrFail($salesOrder);
        $purchaseOrderReferences = SalesOrderPurchaseOrderReference::query()
            ->where('sales_order_id', $salesOrder->getKey())
            ->with(['purchaseOrder' => fn ($query) => $query->withTrashed()])
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->get();
        $statusActivities = $this->activities->retrieveActivities('sales_order', (int) $salesOrder->getKey(), limit: 25);
        $actorNames = User::on('central')
            ->whereIn('id', $statusActivities->pluck('user_id')->filter()->unique()->all())
            ->pluck('name', 'id');

        $this->activities->addActivityForCurrentUser(
            'sales_order',
            (int) $salesOrder->getKey(),
            "Viewed sales order {$salesOrder->order_number}.",
        );

        return view('tenant.sales-orders.show', [
            'salesOrder' => $salesOrder,
            'purchaseOrderReferences' => $purchaseOrderReferences,
            'statusActivities' => $statusActivities,
            'actorNames' => $actorNames,
            'deliveries' => SalesDelivery::with('items.salesOrderItem')->where('sales_order_id', $salesOrder->getKey())->orderByDesc('delivery_date')->orderByDesc('id')->get(),
            'deliverySettings' => DeliveryReceivingSettings::get(),
            'user' => Auth::guard('web')->user(),
            'tenant' => tenancy()->tenant,
        ]);
    }

    public function updateStatus(
        UpdateSalesOrderStatusRequest $request,
        int $salesOrder,
        SalesOrderManager $manager,
    ): RedirectResponse {
        $order = SalesOrder::findOrFail($salesOrder);
        $validated = $request->validated();
        $targetStatus = SalesOrderStatus::from($validated['status']);
        $note = trim((string) ($validated['status_note'] ?? ''));

        $result = $manager->transitionStatus($order, $targetStatus);
        $updatedOrder = $result['salesOrder'];
        $from = $result['from'];
        $to = $result['to'];

        $logMessage = "Sales order {$updatedOrder->order_number} status changed from {$from->label()} to {$to->label()}.";
        if ($note !== '') {
            $logMessage .= " Note: {$note}";
        }

        $this->activities->addActivityForCurrentUser(
            'sales_order',
            (int) $updatedOrder->getKey(),
            $logMessage,
        );

        return redirect()
            ->route('tenant.sales-orders.show', $updatedOrder)
            ->with('status', "Sales order status updated to {$to->label()}.");
    }

    public function edit(int $salesOrder): View
    {
        $salesOrder = SalesOrder::with('items.taxes')->findOrFail($salesOrder);
        $this->ensureDraft($salesOrder);
        $this->activities->addActivityForCurrentUser(
            'sales_order',
            (int) $salesOrder->getKey(),
            "Opened edit page for sales order {$salesOrder->order_number}.",
        );

        return view('tenant.sales-orders.edit', [
            ...$this->formData($salesOrder),
            'salesOrder' => $salesOrder,
        ]);
    }

    public function update(
        UpdateSalesOrderRequest $request,
        int $salesOrder,
        SalesOrderManager $manager,
    ): RedirectResponse {
        $salesOrder = SalesOrder::findOrFail($salesOrder);
        $this->ensureDraft($salesOrder);
        $manager->update($salesOrder, $request->validated());
        $salesOrder = $salesOrder->fresh();
        $message = $salesOrder->status === 'approved'
            ? 'Sales order saved and approved.'
            : 'Sales order saved as draft.';
        $this->activities->addActivityForCurrentUser(
            'sales_order',
            (int) $salesOrder->getKey(),
            $salesOrder->status === 'approved'
                ? "Sales order {$salesOrder->order_number} updated and approved."
                : "Sales order {$salesOrder->order_number} updated in draft.",
        );

        return redirect()->route('tenant.sales-orders.show', $salesOrder)
            ->with('status', $message);
    }

    public function destroy(int $salesOrder): RedirectResponse
    {
        $salesOrder = SalesOrder::findOrFail($salesOrder);
        $this->ensureDraft($salesOrder);
        $orderNumber = $salesOrder->order_number;
        $salesOrder->delete();
        $this->activities->addActivityForCurrentUser(
            'sales_order',
            (int) $salesOrder->getKey(),
            "Sales order {$orderNumber} deleted.",
        );

        return redirect()->route('tenant.sales-orders.index')
            ->with('status', 'Sales order deleted.');
    }

    public function pdf(int $salesOrder, GstTaxCalculator $taxCalculator): Response
    {
        $salesOrder = SalesOrder::with('items.taxes')->findOrFail($salesOrder);
        $company = (array) (DB::connection('tenant')->table('company_settings')->where('id', 1)->first() ?? []);
        $hsnSummary = $taxCalculator->buildHsnSummary($salesOrder->items);
        $pdf = Pdf::loadView('tenant.sales-orders.pdf', [
            'salesOrder' => $salesOrder,
            'company' => $company,
            'hsnSummary' => $hsnSummary,
        ])
            ->setPaper('a4', 'portrait')
            ->setOption('defaultFont', 'DejaVu Sans')
            ->setOption('isRemoteEnabled', false)
            ->setOption('isPhpEnabled', false);
        $filename = preg_replace('/[^A-Za-z0-9._-]+/', '-', $salesOrder->order_number) ?: 'sales-order';
        $this->activities->addActivityForCurrentUser(
            'sales_order',
            (int) $salesOrder->getKey(),
            "Downloaded PDF for sales order {$salesOrder->order_number}.",
        );

        return $pdf->stream($filename.'.pdf', [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'inline; filename="'.$filename.'.pdf"',
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'private, no-store, no-cache',
        ]);
    }

    private function formData(?SalesOrder $salesOrder = null): array
    {
        $companyStateCode = DB::connection('tenant')->table('company_settings')->where('id', 1)->value('state_code');
        $attachedTaxGroupIds = $salesOrder?->items->pluck('tax_group_id')->filter()->unique()->all() ?? [];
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

        return [
            'user' => Auth::guard('web')->user(),
            'tenant' => tenancy()->tenant,
            'companyStateCode' => $companyStateCode,
            'states' => State::activeOrdered()->get(['code', 'name']),
            'taxGroups' => $taxGroups,
            'defaultTaxGroupId' => $defaultTaxGroupId,
            'customers' => Customer::query()
                ->where('is_active', true)
                ->orderBy('name')
                ->get(['id', 'name', 'code', 'state_code', 'state_name', 'gstin']),
            'valveOptions' => ValveModel::query()
                ->where('is_active', true)
                ->with(['dimensions' => fn ($query) => $query
                    ->orderBy('size_dn')
                    ->orderBy('size_inch')
                    ->orderBy('pressure_class')])
                ->orderBy('name')
                ->get()
                ->flatMap(fn (ValveModel $model) => $model->dimensions->map(fn ($dimension): array => [
                    'value' => $model->getKey().':'.$dimension->getKey(),
                    'label' => implode(' — ', array_filter([
                        $model->name,
                        $dimension->size_dn,
                        $dimension->size_inch,
                        $dimension->pressure_class,
                        $dimension->end_connection,
                    ])),
                    'description' => implode(' / ', array_filter([
                        $model->name,
                        $dimension->size_dn,
                        $dimension->size_inch,
                        $dimension->pressure_class,
                        $dimension->end_connection,
                    ])),
                    'hsn_code' => $model->hsn_code,
                    'default_tax_group_id' => $model->default_tax_group_id,
                ]))
                ->values(),
        ];
    }

    private function ensureDraft(SalesOrder $salesOrder): void
    {
        abort_unless($salesOrder->status === 'draft', 403, 'Only draft sales orders can be changed.');
    }
}
