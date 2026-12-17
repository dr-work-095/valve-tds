<?php

namespace App\Http\Controllers\Tenant;

use App\Enums\TaxComponentScope;
use App\Http\Controllers\Controller;
use App\Http\Requests\Tenant\StoreTaxGroupRequest;
use App\Http\Requests\Tenant\UpdateTaxGroupRequest;
use App\Models\TaxGroup;
use App\Support\UserActivityService;
use Database\Seeders\TenantTaxGroupSeeder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class TaxGroupController extends Controller
{
    public function __construct(private UserActivityService $activities) {}

    public function index(): View
    {
        $this->activities->addActivityForCurrentUser(
            'tax_group',
            null,
            'Visited tax configuration list.',
        );

        return view('tenant.tax-groups.index', [
            'hasTaxGroups' => TaxGroup::withTrashed()->exists(),
            'user' => Auth::guard('web')->user(),
            'tenant' => tenancy()->tenant,
        ]);
    }

    public function create(): View
    {
        $this->activities->addActivityForCurrentUser(
            'tax_group',
            null,
            'Opened create tax group page.',
        );

        return view('tenant.tax-groups.create', [
            'scopes' => TaxComponentScope::cases(),
            'user' => Auth::guard('web')->user(),
            'tenant' => tenancy()->tenant,
        ]);
    }

    public function store(StoreTaxGroupRequest $request): RedirectResponse
    {
        $validated = $request->validated();
        $taxGroup = $this->persistTaxGroup(new TaxGroup, $validated);

        $this->activities->addActivityForCurrentUser(
            'tax_group',
            (int) $taxGroup->getKey(),
            "Tax group {$taxGroup->name} created ({$taxGroup->total_rate}%).",
        );

        return redirect()
            ->route('tenant.tax-groups.index')
            ->with('status', 'Tax group created.');
    }

    public function edit(int $taxGroup): View
    {
        $taxGroup = TaxGroup::with('components')->findOrFail($taxGroup);

        $this->activities->addActivityForCurrentUser(
            'tax_group',
            (int) $taxGroup->getKey(),
            "Opened edit page for tax group {$taxGroup->name}.",
        );

        return view('tenant.tax-groups.edit', [
            'taxGroup' => $taxGroup,
            'scopes' => TaxComponentScope::cases(),
            'user' => Auth::guard('web')->user(),
            'tenant' => tenancy()->tenant,
        ]);
    }

    public function update(UpdateTaxGroupRequest $request, int $taxGroup): RedirectResponse
    {
        $taxGroup = TaxGroup::findOrFail($taxGroup);
        $validated = $request->validated();
        $taxGroup = $this->persistTaxGroup($taxGroup, $validated);

        $this->activities->addActivityForCurrentUser(
            'tax_group',
            (int) $taxGroup->getKey(),
            "Tax group {$taxGroup->name} updated ({$taxGroup->total_rate}%).",
        );

        return redirect()
            ->route('tenant.tax-groups.index')
            ->with('status', 'Tax group updated.');
    }

    public function destroy(int $taxGroup): RedirectResponse
    {
        $taxGroup = TaxGroup::findOrFail($taxGroup);
        $name = $taxGroup->name;

        DB::connection('tenant')->transaction(function () use ($taxGroup): void {
            if ($taxGroup->is_default) {
                $taxGroup->update(['is_default' => false]);
            }

            $taxGroup->delete();
        });

        $this->activities->addActivityForCurrentUser(
            'tax_group',
            (int) $taxGroup->getKey(),
            "Tax group {$name} deleted.",
        );

        return redirect()
            ->route('tenant.tax-groups.index')
            ->with('status', 'Tax group deleted.');
    }

    public function seedDefaults(TenantTaxGroupSeeder $seeder): RedirectResponse
    {
        $created = $seeder->seedIfEmpty();

        if ($created > 0) {
            $this->activities->addActivityForCurrentUser(
                'tax_group',
                null,
                "Seeded {$created} standard Indian GST tax groups.",
            );

            return redirect()
                ->route('tenant.tax-groups.index')
                ->with('status', "Seeded {$created} standard Indian GST tax groups.");
        }

        return redirect()
            ->route('tenant.tax-groups.index')
            ->with('status', 'Tax groups are already configured.');
    }

    /**
     * Save or update a tax group and synchronize its components inside a transaction.
     *
     * @param  array<string, mixed>  $validated
     */
    private function persistTaxGroup(TaxGroup $taxGroup, array $validated): TaxGroup
    {
        return DB::connection('tenant')->transaction(function () use ($taxGroup, $validated): TaxGroup {
            $components = array_values((array) $validated['components']);
            $rateSummary = TaxGroup::summarizeComponentRates($components);
            $isDefault = (bool) $validated['is_default'];

            if ($isDefault) {
                TaxGroup::query()
                    ->when($taxGroup->exists, fn ($query) => $query->whereKeyNot($taxGroup->getKey()))
                    ->where('is_default', true)
                    ->update(['is_default' => false]);
            }

            $taxGroup->fill([
                'name' => $validated['name'],
                'code' => $validated['code'] ?? null,
                'description' => $validated['description'] ?? null,
                'total_rate' => $rateSummary['total'],
                'is_default' => $isDefault,
                'is_active' => (bool) $validated['is_active'],
                'sort_order' => (int) ($validated['sort_order'] ?? 0),
            ]);
            $taxGroup->save();

            $taxGroup->components()->delete();
            $taxGroup->components()->createMany(
                array_map(
                    static fn (array $component, int $index): array => [
                        'name' => $component['name'],
                        'code' => $component['code'] ?: strtoupper(preg_replace('/\s+/', '_', $component['name']) ?? $component['name']),
                        'rate' => $component['rate'],
                        'scope' => $component['scope'],
                        'sort_order' => (int) ($component['sort_order'] ?? ($index + 1)),
                    ],
                    $components,
                    array_keys($components),
                ),
            );

            return $taxGroup->fresh('components');
        });
    }
}
