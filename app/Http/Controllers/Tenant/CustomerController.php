<?php

namespace App\Http\Controllers\Tenant;

use App\Http\Controllers\Controller;
use App\Http\Requests\Tenant\StoreCustomerRequest;
use App\Http\Requests\Tenant\UpdateCustomerRequest;
use App\Models\Customer;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class CustomerController extends Controller
{
    public function index(): View
    {
        return view('tenant.contacts.index', [
            'user' => Auth::guard('web')->user(),
            'tenant' => tenancy()->tenant,
        ]);
    }

    public function create(): View
    {
        return view('tenant.contacts.create', [
            'user' => Auth::guard('web')->user(),
            'tenant' => tenancy()->tenant,
        ]);
    }

    public function store(StoreCustomerRequest $request): RedirectResponse
    {
        Customer::create($request->validated());

        return redirect()->route('tenant.contacts.index')->with('status', 'Contact created.');
    }

    public function show(int $customer): View
    {
        $customer = Customer::findOrFail($customer);

        return view('tenant.contacts.show', [
            'customer' => $customer,
            'user' => Auth::guard('web')->user(),
            'tenant' => tenancy()->tenant,
        ]);
    }

    public function edit(int $customer): View
    {
        $customer = Customer::findOrFail($customer);

        return view('tenant.contacts.edit', [
            'customer' => $customer,
            'user' => Auth::guard('web')->user(),
            'tenant' => tenancy()->tenant,
        ]);
    }

    public function update(UpdateCustomerRequest $request, int $customer): RedirectResponse
    {
        $customer = Customer::findOrFail($customer);
        $customer->update($request->validated());

        return redirect()->route('tenant.contacts.show', $customer)->with('status', 'Contact updated.');
    }

    public function destroy(int $customer): RedirectResponse
    {
        $customer = Customer::findOrFail($customer);
        $customer->delete();

        return redirect()->route('tenant.contacts.index')->with('status', 'Contact deleted.');
    }
}
