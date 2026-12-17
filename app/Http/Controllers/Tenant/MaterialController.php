<?php

namespace App\Http\Controllers\Tenant;

use App\Enums\Unit;
use App\Http\Controllers\Controller;
use App\Http\Requests\Tenant\StoreMaterialRequest;
use App\Http\Requests\Tenant\UpdateMaterialRequest;
use App\Models\Material;
use App\Models\TaxGroup;
use App\Models\ValveBomTemplate;
use App\Support\UserActivityService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class MaterialController extends Controller
{
    public function __construct(private UserActivityService $activities) {}

    public function index(): View
    {
        $this->activities->addActivityForCurrentUser(
            'material',
            null,
            'Visited materials list.',
        );

        return view('tenant.materials.index', [
            'user' => Auth::guard('web')->user(),
            'tenant' => tenancy()->tenant,
        ]);
    }

    public function create(): View
    {
        $this->activities->addActivityForCurrentUser(
            'material',
            null,
            'Opened create material page.',
        );

        return view('tenant.materials.create', [
            'user' => Auth::guard('web')->user(),
            'tenant' => tenancy()->tenant,
            'units' => Unit::cases(),
            'taxGroups' => TaxGroup::active()->get(['id', 'name', 'total_rate']),
        ]);
    }

    public function store(StoreMaterialRequest $request): RedirectResponse
    {
        $material = Material::create($request->validated());
        $this->activities->addActivityForCurrentUser(
            'material',
            (int) $material->getKey(),
            "Material {$material->name} created as ".($material->is_active ? 'active' : 'inactive').'.',
        );

        return redirect()->route('tenant.materials.index')->with('status', 'Material created.');
    }

    public function edit(int $material): View
    {
        $material = Material::findOrFail($material);
        $this->activities->addActivityForCurrentUser(
            'material',
            (int) $material->getKey(),
            "Opened edit page for material {$material->name}.",
        );

        return view('tenant.materials.edit', [
            'material' => $material,
            'user' => Auth::guard('web')->user(),
            'tenant' => tenancy()->tenant,
            'units' => Unit::cases(),
            'taxGroups' => TaxGroup::active()->get(['id', 'name', 'total_rate']),
        ]);
    }

    public function update(UpdateMaterialRequest $request, int $material): RedirectResponse
    {
        $material = Material::findOrFail($material);
        if (! $request->boolean('is_active')) {
            $referenced = ValveBomTemplate::where('standard_material_id', $material->id)->exists();
            if (! $referenced) {
                $referenced = ValveBomTemplate::query()
                    ->get()
                    ->contains(fn (ValveBomTemplate $bom): bool => in_array(
                        (int) $material->id,
                        array_map('intval', (array) $bom->optional_material_ids),
                        true,
                    ));
            }
            if ($referenced) {
                throw ValidationException::withMessages([
                    'is_active' => 'This material is referenced by a BOM template. It can only be deactivated after removing those references.',
                ]);
            }
        }
        $material->update($request->validated());
        $this->activities->addActivityForCurrentUser(
            'material',
            (int) $material->getKey(),
            "Material {$material->name} updated to ".($material->is_active ? 'active' : 'inactive').'.',
        );

        return redirect()->route('tenant.materials.index')->with('status', 'Material updated.');
    }
}
