<?php

namespace App\Http\Controllers\Tenant;

use App\Http\Controllers\Controller;
use App\Http\Requests\Tenant\UpdateCompanySettingsRequest;
use App\Models\State;
use App\Support\IndianGstHelper;
use App\Support\UserActivityService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class CompanySettingsController extends Controller
{
    public function __construct(private UserActivityService $activities) {}

    public function edit(): View
    {
        $settings = DB::connection('tenant')->table('company_settings')->where('id', 1)->first();
        $this->activities->addActivityForCurrentUser(
            'company_settings',
            null,
            'Visited company settings.',
        );

        return view('tenant.settings.edit', [
            'settings' => $settings,
            'states' => State::activeOrdered()->get(),
            'user' => Auth::guard('web')->user(),
            'tenant' => tenancy()->tenant,
        ]);
    }

    public function update(UpdateCompanySettingsRequest $request): RedirectResponse
    {
        $validated = $request->validated();
        $tenant = tenancy()->tenant;
        $logoPath = null;

        if ($request->hasFile('logo')) {
            $logoPath = $request->file('logo')->store(
                $tenant->tenant_uid.'/logos',
                'tenant_private',
            );
        }

        $existing = DB::connection('tenant')->table('company_settings')->where('id', 1)->first();

        if ($logoPath === null) {
            $logoPath = $existing?->logo_path;
        } elseif ($existing?->logo_path) {
            Storage::disk('tenant_private')->delete($existing->logo_path);
        }

        $statePair = IndianGstHelper::resolveStatePair($validated['state_code'] ?? null);

        DB::connection('tenant')->table('company_settings')->updateOrInsert(
            ['id' => 1],
            [
                'company_name' => $validated['company_name'],
                'address' => $validated['address'] ?? null,
                'tax_id_gst' => $validated['tax_id_gst'] ?? null,
                'state_code' => $statePair['state_code'],
                'state_name' => $statePair['state_name'],
                'logo_path' => $logoPath,
                'header_text' => $validated['header_text'] ?? null,
                'footer_text' => $validated['footer_text'] ?? null,
                'default_notes' => isset($validated['default_notes'])
                    ? json_encode(array_values($validated['default_notes']), JSON_THROW_ON_ERROR)
                    : null,
                'allow_over_delivery' => $request->boolean('allow_over_delivery'),
                'over_delivery_limit_percent' => $validated['over_delivery_limit_percent'] ?? 0,
                'updated_at' => now(),
            ],
        );
        $this->activities->addActivityForCurrentUser(
            'company_settings',
            null,
            'Company settings updated.',
        );

        return redirect()->route('tenant.settings.edit')->with('status', 'Company settings updated.');
    }
}
