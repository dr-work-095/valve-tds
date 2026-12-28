<?php

namespace App\Http\Controllers\Tenant;

use App\Http\Controllers\Controller;
use App\Http\Requests\Tenant\StoreCustomerRequest;
use App\Http\Requests\Tenant\UpdateCustomerRequest;
use App\Models\Customer;
use App\Models\State;
use App\Support\IndianGstHelper;
use App\Support\UserActivityService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class CustomerController extends Controller
{
    public function __construct(private UserActivityService $activities) {}

    public function index(): View
    {
        $this->activities->addActivityForCurrentUser(
            'customer',
            null,
            'Visited contacts list.',
        );

        return view('tenant.contacts.index', [
            'user' => Auth::guard('web')->user(),
            'tenant' => tenancy()->tenant,
        ]);
    }

    public function create(): View
    {
        $this->activities->addActivityForCurrentUser(
            'customer',
            null,
            'Opened create contact page.',
        );

        return view('tenant.contacts.create', [
            'states' => State::activeOrdered()->get(),
            'user' => Auth::guard('web')->user(),
            'tenant' => tenancy()->tenant,
        ]);
    }

    public function store(StoreCustomerRequest $request): RedirectResponse|JsonResponse
    {
        $validated = $request->validated();
        $customer = Customer::create([
            ...$validated,
            ...IndianGstHelper::resolveStatePair($validated['state_code'] ?? null),
        ]);
        $this->activities->addActivityForCurrentUser(
            'customer',
            (int) $customer->getKey(),
            "Contact {$customer->name} created.",
        );

        if ($request->expectsJson()) {
            return response()->json([
                'contact' => [
                    'id' => $customer->getKey(),
                    'name' => $customer->name,
                    'code' => $customer->code,
                    'gstin' => $customer->gstin,
                    'state_code' => $customer->state_code,
                    'state_name' => $customer->state_name,
                    'billing_address' => $customer->billing_address,
                    'shipping_address' => $customer->shipping_address,
                ],
            ], 201);
        }

        return redirect()->route('tenant.contacts.index')->with('status', 'Contact created.');
    }

    public function lookup(Request $request): JsonResponse
    {
        $search = trim((string) $request->query('q', ''));
        $limit = min(max((int) $request->query('limit', 20), 1), 50);

        $customers = Customer::query()
            ->where('is_active', true)
            ->where(function ($query) use ($search): void {
                if ($search === '') {
                    return;
                }

                $query->where('name', 'like', "%{$search}%")
                    ->orWhere('code', 'like', "%{$search}%")
                    ->orWhere('gstin', 'like', "%{$search}%");
            })
            ->orderBy('name')
            ->limit($limit)
            ->get([
                'id',
                'name',
                'code',
                'gstin',
                'state_code',
                'state_name',
                'billing_address',
                'shipping_address',
            ]);

        $results = $customers->map(function (Customer $customer): array {
            $label = $customer->name;
            if ($customer->code) {
                $label .= ' — '.$customer->code;
            }

            return [
                'value' => (string) $customer->getKey(),
                'text' => $label,
                'name' => $customer->name,
                'state_code' => $customer->state_code,
                'state_name' => $customer->state_name,
                'gstin' => $customer->gstin,
                'billing_address' => $customer->billing_address,
                'shipping_address' => $customer->shipping_address,
            ];
        })->values();

        return response()->json(['results' => $results]);
    }

    public function show(int $customer): View
    {
        $customer = Customer::findOrFail($customer);
        $salesOrderMetrics = $customer->salesOrders()
            ->selectRaw('COUNT(*) AS order_count, COALESCE(SUM(grand_total), 0) AS order_total')
            ->firstOrFail();
        $purchaseOrderMetrics = $customer->purchaseOrders()
            ->selectRaw('COUNT(*) AS order_count, COALESCE(SUM(grand_total), 0) AS order_total')
            ->firstOrFail();

        $this->activities->addActivityForCurrentUser(
            'customer',
            (int) $customer->getKey(),
            "Viewed contact {$customer->name}.",
        );

        return view('tenant.contacts.show', [
            'customer' => $customer,
            'salesOrderMetrics' => $salesOrderMetrics,
            'purchaseOrderMetrics' => $purchaseOrderMetrics,
            'user' => Auth::guard('web')->user(),
            'tenant' => tenancy()->tenant,
        ]);
    }

    public function edit(int $customer): View
    {
        $customer = Customer::findOrFail($customer);
        $this->activities->addActivityForCurrentUser(
            'customer',
            (int) $customer->getKey(),
            "Opened edit page for contact {$customer->name}.",
        );

        return view('tenant.contacts.edit', [
            'customer' => $customer,
            'states' => State::activeOrdered()->get(),
            'user' => Auth::guard('web')->user(),
            'tenant' => tenancy()->tenant,
        ]);
    }

    public function update(UpdateCustomerRequest $request, int $customer): RedirectResponse
    {
        $customer = Customer::findOrFail($customer);
        $validated = $request->validated();
        $customer->update([
            ...$validated,
            ...IndianGstHelper::resolveStatePair($validated['state_code'] ?? null),
        ]);
        $this->activities->addActivityForCurrentUser(
            'customer',
            (int) $customer->getKey(),
            "Contact {$customer->name} updated.",
        );

        return redirect()->route('tenant.contacts.show', $customer)->with('status', 'Contact updated.');
    }

    public function destroy(int $customer): RedirectResponse
    {
        $customer = Customer::findOrFail($customer);
        $name = $customer->name;
        $customer->delete();
        $this->activities->addActivityForCurrentUser(
            'customer',
            (int) $customer->getKey(),
            "Contact {$name} deleted.",
        );

        return redirect()->route('tenant.contacts.index')->with('status', 'Contact deleted.');
    }
}
