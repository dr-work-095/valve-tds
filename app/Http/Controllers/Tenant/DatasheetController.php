<?php

namespace App\Http\Controllers\Tenant;

use App\Enums\DatasheetAccessory;
use App\Enums\DatasheetCompliance;
use App\Enums\FireSafeTestStandard;
use App\Enums\ValveCategory;
use App\Enums\ValveType;
use App\Http\Controllers\Controller;
use App\Http\Requests\Tenant\PrepareGeneratedDatasheetRequest;
use App\Http\Requests\Tenant\PreviewGeneratedDatasheetRequest;
use App\Http\Requests\Tenant\StoreGeneratedDatasheetRequest;
use App\Jobs\GenerateDatasheetPdfJob;
use App\Models\Customer;
use App\Models\GeneratedDatasheet;
use App\Models\Material;
use App\Models\State;
use App\Models\ValveDimension;
use App\Models\ValveModel;
use App\Support\DatasheetSnapshotBuilder;
use App\Support\TenantPlanLimits;
use App\Support\UserActivityService;
use App\Support\ValveModelReadiness;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class DatasheetController extends Controller
{
    public function __construct(private UserActivityService $activities) {}

    public function index(): View
    {
        $this->activities->addActivityForCurrentUser(
            'datasheet',
            null,
            'Visited datasheets list.',
        );

        return view('tenant.datasheets.index', [
            'user' => Auth::guard('web')->user(),
            'tenant' => tenancy()->tenant,
        ]);
    }

    public function create(): View
    {
        $this->activities->addActivityForCurrentUser(
            'datasheet',
            null,
            'Opened create datasheet page.',
        );

        return view('tenant.datasheets.create', [
            'user' => Auth::guard('web')->user(),
            'tenant' => tenancy()->tenant,
            'customers' => Customer::query()
                ->where('is_active', true)
                ->orderBy('name')
                ->get(['id', 'name', 'code', 'gstin', 'state_code', 'state_name', 'billing_address', 'shipping_address']),
            'states' => State::activeOrdered()->get(),
            'models' => (new ValveModelReadiness)->selectableQuery()
                ->orderBy('name')
                ->get()
                ->map(fn (ValveModel $model): array => [
                    'id' => $model->id,
                    'name' => $model->name,
                    'valve_category' => (string) $model->valve_category,
                    'valve_type' => (string) $model->valve_type,
                ]),
        ]);
    }

    public function prepare(PrepareGeneratedDatasheetRequest $request): RedirectResponse
    {
        $draft = (string) Str::uuid();
        session()->put('tenant_datasheet_drafts.'.$draft, $request->validated());
        $this->activities->addActivityForCurrentUser(
            'datasheet',
            null,
            'Opened datasheet setup for valve model '.(int) $request->validated()['valve_model_id'].'.',
        );

        return redirect()->route('tenant.datasheets.editor', $draft);
    }

    public function editor(string $draft, DatasheetSnapshotBuilder $snapshotBuilder): View
    {
        $selection = session()->get('tenant_datasheet_drafts.'.$draft);
        abort_unless(is_array($selection), 404);
        $this->activities->addActivityForCurrentUser(
            'datasheet',
            null,
            'Visited datasheet editor.',
        );

        $model = (new ValveModelReadiness)
            ->selectableQuery()
            ->findOrFail($selection['valve_model_id']);
        $dimension = $model->dimensions()->find($selection['dimension_id']);
        abort_unless($dimension, 404);

        $preloadSource = GeneratedDatasheet::query()
            ->where('valve_model_id', $model->id)
            ->where('status', 'generated')
            ->where('selected_specs->dimension->id', $dimension->getKey())
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->first(['document_number', 'revision', 'selected_specs']);
        $preloadSnapshot = $preloadSource?->selected_specs ?? [];
        $preloadedBomRows = [];
        foreach ((array) ($preloadSnapshot['bom'] ?? []) as $preloadedBomRow) {
            if (is_array($preloadedBomRow) && array_key_exists('part_number', $preloadedBomRow)) {
                $preloadedBomRows[(string) $preloadedBomRow['part_number']] = $preloadedBomRow;
            }
        }

        $editorSelection = $selection;
        if (! empty($editorSelection['customer_id'])) {
            $customer = Customer::query()
                ->whereKey((int) $editorSelection['customer_id'])
                ->where('is_active', true)
                ->whereNull('deleted_at')
                ->first();

            if ($customer) {
                $editorSelection['client'] = [
                    'id' => $customer->getKey(),
                    'name' => $customer->name,
                    'code' => $customer->code,
                    'gstin' => $customer->gstin,
                    'state_code' => $customer->state_code,
                    'state_name' => $customer->state_name,
                    'billing_address' => $customer->billing_address,
                    'shipping_address' => $customer->shipping_address,
                ];
            }
        }

        $bomMaterials = [];
        $bomTemplates = $model->bomTemplates()
            ->with('standardMaterial')
            ->orderBy('part_number')
            ->get();

        foreach ($bomTemplates as $bomTemplate) {
            $allowedMaterialIds = array_map('intval', array_merge(
                [$bomTemplate->standard_material_id],
                (array) $bomTemplate->optional_material_ids,
            ));
            $allowedMaterials = Material::query()
                ->where('is_active', true)
                ->whereIn('id', $allowedMaterialIds)
                ->orderBy('code')
                ->get();
            $defaultMaterial = $allowedMaterials->firstWhere('id', (int) $bomTemplate->standard_material_id)
                ?? $allowedMaterials->first();
            $preloadedBomRow = $preloadedBomRows[(string) $bomTemplate->part_number] ?? [];
            $preloadedMaterial = filled($preloadedBomRow['material_code'] ?? null)
                ? $allowedMaterials->firstWhere('code', $preloadedBomRow['material_code'])
                : null;
            $material = $preloadedMaterial ?? $defaultMaterial;

            if (! $material) {
                throw ValidationException::withMessages([
                    'valve_model_id' => "BOM part {$bomTemplate->part_number} has no active allowed material.",
                ]);
            }

            $bomMaterials[] = [
                'bom_template_id' => (int) $bomTemplate->id,
                'material_id' => (int) $material->id,
            ];
        }

        $company = (array) (DB::connection('tenant')->table('company_settings')->where('id', 1)->first() ?? []);
        $defaultNotes = json_decode((string) ($company['default_notes'] ?? '[]'), true);
        $notes = implode("\n", array_filter((array) $defaultNotes, 'is_string'));
        $datasheetFields = [
            'document_status' => $preloadSource ? '' : 'Issued for Inquiry',
            'identification' => [],
            'process_conditions' => [
                'flow_rate' => ['units' => 'm³/h'],
                'inlet_pressure' => ['units' => 'bar(g)'],
                'outlet_pressure' => ['units' => 'bar(g)'],
                'operating_temperature' => ['units' => '°C'],
                'density' => ['units' => 'kg/m³'],
                'specific_gravity' => [],
                'molecular_weight' => ['units' => 'g/mol'],
                'viscosity' => ['units' => 'cP'],
                'vapor_pressure' => ['units' => 'bar(a)'],
            ],
            'mechanical' => [],
            'control_performance' => [],
            'actuation' => [],
            'testing_compliance' => [
                'shell_test_standard' => $model->testing_standard,
                'seat_test_standard' => $model->testing_standard,
                'seat_leakage_class' => $model->seat_leakage_class,
            ],
            'quality_planning' => [],
            'revision' => [
                'description' => $preloadSource ? '' : 'Issued for Design / Inquiry',
            ],
        ];
        $snapshot = $snapshotBuilder->build(
            $model,
            $dimension,
            $bomMaterials,
            $company,
            [
                ...$editorSelection,
                'bom_materials' => $bomMaterials,
                'notes' => $preloadSource ? '' : $notes,
                'datasheet_fields' => $datasheetFields,
            ],
        );

        if ($preloadSource) {
            $snapshot = $this->preloadEngineeringValues($snapshot, $preloadSnapshot);
        }

        return view('tenant.datasheets.editor', [
            'user' => Auth::guard('web')->user(),
            'tenant' => tenancy()->tenant,
            'draft' => $draft,
            'selection' => $editorSelection,
            'snapshot' => $snapshot,
            'bomSelections' => $bomMaterials,
            'preloadSource' => $preloadSource ? [
                'document_number' => $preloadSource->document_number,
                'revision' => $preloadSource->revision,
            ] : null,
            'accessories' => DatasheetAccessory::cases(),
            'complianceOptions' => DatasheetCompliance::cases(),
            'fireSafeTestStandards' => FireSafeTestStandard::cases(),
            'valveCategories' => ValveCategory::cases(),
            'valveTypes' => ValveType::cases(),
            'revisionDate' => $preloadSource ? '' : now()->toDateString(),
        ]);
    }

    public function preview(
        string $draft,
        PreviewGeneratedDatasheetRequest $request,
        DatasheetSnapshotBuilder $snapshotBuilder,
    ): View {
        $selection = session()->get('tenant_datasheet_drafts.'.$draft);
        abort_unless(is_array($selection), 404);

        $validated = $request->validated();
        $snapshot = $this->buildSnapshot($validated, $snapshotBuilder);
        $datasheet = new GeneratedDatasheet;
        $datasheet->document_number = filled($validated['document_number'] ?? null)
            ? trim($validated['document_number'])
            : 'PREVIEW';
        $datasheet->revision = $validated['document_revision'] ?? null;
        $datasheet->client_name = $validated['client_name'] ?? null;
        $this->activities->addActivityForCurrentUser(
            'datasheet',
            null,
            'Previewed datasheet draft.',
        );

        return view('tenant.datasheets.pdf', [
            'datasheet' => $datasheet,
            'snapshot' => $snapshot,
        ]);
    }

    public function backToSetup(string $draft): RedirectResponse
    {
        $selection = session()->get('tenant_datasheet_drafts.'.$draft);
        abort_unless(is_array($selection), 404);
        $this->activities->addActivityForCurrentUser(
            'datasheet',
            null,
            'Returned from datasheet editor to setup.',
        );

        session()->forget('tenant_datasheet_drafts.'.$draft);

        return redirect()->route('tenant.datasheets.create')->withInput($selection);
    }

    public function modelsLookup(): JsonResponse
    {
        $models = (new ValveModelReadiness)->selectableQuery()
            ->orderBy('name')
            ->get(['id', 'name', 'valve_category', 'valve_type']);

        return response()->json(['data' => $models]);
    }

    public function modelLookup(int $valveModel): JsonResponse
    {
        $model = (new ValveModelReadiness)->selectableQuery()->findOrFail($valveModel);

        return response()->json([
            'model' => $model->only(['id', 'name', 'valve_category', 'valve_type', 'design_standard', 'testing_standard']),
            'dimensions' => $model->dimensions()->orderBy('size_inch')->orderBy('pressure_class')->get(),
            'bom' => $model->bomTemplates()->with('standardMaterial')->orderBy('part_number')->get(),
        ]);
    }

    public function store(
        StoreGeneratedDatasheetRequest $request,
        TenantPlanLimits $planLimits,
        DatasheetSnapshotBuilder $snapshotBuilder,
    ): RedirectResponse {
        $tenant = tenancy()->tenant;
        $validated = $request->validated();
        $snapshot = $this->buildSnapshot($validated, $snapshotBuilder);

        $datasheet = DB::connection('tenant')->transaction(function () use (
            $tenant,
            $planLimits,
            $validated,
            $snapshot,
        ): GeneratedDatasheet {
            $monthLimit = $planLimits->limit($tenant, 'monthly_pdfs');
            if ($monthLimit !== null) {
                $monthStart = now()->startOfMonth();
                $monthCount = GeneratedDatasheet::where('created_at', '>=', $monthStart)->lockForUpdate()->count();
                if ($monthCount >= $monthLimit) {
                    throw ValidationException::withMessages([
                        'monthly_pdfs' => "The tenant limit of {$monthLimit} datasheets per month has been reached.",
                    ]);
                }
            }

            $documentNumber = trim((string) ($validated['document_number'] ?? ''));
            if ($documentNumber === '') {
                $documentNumber = 'TDS-'.now()->format('Y-m').'-'.str_pad((string) (GeneratedDatasheet::count() + 1), 4, '0', STR_PAD_LEFT);
            }

            $datasheet = $this->createWithUniqueDocumentRevision([
                'created_by_user_id' => (int) Auth::guard('web')->id(),
                'valve_model_id' => (int) $validated['valve_model_id'],
                'customer_id' => isset($validated['customer_id']) ? (int) $validated['customer_id'] : null,
                'client_name' => $validated['client_name'],
                'project_reference' => $validated['project_reference'] ?? null,
                'selected_specs' => $snapshot,
                'status' => 'queued',
            ], $documentNumber, $validated['document_revision']);

            GenerateDatasheetPdfJob::dispatch(
                (int) $tenant->getKey(),
                (int) $datasheet->id,
            );

            return $datasheet;
        });

        if ($request->filled('draft_id')) {
            session()->forget('tenant_datasheet_drafts.'.$request->input('draft_id'));
        }
        $this->activities->addActivityForCurrentUser(
            'datasheet',
            (int) $datasheet->getKey(),
            "Datasheet {$datasheet->document_number} {$datasheet->revision} created and queued.",
        );

        return redirect()->route('tenant.datasheets.index')->with('status', 'Datasheet created.');
    }

    public function revision(int $datasheet, TenantPlanLimits $planLimits): RedirectResponse
    {
        $tenant = tenancy()->tenant;
        $source = GeneratedDatasheet::findOrFail($datasheet);
        if ($source->status !== 'generated') {
            throw ValidationException::withMessages([
                'status' => 'A revision can only be created from a generated datasheet.',
            ]);
        }
        $monthLimit = $planLimits->limit($tenant, 'monthly_pdfs');

        $revision = DB::connection('tenant')->transaction(function () use ($source, $monthLimit): GeneratedDatasheet {
            $locked = GeneratedDatasheet::whereKey($source->id)->lockForUpdate()->firstOrFail();
            if ($monthLimit !== null) {
                $monthCount = GeneratedDatasheet::where('created_at', '>=', now()->startOfMonth())->lockForUpdate()->count();
                if ($monthCount >= $monthLimit) {
                    throw ValidationException::withMessages([
                        'monthly_pdfs' => "The tenant limit of {$monthLimit} datasheets per month has been reached.",
                    ]);
                }
            }

            $rootId = $locked->parent_datasheet_id ?? $locked->id;
            $latest = GeneratedDatasheet::where('document_number', $locked->document_number)
                ->where(function ($query) use ($rootId): void {
                    $query->where('id', $rootId)->orWhere('parent_datasheet_id', $rootId);
                })
                ->lockForUpdate()
                ->get();

            $nextRevision = 1 + $latest
                ->map(fn (GeneratedDatasheet $row): int => (int) filter_var($row->revision, FILTER_SANITIZE_NUMBER_INT))
                ->max();

            return $this->createWithUniqueRevision([
                ...$locked->only([
                    'created_by_user_id',
                    'valve_model_id',
                    'customer_id',
                    'document_number',
                    'parent_datasheet_id',
                    'client_name',
                    'project_reference',
                    'selected_specs',
                ]),
                'parent_datasheet_id' => $rootId,
                'status' => 'queued',
            ], $nextRevision);
        });

        GenerateDatasheetPdfJob::dispatch(
            (int) $tenant->getKey(),
            (int) $revision->id,
        );
        $this->activities->addActivityForCurrentUser(
            'datasheet',
            (int) $revision->getKey(),
            "Revision {$revision->revision} created for datasheet {$revision->document_number} and queued.",
        );

        return redirect()->route('tenant.datasheets.index')->with('status', 'Revision '.$revision->revision.' created.');
    }

    public function download(int $datasheet): BinaryFileResponse
    {
        $datasheet = GeneratedDatasheet::findOrFail($datasheet);
        if ($datasheet->status !== 'generated' || ! $datasheet->pdf_path) {
            abort(404);
        }

        $tenantUid = (string) tenancy()->tenant->tenant_uid;
        $expectedPrefix = $tenantUid.'/datasheets/';
        if (! str_starts_with($datasheet->pdf_path, $expectedPrefix)) {
            abort(404);
        }
        if (! Storage::disk('tenant_private')->exists($datasheet->pdf_path)) {
            abort(404);
        }

        $absolutePath = Storage::disk('tenant_private')->path($datasheet->pdf_path);
        $this->activities->addActivityForCurrentUser(
            'datasheet',
            (int) $datasheet->getKey(),
            "Downloaded PDF for datasheet {$datasheet->document_number} {$datasheet->revision}.",
        );

        return response()->download($absolutePath, basename($datasheet->pdf_path), [
            'Content-Type' => 'application/pdf',
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'private, no-store, no-cache',
        ]);
    }

    public function retry(int $datasheet): RedirectResponse
    {
        $datasheet = GeneratedDatasheet::findOrFail($datasheet);
        if ($datasheet->status !== 'failed') {
            return back()->withErrors(['status' => 'Only failed datasheets can be retried.']);
        }

        $datasheet->update([
            'status' => 'queued',
            'pdf_path' => null,
        ]);
        GenerateDatasheetPdfJob::dispatch(
            (int) tenancy()->tenant->getKey(),
            (int) $datasheet->id,
        );
        $this->activities->addActivityForCurrentUser(
            'datasheet',
            (int) $datasheet->getKey(),
            "PDF generation retried for datasheet {$datasheet->document_number} {$datasheet->revision}.",
        );

        return redirect()->route('tenant.datasheets.index')->with('status', 'PDF generation retry queued.');
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    private function createWithUniqueDocumentRevision(
        array $attributes,
        string $documentNumber,
        string $revision,
    ): GeneratedDatasheet {
        $candidate = $documentNumber;
        $suffix = 1;

        while (true) {
            try {
                return DB::connection('tenant')->transaction(function () use ($attributes, $candidate, $revision): GeneratedDatasheet {
                    return GeneratedDatasheet::create([
                        ...$attributes,
                        'document_number' => $candidate,
                        'revision' => $revision,
                    ]);
                });
            } catch (UniqueConstraintViolationException $exception) {
                $isDocumentRevisionCollision = in_array('document_number', $exception->columns, true)
                    || in_array('revision', $exception->columns, true)
                    || str_contains(strtolower((string) $exception->index), 'document_revision')
                    || str_contains(strtolower($exception->getMessage()), 'generated_datasheets_document_revision_unique')
                    || str_contains(strtolower($exception->getMessage()), 'document_number')
                    || str_contains(strtolower($exception->getMessage()), 'revision');

                if (! $isDocumentRevisionCollision) {
                    throw $exception;
                }

                $candidate = $documentNumber.'-'.$suffix;
                $suffix++;
            }
        }
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    private function createWithUniqueRevision(array $attributes, int $revisionNumber): GeneratedDatasheet
    {
        while (true) {
            $revision = 'Rev '.$revisionNumber;

            try {
                return DB::connection('tenant')->transaction(function () use ($attributes, $revision): GeneratedDatasheet {
                    return GeneratedDatasheet::create([
                        ...$attributes,
                        'revision' => $revision,
                    ]);
                });
            } catch (UniqueConstraintViolationException $exception) {
                $isDocumentRevisionCollision = in_array('document_number', $exception->columns, true)
                    || in_array('revision', $exception->columns, true)
                    || str_contains(strtolower((string) $exception->index), 'document_revision')
                    || str_contains(strtolower($exception->getMessage()), 'generated_datasheets_document_revision_unique')
                    || str_contains(strtolower($exception->getMessage()), 'document_number')
                    || str_contains(strtolower($exception->getMessage()), 'revision');

                if (! $isDocumentRevisionCollision) {
                    throw $exception;
                }

                $revisionNumber++;
            }
        }
    }

    private function buildSnapshot(array $validated, DatasheetSnapshotBuilder $snapshotBuilder): array
    {
        $model = ValveModel::findOrFail($validated['valve_model_id']);
        $dimension = ValveDimension::find($validated['dimension_id']);
        if (! $dimension || $dimension->valve_model_id !== $model->id) {
            throw ValidationException::withMessages([
                'dimension_id' => 'The selected dimension does not belong to the valve model.',
            ]);
        }
        $company = (array) (DB::connection('tenant')->table('company_settings')->where('id', 1)->first() ?? []);
        $input = $validated;
        $input['client_name'] = $validated['client_name'] ?? null;

        if (! empty($validated['customer_id'])) {
            $customer = Customer::query()
                ->whereKey((int) $validated['customer_id'])
                ->where('is_active', true)
                ->whereNull('deleted_at')
                ->first();

            if ($customer) {
                $input['client'] = [
                    'id' => $customer->getKey(),
                    'name' => $customer->name,
                    'code' => $customer->code,
                    'gstin' => $customer->gstin,
                    'state_code' => $customer->state_code,
                    'state_name' => $customer->state_name,
                    'billing_address' => $customer->billing_address,
                    'shipping_address' => $customer->shipping_address,
                ];
            }
        }

        return $snapshotBuilder->build(
            $model,
            $dimension,
            $validated['bom_materials'],
            $company,
            $input,
        );
    }

    private function preloadEngineeringValues(array $snapshot, array $sourceSnapshot): array
    {
        $editableFields = [
            'model' => [
                'name',
                'valve_category',
                'valve_type',
                'design_standard',
                'testing_standard',
                'face_to_face_standard',
                'end_connection_standard',
                'flange_facing_finish',
                'bonnet_cover_type',
                'bore_port_configuration',
                'flow_characteristic',
                'seat_leakage_class',
            ],
            'dimension' => [
                'size_inch',
                'size_dn',
                'pressure_class',
                'end_connection',
                'face_to_face_mm',
                'end_to_end_mm',
                'flange_od_mm',
                'center_to_top_mm',
                'weight_kg',
            ],
        ];

        foreach ($editableFields as $section => $fields) {
            $sourceValues = $sourceSnapshot[$section] ?? [];
            if (! is_array($sourceValues)) {
                continue;
            }

            $snapshot[$section] = array_replace(
                $snapshot[$section],
                array_intersect_key($sourceValues, array_flip($fields)),
            );
        }

        $sourceBomRows = [];
        foreach ((array) ($sourceSnapshot['bom'] ?? []) as $sourceBomRow) {
            if (is_array($sourceBomRow) && array_key_exists('part_number', $sourceBomRow)) {
                $sourceBomRows[(string) $sourceBomRow['part_number']] = $sourceBomRow;
            }
        }

        foreach ($snapshot['bom'] as $index => $bomRow) {
            $sourceBomRow = $sourceBomRows[(string) $bomRow['part_number']] ?? [];
            $snapshot['bom'][$index] = array_replace(
                $bomRow,
                array_intersect_key($sourceBomRow, array_flip(['part_name', 'material_details'])),
            );
        }

        $preloadableDatasheetFields = [
            'process_conditions',
            'mechanical',
            'additional_process_conditions',
            'additional_mechanical_specs',
            'additional_bom_items',
            'control_performance',
            'additional_control_cases',
            'actuation',
            'additional_accessories',
            'testing_compliance',
            'additional_compliance',
        ];
        $sourceDatasheetFields = $sourceSnapshot['datasheet_fields'] ?? [];

        if (is_array($sourceDatasheetFields)) {
            $sourceIdentification = $sourceDatasheetFields['identification'] ?? [];
            if (is_array($sourceIdentification)) {
                $snapshot['datasheet_fields']['identification'] = array_replace(
                    $snapshot['datasheet_fields']['identification'],
                    array_intersect_key($sourceIdentification, array_flip(['service_fluid_name'])),
                );
            }

            foreach ($preloadableDatasheetFields as $field) {
                if (is_array($sourceDatasheetFields[$field] ?? null)) {
                    $snapshot['datasheet_fields'][$field] = array_replace_recursive(
                        $snapshot['datasheet_fields'][$field] ?? [],
                        $sourceDatasheetFields[$field],
                    );
                }
            }
        }

        return $snapshot;
    }
}
