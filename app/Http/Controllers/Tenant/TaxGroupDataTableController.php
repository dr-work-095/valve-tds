<?php

namespace App\Http\Controllers\Tenant;

use App\Http\Controllers\Controller;
use App\Http\Requests\Tenant\TaxGroupDataTableRequest;
use App\Models\TaxGroup;
use Illuminate\Http\JsonResponse;

class TaxGroupDataTableController extends Controller
{
    private const COLUMNS = [
        0 => 'name',
        1 => 'code',
        2 => 'total_rate',
        3 => 'sort_order',
        4 => 'is_active',
    ];

    public function __invoke(TaxGroupDataTableRequest $request): JsonResponse
    {
        $validated = $request->validated();
        $query = TaxGroup::query()->with('components');
        $recordsTotal = (clone $query)->count();
        $search = trim((string) data_get($validated, 'search.value', ''));

        if ($search !== '') {
            $query->where(function ($query) use ($search): void {
                $query->where('name', 'like', '%'.$search.'%')
                    ->orWhere('code', 'like', '%'.$search.'%')
                    ->orWhere('description', 'like', '%'.$search.'%');
            });
        }

        $recordsFiltered = (clone $query)->count();
        $orderColumnIndex = (int) data_get($validated, 'order.0.column', 2);
        $orderDirection = (string) data_get($validated, 'order.0.dir', 'asc');
        $orderColumn = self::COLUMNS[$orderColumnIndex] ?? 'sort_order';

        $taxGroups = $query
            ->orderBy($orderColumn, $orderDirection)
            ->orderBy('sort_order')
            ->orderBy('id')
            ->skip((int) ($validated['start'] ?? 0))
            ->take((int) ($validated['length'] ?? 10))
            ->get();

        return response()->json([
            'draw' => (int) ($validated['draw'] ?? 0),
            'recordsTotal' => $recordsTotal,
            'recordsFiltered' => $recordsFiltered,
            'data' => $taxGroups->map(fn (TaxGroup $taxGroup): array => [
                'id' => $taxGroup->getKey(),
                'name' => $taxGroup->name,
                'code' => $taxGroup->code,
                'total_rate' => number_format((float) $taxGroup->total_rate, 2).'%',
                'intra_summary' => $taxGroup->formatComponentsSummary('intra_state') ?: '—',
                'inter_summary' => $taxGroup->formatComponentsSummary('inter_state') ?: '—',
                'is_default' => $taxGroup->is_default,
                'is_active' => $taxGroup->is_active,
                'edit_url' => route('tenant.tax-groups.edit', $taxGroup),
                'delete_url' => route('tenant.tax-groups.destroy', $taxGroup),
            ]),
        ]);
    }
}
