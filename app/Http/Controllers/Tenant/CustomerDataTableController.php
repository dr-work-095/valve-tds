<?php

namespace App\Http\Controllers\Tenant;

use App\Http\Controllers\Controller;
use App\Http\Requests\Tenant\CustomerDataTableRequest;
use App\Models\Customer;
use Illuminate\Http\JsonResponse;

class CustomerDataTableController extends Controller
{
    private const COLUMNS = [
        0 => 'name',
        1 => 'code',
        2 => 'contact_name',
        3 => 'phone',
        4 => 'is_active',
    ];

    public function __invoke(CustomerDataTableRequest $request): JsonResponse
    {
        $validated = $request->validated();
        $query = Customer::query();
        $recordsTotal = (clone $query)->count();
        $search = trim((string) data_get($validated, 'search.value', ''));

        if ($search !== '') {
            $query->where(function ($query) use ($search): void {
                $query->where('name', 'like', '%'.$search.'%')
                    ->orWhere('code', 'like', '%'.$search.'%')
                    ->orWhere('contact_name', 'like', '%'.$search.'%')
                    ->orWhere('email', 'like', '%'.$search.'%')
                    ->orWhere('phone', 'like', '%'.$search.'%')
                    ->orWhere('gstin', 'like', '%'.$search.'%');
            });
        }

        $recordsFiltered = (clone $query)->count();
        $orderColumnIndex = (int) data_get($validated, 'order.0.column', 0);
        $orderDirection = (string) data_get($validated, 'order.0.dir', 'asc');
        $orderColumn = self::COLUMNS[$orderColumnIndex] ?? 'name';
        $customers = $query->orderBy($orderColumn, $orderDirection)
            ->orderBy('id')
            ->skip((int) ($validated['start'] ?? 0))
            ->take((int) ($validated['length'] ?? 10))
            ->get();

        return response()->json([
            'draw' => (int) ($validated['draw'] ?? 0),
            'recordsTotal' => $recordsTotal,
            'recordsFiltered' => $recordsFiltered,
            'data' => $customers->map(fn (Customer $customer): array => [
                'id' => $customer->getKey(),
                'name' => $customer->name,
                'code' => $customer->code,
                'contact_name' => $customer->contact_name,
                'email' => $customer->email,
                'phone' => $customer->phone,
                'is_active' => $customer->is_active,
                'view_url' => route('tenant.contacts.show', $customer),
                'edit_url' => route('tenant.contacts.edit', $customer),
            ]),
        ]);
    }
}
