<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StorePlanRequest;
use App\Http\Requests\Admin\UpdatePlanRequest;
use App\Models\Plan;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Illuminate\View\View;

class PlanController extends Controller
{
    public function index(): View
    {
        Gate::authorize('viewAny', Plan::class);

        return view('admin.plans.index', [
            'plans' => Plan::query()
                ->withCount(['tenantSubscriptions', 'histories'])
                ->orderBy('sort_order')
                ->orderBy('name')
                ->get(),
        ]);
    }

    public function create(): View
    {
        Gate::authorize('create', Plan::class);

        return view('admin.plans.create', ['plan' => null]);
    }

    public function store(StorePlanRequest $request): RedirectResponse
    {
        $validated = $request->validated();
        $plan = Plan::create([
            ...$validated,
            'code' => $this->uniqueCode($validated['name']),
            'currency' => 'INR',
        ]);

        return redirect()->route('admin.plans.edit', $plan)->with('status', 'Plan created.');
    }

    public function edit(Plan $plan): View
    {
        Gate::authorize('view', $plan);

        return view('admin.plans.edit', compact('plan'));
    }

    public function update(UpdatePlanRequest $request, Plan $plan): RedirectResponse
    {
        $plan->update($request->validated());

        return redirect()->route('admin.plans.edit', $plan)->with('status', 'Plan updated.');
    }

    public function destroy(Plan $plan): RedirectResponse
    {
        Gate::authorize('delete', $plan);
        $plan->delete();

        return redirect()->route('admin.plans.index')->with('status', 'Plan deleted.');
    }

    private function uniqueCode(string $name): string
    {
        $base = substr(Str::slug($name), 0, 90);
        $base = $base === '' ? 'plan' : $base;
        $code = $base;
        $suffix = 2;

        while (Plan::query()->where('code', $code)->exists()) {
            $code = $base.'-'.$suffix;
            $suffix++;
        }

        return $code;
    }
}
