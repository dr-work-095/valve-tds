<?php

namespace App\Http\Controllers\Tenant;

use App\Http\Controllers\Controller;
use App\Http\Requests\Tenant\StoreSalesOrderRequest;
use App\Http\Requests\Tenant\UpdateSalesOrderRequest;
use App\Models\Customer;
use App\Models\SalesOrder;
use App\Models\ValveModel;
use App\Support\SalesOrderManager;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class SalesOrderController extends Controller
{
    public function index(): View
    {
        return view('tenant.sales-orders.index', [
            'user' => Auth::guard('web')->user(),
            'tenant' => tenancy()->tenant,
        ]);
    }

    public function create(): View
    {
        return view('tenant.sales-orders.create', [
            ...$this->formData(),
            'salesOrder' => null,
        ]);
    }

    public function store(StoreSalesOrderRequest $request, SalesOrderManager $manager): RedirectResponse
    {
        $salesOrder = $manager->create($request->validated());

        return redirect()->route('tenant.sales-orders.show', $salesOrder)
            ->with('status', 'Sales order created.');
    }

    public function show(int $salesOrder): View
    {
        $salesOrder = SalesOrder::with(['items'])->findOrFail($salesOrder);

        return view('tenant.sales-orders.show', [
            'salesOrder' => $salesOrder,
            'user' => Auth::guard('web')->user(),
            'tenant' => tenancy()->tenant,
        ]);
    }

    public function edit(int $salesOrder): View
    {
        $salesOrder = SalesOrder::with('items')->findOrFail($salesOrder);
        $this->ensureDraft($salesOrder);

        return view('tenant.sales-orders.edit', [
            ...$this->formData(),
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

        return redirect()->route('tenant.sales-orders.show', $salesOrder)
            ->with('status', 'Sales order updated.');
    }

    public function destroy(int $salesOrder): RedirectResponse
    {
        $salesOrder = SalesOrder::findOrFail($salesOrder);
        $this->ensureDraft($salesOrder);
        $salesOrder->delete();

        return redirect()->route('tenant.sales-orders.index')
            ->with('status', 'Sales order deleted.');
    }

    private function formData(): array
    {
        return [
            'user' => Auth::guard('web')->user(),
            'tenant' => tenancy()->tenant,
            'customers' => Customer::query()
                ->where('is_active', true)
                ->orderBy('name')
                ->get(['id', 'name', 'code']),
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
                ]))
                ->values(),
        ];
    }

    private function ensureDraft(SalesOrder $salesOrder): void
    {
        abort_unless($salesOrder->status === 'draft', 403, 'Only draft sales orders can be changed.');
    }
}
