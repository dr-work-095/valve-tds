<?php

namespace App\Http\Controllers\Tenant;

use App\Http\Controllers\Controller;
use App\Http\Requests\Tenant\StoreValveBomTemplateRequest;
use App\Http\Requests\Tenant\UpdateValveBomTemplateRequest;
use App\Models\ValveBomTemplate;
use App\Models\ValveModel;
use App\Support\UserActivityService;
use Illuminate\Http\RedirectResponse;

class ValveBomTemplateController extends Controller
{
    public function __construct(private UserActivityService $activities) {}

    public function index(int $valveModel): RedirectResponse
    {
        $model = ValveModel::findOrFail($valveModel);
        $this->activities->addActivityForCurrentUser(
            'valve_bom',
            (int) $model->getKey(),
            "Visited BOM rows for valve model {$model->name}.",
        );

        return redirect()->route('tenant.valve-models.edit', $model)->withFragment('bom');
    }

    public function store(StoreValveBomTemplateRequest $request, int $valveModel): RedirectResponse
    {
        $model = ValveModel::findOrFail($valveModel);
        $bom = ValveBomTemplate::create([...$request->validated(), 'valve_model_id' => $model->id]);
        $this->activities->addActivityForCurrentUser(
            'valve_bom',
            (int) $bom->getKey(),
            "BOM row created for valve model {$model->name}.",
        );

        return redirect()->route('tenant.valve-models.edit', $model)
            ->with('status', 'BOM row created.')
            ->withFragment('bom');
    }

    public function update(UpdateValveBomTemplateRequest $request, int $valveModel, int $bom): RedirectResponse
    {
        $model = ValveModel::findOrFail($valveModel);
        $bom = ValveBomTemplate::where('valve_model_id', $valveModel)->findOrFail($bom);
        $bom->update($request->validated());
        $this->activities->addActivityForCurrentUser(
            'valve_bom',
            (int) $bom->getKey(),
            "BOM row updated for valve model {$model->name}.",
        );

        return redirect()->route('tenant.valve-models.edit', $valveModel)
            ->with('status', 'BOM row updated.')
            ->withFragment('bom');
    }

    public function destroy(int $valveModel, int $bom): RedirectResponse
    {
        $model = ValveModel::findOrFail($valveModel);
        $bom = ValveBomTemplate::where('valve_model_id', $valveModel)->findOrFail($bom);
        $bom->delete();
        $this->activities->addActivityForCurrentUser(
            'valve_bom',
            (int) $bom->getKey(),
            "BOM row deleted from valve model {$model->name}.",
        );

        return redirect()->route('tenant.valve-models.edit', $valveModel)
            ->with('status', 'BOM row deleted.')
            ->withFragment('bom');
    }
}
