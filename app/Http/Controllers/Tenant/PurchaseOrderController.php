<?php

namespace App\Http\Controllers\Tenant;

use App\Http\Controllers\Controller;
use App\Http\Requests\Tenant\StorePurchaseOrderRequest;
use App\Http\Requests\Tenant\UpdatePurchaseOrderRequest;
use App\Models\Customer;
use App\Models\Material;
use App\Models\PurchaseOrder;
use App\Models\ValveModel;
use App\Support\PurchaseOrderManager;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class PurchaseOrderController extends Controller
{
    public function index(): View
    {
        return view('tenant.purchase-orders.index', [
            'user' => Auth::guard('web')->user(),
            'tenant' => tenancy()->tenant,
        ]);
    }

    public function create(): View
    {
        return view('tenant.purchase-orders.create', [
            ...$this->formData(),
            'purchaseOrder' => null,
        ]);
    }

    public function store(StorePurchaseOrderRequest $request, PurchaseOrderManager $manager): RedirectResponse
    {
        $purchaseOrder = $manager->create($request->validated());

        return redirect()->route('tenant.purchase-orders.show', $purchaseOrder)
            ->with('status', $purchaseOrder->status === 'approved' ? 'Purchase order saved and approved.' : 'Purchase order saved as draft.');
    }

    public function show(int $purchaseOrder): View
    {
        $purchaseOrder = PurchaseOrder::with('items')->findOrFail($purchaseOrder);

        return view('tenant.purchase-orders.show', [
            'purchaseOrder' => $purchaseOrder,
            'user' => Auth::guard('web')->user(),
            'tenant' => tenancy()->tenant,
        ]);
    }

    public function edit(int $purchaseOrder): View
    {
        $purchaseOrder = PurchaseOrder::with('items')->findOrFail($purchaseOrder);
        $this->ensureDraft($purchaseOrder);

        return view('tenant.purchase-orders.edit', [
            ...$this->formData(),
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

        return redirect()->route('tenant.purchase-orders.show', $purchaseOrder)
            ->with('status', $purchaseOrder->fresh()->status === 'approved' ? 'Purchase order saved and approved.' : 'Purchase order saved as draft.');
    }

    public function destroy(int $purchaseOrder): RedirectResponse
    {
        $purchaseOrder = PurchaseOrder::findOrFail($purchaseOrder);
        $this->ensureDraft($purchaseOrder);
        $purchaseOrder->delete();

        return redirect()->route('tenant.purchase-orders.index')->with('status', 'Purchase order deleted.');
    }

    public function pdf(int $purchaseOrder): Response
    {
        $purchaseOrder = PurchaseOrder::with('items')->findOrFail($purchaseOrder);
        $company = (array) (DB::connection('tenant')->table('company_settings')->where('id', 1)->first() ?? []);
        $pdf = Pdf::loadView('tenant.purchase-orders.pdf', compact('purchaseOrder', 'company'))
            ->setPaper('a4', 'portrait')
            ->setOption('defaultFont', 'DejaVu Sans')
            ->setOption('isRemoteEnabled', false)
            ->setOption('isPhpEnabled', false);
        $filename = preg_replace('/[^A-Za-z0-9._-]+/', '-', $purchaseOrder->order_number) ?: 'purchase-order';

        return $pdf->stream($filename.'.pdf', [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'inline; filename="'.$filename.'.pdf"',
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'private, no-store, no-cache',
        ]);
    }

    private function formData(): array
    {
        $valves = ValveModel::query()
            ->where('is_active', true)
            ->with('dimensions')
            ->orderBy('name')
            ->get()
            ->flatMap(fn (ValveModel $model) => $model->dimensions->map(fn ($dimension): array => [
                'value' => 'valve:'.$model->id.':'.$dimension->id,
                'label' => implode(' — ', array_filter([$model->name, $dimension->size_dn, $dimension->size_inch, $dimension->pressure_class, $dimension->end_connection])),
                'description' => implode(' / ', array_filter([$model->name, $dimension->size_dn ?: $dimension->size_inch, $dimension->pressure_class, $dimension->end_connection])),
            ]));
        $materials = Material::query()->where('is_active', true)->orderBy('code')->get(['id', 'code', 'name', 'category'])
            ->map(fn (Material $material): array => [
                'value' => 'material:'.$material->id,
                'label' => implode(' — ', array_filter([$material->code, $material->name, $material->category])),
                'description' => implode(' / ', array_filter([$material->code, $material->name])),
            ]);

        return [
            'user' => Auth::guard('web')->user(),
            'tenant' => tenancy()->tenant,
            'suppliers' => Customer::query()->where('is_active', true)->orderBy('name')->get(['id', 'name', 'code'])
                ->map(fn (Customer $supplier): array => $supplier->only(['id', 'name', 'code']))->values()->all(),
            'itemOptions' => $valves->concat($materials)->values()->all(),
        ];
    }

    private function ensureDraft(PurchaseOrder $purchaseOrder): void
    {
        abort_unless($purchaseOrder->status === 'draft', 403, 'Only draft purchase orders can be changed.');
    }
}
