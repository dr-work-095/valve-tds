@php
    $company = $snapshot['company'] ?? [];
    $model = $snapshot['model'] ?? [];
    $dimension = $snapshot['dimension'] ?? [];
    $bom = $snapshot['bom'] ?? [];
    $fields = $snapshot['datasheet_fields'] ?? [];
    $editorClient = $selection['client'] ?? null;
    $repeatableFieldNames = [
        'additional_process_conditions',
        'additional_mechanical_specs',
        'additional_bom_items',
        'additional_control_cases',
        'additional_accessories',
        'additional_compliance',
        'additional_quality_planning',
    ];
    $repeatableRows = [];
    foreach ($repeatableFieldNames as $repeatableFieldName) {
        $submittedRows = old('datasheet_fields.'.$repeatableFieldName, $fields[$repeatableFieldName] ?? []);
        $repeatableRows[$repeatableFieldName] = is_array($submittedRows)
            ? array_filter($submittedRows, 'is_array')
            : [];
    }
    $identification = $fields['identification'] ?? [];
    $process = $fields['process_conditions'] ?? [];
    $mechanical = $fields['mechanical'] ?? [];
    $performance = $fields['control_performance'] ?? [];
    $qualityPlanning = $fields['quality_planning'] ?? [];
    $actuation = $fields['actuation'] ?? [];
    $testing = $fields['testing_compliance'] ?? [];
    $shellTestStandard = array_key_exists('shell_test_standard', $testing)
        ? $testing['shell_test_standard']
        : ($testing['hydrostatic_seat_test_standard'] ?? $model['testing_standard'] ?? '');
    $seatTestStandard = array_key_exists('seat_test_standard', $testing)
        ? $testing['seat_test_standard']
        : ($testing['hydrostatic_seat_test_standard'] ?? $model['testing_standard'] ?? '');
    $storedCompliance = $testing['special_compliance'] ?? [];
    $legacyFireSafeSelected = is_array($storedCompliance)
        && in_array(\App\Enums\FireSafeTestStandard::LEGACY_SPECIAL_COMPLIANCE_VALUE, $storedCompliance, true);
    $submittedCompliance = old('datasheet_fields.testing_compliance.special_compliance', $storedCompliance);
    $compliance = is_array($submittedCompliance) ? $submittedCompliance : [];
    $fireSafeTestStandard = old(
        'datasheet_fields.testing_compliance.fire_safe_test_standard',
        array_key_exists('fire_safe_test_standard', $testing)
            ? $testing['fire_safe_test_standard']
            : ($legacyFireSafeSelected ? \App\Enums\FireSafeTestStandard::Api607->value : ''),
    );
    $fireSafeTestStandardOther = old(
        'datasheet_fields.testing_compliance.fire_safe_test_standard_other',
        $testing['fire_safe_test_standard_other'] ?? '',
    );
    $fireSafeOtherSelected = $fireSafeTestStandard === \App\Enums\FireSafeTestStandard::Other->value;
    $revision = $fields['revision'] ?? [];
    $documentRevision = old('document_revision', $selection['document_revision'] ?? 'Rev 0');
    $documentRevision = is_string($documentRevision) ? $documentRevision : '';
    $submittedRevisionDate = old('datasheet_fields.revision.date', $revision['date'] ?? $revisionDate);
    $revisionDate = is_string($submittedRevisionDate) ? $submittedRevisionDate : '';
    $revisionNumber = preg_match('/\ARev ([0-9]{1,6})\z/', $documentRevision, $revisionMatches) === 1
        ? $revisionMatches[1]
        : '—';
    $selectedAccessories = old('datasheet_fields.actuation.mounted_accessories', $actuation['mounted_accessories'] ?? []);
    $selectedAccessories = is_array($selectedAccessories) ? $selectedAccessories : [];
    $category = old('snapshot_edits.model.valve_category', $model['valve_category'] ?? '');
    $input = function (
        string $section,
        string $path,
        mixed $value = null,
        string $type = 'text',
        string $classes = '',
    ) use ($errors): \Illuminate\Support\HtmlString {
        $name = $section.'['.str_replace('.', '][', $path).']';
        $currentValue = old($section.'.'.$path, $value);
        $ariaLabel = \Illuminate\Support\Str::headline(str_replace('.', ' ', $path));
        $inputType = $type === 'number' ? 'text' : $type;
        $placeholderPath = preg_replace(
            '/^(identification|process_conditions|mechanical|control_performance|quality_planning|actuation|testing_compliance|revision|snapshot_edits)\./',
            '',
            $path,
        );
        $placeholderPath = preg_replace('/^bom\.\d+\./', '', $placeholderPath);
        $placeholderParts = explode('.', $placeholderPath);
        $placeholderLeaf = array_pop($placeholderParts);
        $placeholderLabel = match ($placeholderLeaf) {
            'minimum' => 'Min',
            'normal' => 'Normal',
            'maximum' => 'Max',
            default => \Illuminate\Support\Str::headline(implode(' ', [...$placeholderParts, $placeholderLeaf])),
        };
        if ($type === 'number' && $section === 'datasheet_fields' && str_starts_with($path, 'process_conditions.')) {
            $parameterPath = preg_replace('/\.(minimum|normal|maximum)$/', '', $path);
            $placeholderLabel = match ($parameterPath) {
                'process_conditions.flow_rate' => 'Flow Rate',
                'process_conditions.inlet_pressure' => 'Inlet Pressure',
                'process_conditions.outlet_pressure' => 'Outlet Pressure',
                'process_conditions.operating_temperature' => 'Operating Temperature',
                'process_conditions.density' => 'Density',
                'process_conditions.specific_gravity' => 'Specific Gravity',
                'process_conditions.molecular_weight' => 'Molecular Weight',
                'process_conditions.viscosity' => 'Viscosity',
                'process_conditions.vapor_pressure' => 'Vapor Pressure',
                default => $placeholderLabel,
            };
        }
        $placeholder = match ($type) {
            'number' => ' placeholder="'.e($placeholderLabel).'"',
            'date' => '',
            default => ' placeholder="'.e($placeholderLabel).'"',
        };
        $isInvalid = $errors->has($section.'.'.$path);
        $invalidAttributes = $isInvalid ? ' aria-invalid="true"' : '';

        return new \Illuminate\Support\HtmlString(
            '<input type="'.e($inputType).'" name="'.e($name).'" value="'.e($currentValue).'" aria-label="'.e($ariaLabel).'" class="sheet-input '.e($classes).'"'.$invalidAttributes.$placeholder.'>',
        );
    };
    $topInput = function (string $name, mixed $value = null, string $classes = '') use ($errors): \Illuminate\Support\HtmlString {
        $invalidAttributes = $errors->has($name) ? ' aria-invalid="true"' : '';
        $placeholder = ' placeholder="'.e(\Illuminate\Support\Str::headline($name)).'"';

        return new \Illuminate\Support\HtmlString(
            '<input type="text" name="'.e($name).'" value="'.e(old($name, $value)).'" aria-label="'.e(\Illuminate\Support\Str::headline($name)).'" class="sheet-input '.e($classes).'"'.$invalidAttributes.$placeholder.'>',
        );
    };
    $snapshotInput = fn (string $path, mixed $value = null, string $type = 'text', string $classes = ''): \Illuminate\Support\HtmlString => $input('snapshot_edits', $path, $value, $type, $classes);
    $fieldInput = fn (string $path, mixed $value = null, string $type = 'text', string $classes = ''): \Illuminate\Support\HtmlString => $input('datasheet_fields', $path, $value, $type, $classes);
    $combineMaterialDetails = fn ($code, $details) => implode(' — ', array_filter(
        [$code, $details],
        fn ($value) => filled($value),
    ));
    $combineMechanicalValue = fn ($value, $units) => implode(' — ', array_filter(
        [$value, $units],
        fn ($part) => filled($part),
    ));
    $metricValue = fn (string $key, string $point) => data_get($process, $key.'.'.$point);
    $metricUnit = fn (string $key, string $default = '') => data_get($process, $key.'.units', $default);
    $nominalSizeParts = [];
    if (filled($dimension['size_dn'] ?? null)) {
        $nominalSizeParts[] = $dimension['size_dn'];
    }
    if (filled($dimension['size_inch'] ?? null)) {
        $nominalSizeParts[] = '('.$dimension['size_inch'].')';
    }
    $bodyNominalSize = implode(' ', $nominalSizeParts);
    $nominalSizeParts = filled($bodyNominalSize) ? [$bodyNominalSize.' Body'] : [];
    if (filled($mechanical['line_size'] ?? null)) {
        $nominalSizeParts[] = $mechanical['line_size'].' Line';
    }
    $nominalSize = array_key_exists('nominal_size', $mechanical)
        ? $mechanical['nominal_size']
        : implode(' / ', $nominalSizeParts);
    $defaultEndConnections = filled($dimension['end_connection'] ?? null)
        ? $dimension['end_connection'].(filled($model['end_connection_standard'] ?? null) ? ' ('.$model['end_connection_standard'].')' : '')
        : ($model['end_connection_standard'] ?? null);
    $endConnections = array_key_exists('end_connections', $mechanical)
        ? $mechanical['end_connections']
        : $defaultEndConnections;
    $maximumOutletPressure = data_get($process, 'outlet_pressure.maximum');
@endphp

<x-layouts.dashboard :page-title="'Edit datasheet'" :admin-mode="false" :tenant="$tenant" :user="$user" :focus-editor="true">
    @push('styles')
        <style>
            .datasheet-scroll { overflow-x: auto; }
            .datasheet-page { min-width: 760px; }
            .datasheet-table { width: 100%; border-collapse: collapse; table-layout: fixed; margin: 0 0 8px; }
            .datasheet-table td, .datasheet-table th { border: 1px solid #344052; padding: 3px 4px; vertical-align: middle; overflow-wrap: anywhere; }
            .datasheet-title th { padding: 5px 6px; background: #202b3d; color: #fff; text-align: left; font-size: 11px; }
            .datasheet-label { background: #f7f8fa; color: #303b4c; font-weight: 600; }
            .datasheet-subhead td { background: #f0f2f5; color: #202938; text-align: center; font-weight: 600; }
            .sheet-input { display: inline-block; width: 100%; min-width: 0; border: 1px solid #94a3b8; border-radius: 3px; background: #fff; padding: 4px 6px; color: #202938; font: inherit; font-size: 14px; }
            .sheet-input[aria-invalid="true"] { border-color: #dc2626; }
            .sheet-input:focus { border-color: #2563eb; outline: 2px solid rgb(37 99 235 / 20%); }
            .sheet-number { width: 2.5rem; text-align: center; }
            .sheet-unit { min-width: 3rem; text-align: center; }
            .inline-fields { display: flex; align-items: center; gap: 3px; min-width: 0; white-space: nowrap; }
            .sheet-input.sheet-inline { width: auto; flex: 0 0 auto; }
            .sheet-input.sheet-number.sheet-inline { width: 2.5rem; }
            .sheet-input.sheet-short { width: 3rem; }
            .sheet-input.sheet-medium { width: 6rem; }
            .sheet-input.sheet-line-size { width: 5rem; }
            .sheet-input.sheet-unit { width: 3.5rem; }
            .sheet-input.sheet-flex { width: 1%; min-width: 2.5rem; flex: 1 1 auto; }
            .sheet-input.sheet-inline.sheet-flex { width: 1%; flex: 1 1 auto; }
            .repeatable-fields { display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)) auto; align-items: start; gap: 8px; }
            .repeatable-control-fields { grid-template-columns: repeat(4, minmax(0, 1fr)) auto; }
            .repeatable-accessory-fields { grid-template-columns: minmax(0, 1fr) minmax(0, 1.2fr) auto; }
            .repeatable-mechanical-fields { grid-template-columns: minmax(0, 1fr) minmax(0, 1.5fr) auto; }
            .repeatable-quality-planning-fields { grid-template-columns: minmax(0, 1fr) minmax(0, 1.5fr) auto; }
            .repeatable-input-with-remove { display: flex; align-items: center; gap: 4px; min-width: 0; }
            .repeatable-input-with-remove .sheet-input { flex: 1 1 auto; }
            .repeatable-add-button { border: 1px dashed #94a3b8; border-radius: 6px; background: #f8fafc; padding: 6px 10px; color: #1d4ed8; font: inherit; font-size: 13px; font-weight: 600; }
            .repeatable-add-button:disabled { cursor: not-allowed; opacity: .55; }
            .repeatable-remove-button { display: inline-flex; width: 30px; height: 30px; flex: 0 0 30px; align-items: center; justify-content: center; padding: 0; border: 1px solid #fca5a5; border-radius: 50%; background: #fee2e2; color: #b91c1c; font: inherit; font-weight: 700; }
            .repeatable-remove-button:hover { border-color: #f87171; background: #fecaca; }
            .repeatable-remove-button:disabled { cursor: not-allowed; opacity: .55; }
            .repeatable-remove-button:focus-visible { outline: 2px solid #991b1b; outline-offset: 2px; }
            .editor-mode-button { border: 1px solid #cbd5e1; border-radius: 8px; background: #fff; padding: 8px 12px; color: #475569; font-size: 14px; font-weight: 600; cursor: pointer; }
            .editor-mode-button[aria-pressed="true"] { border-color: #2563eb; background: #eff6ff; color: #1d4ed8; }
            .editor-mode-button:focus-visible { outline: 2px solid #2563eb; outline-offset: 2px; }
            #datasheet-editor[data-mode="edit"] .datasheet-scroll { overflow-x: visible; }
            #datasheet-editor[data-mode="edit"] .datasheet-page { min-width: 0; max-width: 100%; }
            #datasheet-editor[data-mode="edit"] .inline-fields { flex-wrap: wrap; white-space: normal; }
            #datasheet-editor[data-mode="edit"] .sheet-input.sheet-inline { flex: 1 1 4rem; }
            #datasheet-editor[data-mode="edit"] .sheet-input.sheet-number,
            #datasheet-editor[data-mode="edit"] .sheet-input.sheet-number.sheet-inline { width: 3.5rem; }
            #datasheet-editor[data-mode="edit"] .sheet-input.sheet-number.sheet-inline { flex: 0 1 3.5rem; }
            #datasheet-editor[data-mode="edit"] .sheet-input.sheet-unit { width: 4.5rem; }
            #datasheet-editor[data-mode="edit"] .sheet-input.sheet-short { width: 5rem; }
            #datasheet-editor[data-mode="edit"] .sheet-input.sheet-medium { width: 8rem; }
            #datasheet-editor[data-mode="edit"] .sheet-input.sheet-line-size { width: 6rem; }
            #datasheet-editor[data-mode="edit"] .datasheet-page-container { padding: 0; }
            #datasheet-editor[data-mode="edit"] .datasheet-scroll { overflow: visible; }
            #datasheet-editor[data-mode="edit"] .datasheet-page { min-width: 0; max-width: 100%; }
            #datasheet-editor[data-mode="edit"] .datasheet-table.editor-section {
                display: block;
                overflow: visible;
                border: 1px solid #dbe3ee;
                border-radius: 12px;
                border-spacing: 0;
                background: #fff;
                color: #1e293b;
                margin-bottom: 16px;
            }
            #datasheet-editor[data-mode="edit"] .datasheet-table.editor-section tr.datasheet-title th {
                border-top-left-radius: 11px;
                border-top-right-radius: 11px;
            }
            #datasheet-editor .ts-wrapper.dropdown-active {
                position: relative;
                z-index: 40;
            }
            #datasheet-editor[data-mode="edit"] .datasheet-table.editor-section tbody { display: block; }
            #datasheet-editor[data-mode="edit"] .datasheet-table.editor-section colgroup { display: none; }
            #datasheet-editor[data-mode="edit"] .datasheet-table.editor-section tr {
                display: grid;
                grid-template-columns: minmax(120px, .8fr) minmax(0, 1.2fr) minmax(120px, .8fr) minmax(0, 1.2fr);
                align-items: center;
                border-bottom: 1px solid #e2e8f0;
            }
            #datasheet-editor[data-mode="edit"] .datasheet-table.editor-section tr:last-child { border-bottom: 0; }
            #datasheet-editor[data-mode="edit"] .datasheet-table.editor-section tr.datasheet-title { display: block; }
            #datasheet-editor[data-mode="edit"] .datasheet-table.editor-section tr.datasheet-title th {
                display: block;
                border: 0;
                background: #eff6ff;
                color: #1e40af;
                padding: 12px 16px !important;
                font-size: 13px;
                letter-spacing: .025em;
            }
            #datasheet-editor[data-mode="edit"] .datasheet-table.editor-section td {
                min-width: 0;
                border: 0;
                padding: 10px 12px;
                overflow-wrap: anywhere;
            }
            #datasheet-editor[data-mode="edit"] .datasheet-table.editor-section td.datasheet-label {
                background: transparent;
                color: #475569;
                font-size: 13px;
                font-weight: 600;
            }
            #datasheet-editor[data-mode="edit"] .datasheet-table.editor-section td[colspan="3"] { grid-column: span 3; }
            #datasheet-editor[data-mode="edit"] .datasheet-table.editor-section td[colspan="2"] { grid-column: span 2; }
            #datasheet-editor[data-mode="edit"] .datasheet-table.editor-section td[colspan="4"] { grid-column: span 4; }
            #datasheet-editor[data-mode="edit"] .datasheet-table.editor-section td[colspan="5"] { grid-column: span 5; }
            #datasheet-editor .datasheet-table.editor-section tr[hidden] { display: none !important; }
            #datasheet-editor[data-mode="edit"] .datasheet-table.process-conditions-section tr {
                grid-template-columns: minmax(150px, 1.3fr) minmax(90px, .7fr) repeat(3, minmax(95px, 1fr));
            }
            #datasheet-editor[data-mode="edit"] .control-performance-range-fields {
                display: grid;
                grid-template-columns: repeat(3, minmax(0, 1fr));
                gap: 8px;
                width: 100%;
            }
            #datasheet-editor[data-mode="edit"] .control-performance-capacity-fields {
                grid-template-columns: minmax(80px, .7fr) repeat(3, minmax(0, 1fr));
            }
            #datasheet-editor[data-mode="edit"] .control-performance-range-field {
                display: grid;
                gap: 4px;
                min-width: 0;
            }
            #datasheet-editor[data-mode="edit"] .control-performance-range-label {
                color: #64748b;
                font-size: 12px;
                font-weight: 600;
            }
            #datasheet-editor[data-mode="edit"] .datasheet-table.process-conditions-section tr.datasheet-subhead {
                background: #f8fafc;
                color: #475569;
                font-size: 12px;
                font-weight: 600;
            }
            #datasheet-editor[data-mode="edit"] .datasheet-table.process-conditions-section tr.datasheet-subhead td {
                text-align: left;
            }
            #datasheet-editor[data-mode="edit"] .datasheet-table.bom-section tr {
                grid-template-columns: minmax(60px, .3fr) minmax(140px, .8fr) minmax(0, 2.9fr);
            }
            #datasheet-editor[data-mode="edit"] .datasheet-table.quality-planning-section tr {
                grid-template-columns: minmax(180px, 1fr) minmax(0, 2fr);
            }
            #datasheet-editor[data-mode="edit"] .datasheet-table.revision-section tr {
                grid-template-columns: repeat(6, minmax(90px, 1fr));
            }
            #datasheet-editor[data-mode="edit"] .datasheet-table.editor-section.revision-section {
                border: 1px solid #dbe3ee;
                border-radius: 12px;
                overflow: hidden;
                background: #fff;
            }
            #datasheet-editor[data-mode="edit"] .datasheet-table.editor-section.revision-section tr.datasheet-subhead th {
                padding: 10px 12px;
                border: 0;
                background: #f8fafc;
                color: #475569;
                font-size: 12px;
                font-weight: 600;
                text-align: left;
            }
            #datasheet-editor[data-mode="edit"] .datasheet-table.editor-section.revision-section tr.datasheet-subhead th:first-child,
            #datasheet-editor[data-mode="edit"] .datasheet-table.editor-section.revision-section tr.datasheet-subhead th:nth-child(2) {
                text-align: center;
            }
            #datasheet-editor[data-mode="edit"] .datasheet-table.editor-section .sheet-input {
                width: 100%;
                min-width: 0;
            }
            #datasheet-editor[data-mode="edit"] .datasheet-table.process-conditions-section .sheet-input.sheet-number {
                width: 100%;
                min-width: 3.5rem;
            }
            #datasheet-editor[data-mode="edit"] .datasheet-table.editor-section .inline-fields {
                flex-wrap: wrap;
                white-space: normal;
            }
            #datasheet-editor[data-mode="edit"] .datasheet-table.editor-section .sheet-input.sheet-inline.sheet-flex {
                width: auto;
                flex: 1 1 8rem;
            }
            #datasheet-editor[data-mode="edit"] .datasheet-table.editor-section .sheet-input.sheet-medium { width: 100%; }
            #datasheet-editor[data-mode="edit"] .datasheet-table.editor-section .sheet-input.sheet-short { width: 100%; }
            #datasheet-editor[data-mode="edit"] .datasheet-table.editor-section textarea.sheet-input { min-height: 72px; }
            #datasheet-editor[data-mode="edit"] .document-header-table { display: block; border: 0; border-spacing: 0; }
            #datasheet-editor[data-mode="edit"] .document-header-table tbody,
            #datasheet-editor[data-mode="edit"] .document-header-table tr { display: block; }
            #datasheet-editor[data-mode="edit"] .document-header-table .document-brand-cell { display: none; }
            #datasheet-editor[data-mode="edit"] .document-header-table .document-details-cell {
                display: block;
                width: 100% !important;
                border: 0;
                padding: 0;
            }
            #datasheet-editor[data-mode="edit"] .document-project-reference-fields {
                width: 100%;
            }
            #datasheet-editor[data-mode="edit"] .document-details-section { margin-bottom: 16px; }
            .datasheet-editor-shell { width: 100%; max-width: 1200px; margin: 0 auto; padding: 1.25rem 1rem 2.5rem; }
            @media (min-width: 640px) { .datasheet-editor-shell { padding: 1.5rem 1.5rem 3rem; } }
            .editor-header-bar { display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 0.75rem 1rem; margin-bottom: 1rem; }
            .editor-mode-group { display: inline-flex; align-items: center; gap: 0.25rem; padding: 0.25rem; border: 1px solid var(--border-color); border-radius: var(--radius-md); background: var(--bg-surface); }
            .editor-mode-group .editor-mode-button { border-color: transparent; background: transparent; padding: 0.375rem 0.875rem; font-size: 0.8125rem; border-radius: var(--radius-sm); }
            .editor-mode-group .editor-mode-button[aria-pressed="true"] { border-color: var(--primary-border); background: var(--primary-soft); color: var(--primary-text); }
            .editor-client-card { margin: 0 0 1rem; border: 1px solid var(--border-color); border-radius: var(--radius-lg); background: var(--bg-surface); padding: 0.875rem 1rem; box-shadow: var(--shadow-sm); }
            .datasheet-page-container { max-width: 100%; padding: 0; }
            .ds-editor-stack { display: grid; gap: 1.25rem; }
            #datasheet-editor [hidden] { display: none !important; }
            .ds-editor-checkbox-grid { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 0.25rem 0.75rem; }
            @media (min-width: 640px) { .ds-editor-checkbox-grid--3 { grid-template-columns: repeat(3, minmax(0, 1fr)); } }
            .ds-editor-checkbox-label { display: inline-flex; align-items: center; gap: 0.25rem; }
            .ds-editor-page-text { font-size: 13px; line-height: 1.25; color: var(--text-body); }
            .ds-editor-brand-title { font-size: 1rem; font-weight: 700; letter-spacing: 0.025em; }
            .ds-editor-brand-sub { margin-top: 0.25rem; font-size: 13px; color: var(--text-muted); }
            .ds-preview-box { margin-bottom: 1.25rem; overflow: hidden; border: 1px solid var(--border-color); border-radius: var(--radius-lg); background: var(--bg-muted); }
            .ds-preview-frame { width: 100%; height: 80vh; min-height: 600px; border: 0; background: #fff; }
            .ds-alert-info { margin-bottom: 1.25rem; border: 1px solid var(--primary-border); border-radius: var(--radius-md); background: var(--primary-soft); padding: 0.75rem 1rem; font-size: 0.875rem; color: var(--primary-text); }
            .text-center { text-align: center; }
            .repeatable-remove-button svg { width: 1rem; height: 1rem; }
            @media (max-width: 767px) {
                .datasheet-page-container { padding: 10px; }
                .datasheet-page { min-width: 760px; }
                #datasheet-editor[data-mode="edit"] .repeatable-fields { grid-template-columns: repeat(2, minmax(0, 1fr)); }
                #datasheet-editor[data-mode="edit"] .repeatable-fields.repeatable-mechanical-fields { grid-template-columns: minmax(0, 1fr) minmax(0, 1.5fr) auto; }
                #datasheet-editor[data-mode="edit"] .repeatable-fields.repeatable-quality-planning-fields { grid-template-columns: minmax(0, 1fr) minmax(0, 1.5fr) auto; }
            }
        </style>
    @endpush

    <div class="datasheet-editor-shell">
        <div>
            @if ($errors->any())
                <div class="alert alert-error mb-4" role="alert">
                    <p class="font-semibold mb-1">Please correct the highlighted datasheet values.</p>
                    <ul class="report-error-list">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            @if ($preloadSource)
                <div class="ds-alert-info">
                    <p class="font-semibold">Engineering values preloaded from {{ $preloadSource['document_number'] }} ({{ $preloadSource['revision'] }}).</p>
                    <p class="mt-1">Client, project, document, and revision sign-off details are left blank for this datasheet.</p>
                </div>
            @endif

            <form id="datasheet-editor" method="POST" action="{{ route('tenant.datasheets.store') }}" data-mode="edit">
                @csrf
                <input type="hidden" name="draft_id" value="{{ $draft }}">
                <input type="hidden" name="valve_model_id" value="{{ $selection['valve_model_id'] }}">
                <input type="hidden" name="dimension_id" value="{{ $selection['dimension_id'] }}">

                <div class="editor-header-bar">
                    <div>
                        <p class="page-eyebrow">Step 2 of 2</p>
                        <h1 class="report-heading" style="margin: 0; font-size: 1.125rem;">Review and edit datasheet</h1>
                    </div>
                    <div class="editor-mode-group" role="group" aria-label="Editor mode">
                        <button id="editor-mode-edit" type="button" class="editor-mode-button" aria-pressed="true">Edit</button>
                        <button id="editor-mode-preview" type="button" class="editor-mode-button" aria-pressed="false" data-preview-url="{{ route('tenant.datasheets.preview', $draft) }}">Preview</button>
                    </div>
                    <div class="inline-row">
                        <button form="back-to-datasheet-setup" type="submit" class="btn btn-outline-neutral btn-sm">Back</button>
                        <button type="submit" class="btn btn-primary btn-primary--solid btn-sm">Create datasheet</button>
                    </div>
                </div>
                <p id="editor-mode-status" class="sr-only" aria-live="polite">Edit mode. Datasheet fields are editable.</p>

                @if (is_array($editorClient))
                    @php
                        $clientAddress = $editorClient['billing_address'] ?: ($editorClient['shipping_address'] ?? null);
                        $clientState = $editorClient['state_name'] ?? null;
                        if (! empty($editorClient['state_code']) && ! empty($clientState)) {
                            $clientState = $editorClient['state_code'].' - '.$clientState;
                        } elseif (! empty($editorClient['state_code'])) {
                            $clientState = $editorClient['state_code'];
                        }
                    @endphp
                    <section class="editor-client-card" aria-label="Selected client details">
                        <h2 class="kpi-label mb-2">Selected client</h2>
                        <dl class="meta-grid meta-grid--3">
                            <div>
                                <dt class="text-xs text-muted">GSTIN</dt>
                                <dd class="mt-1 font-medium text-primary-strong">{{ filled($editorClient['gstin']) ? $editorClient['gstin'] : '—' }}</dd>
                            </div>
                            <div>
                                <dt class="text-xs text-muted">State</dt>
                                <dd class="mt-1 font-medium text-primary-strong">{{ filled($clientState) ? $clientState : '—' }}</dd>
                            </div>
                            <div>
                                <dt class="text-xs text-muted">Address</dt>
                                <dd class="mt-1 whitespace-pre-line font-medium text-primary-strong">{{ filled($clientAddress) ? $clientAddress : '—' }}</dd>
                            </div>
                        </dl>
                    </section>
                @endif

                <section id="datasheet-preview-section" class="ds-preview-box" aria-label="PDF layout preview" hidden>
                    <p id="datasheet-preview-status" class="text-sm text-muted" style="padding: 0.75rem 1rem;" role="status" aria-live="polite"></p>
                    <p id="datasheet-preview-error" class="alert alert-error" style="margin: 0 1rem 1rem;" role="alert" hidden></p>
                    <iframe id="datasheet-preview-frame" class="ds-preview-frame" title="Industrial valve datasheet preview" sandbox hidden></iframe>
                </section>

                <div id="datasheet-editor-body" class="ds-editor-stack">
                    <div id="datasheet-sections" class="ds-editor-stack">
                    <section class="datasheet-page-container">
                        <div class="datasheet-scroll">
                            <div class="datasheet-page ds-editor-page-text">
                                <table class="datasheet-table document-header-table">
                                    <tr>
                                        <td class="document-brand-cell" style="width: 55%;">
                                            <div class="ds-editor-brand-title">INDUSTRIAL VALVE ENGINEERING<br>DATASHEET</div>
                                            <div class="ds-editor-brand-sub">{{ $company['company_name'] ?? 'Standard Specification Form (Isolation, Automated On/Off & Control Valves)' }}</div>
                                        </td>
                                        <td class="document-details-cell">
                                            <table class="datasheet-table editor-section document-details-section">
                                                <colgroup><col style="width:20%"><col style="width:30%"><col style="width:20%"><col style="width:30%"></colgroup>
                                                <tr class="datasheet-title"><th colspan="4">DOCUMENT DETAILS</th></tr>
                                                <tr>
                                                    <td class="datasheet-label">Document No.</td>
                                                    <td>{{ $topInput('document_number', $selection['document_number'] ?? '') }}</td>
                                                    <td class="datasheet-label">Client Name</td>
                                                    <td>{{ $topInput('client_name', $selection['client_name']) }}</td>
                                                </tr>
                                                <tr>
                                                    <td class="datasheet-label">Revision</td>
                                                    <td><input id="document-revision-input" type="text" name="document_revision" value="{{ $documentRevision }}" aria-label="Revision" maxlength="10" required placeholder="Rev 0" class="sheet-input" @if ($errors->has('document_revision')) aria-invalid="true" @endif></td>
                                                    <td class="datasheet-label">Document Status</td>
                                                    <td>{{ $fieldInput('document_status', $fields['document_status'] ?? ($preloadSource ? '' : 'Issued for Inquiry')) }}</td>
                                                </tr>
                                                <tr>
                                                    <td class="datasheet-label">Date</td>
                                                    <td>{{ $fieldInput('revision.date', $revisionDate, 'date') }}</td>
                                                    <td class="datasheet-label">Project Reference</td>
                                                    <td><div class="document-project-reference-fields">{{ $topInput('project_reference', $selection['project_reference'] ?? '', 'document-project-reference-input') }}</div></td>
                                                </tr>
                                            </table>
                                        </td>
                                    </tr>
                                </table>

                                <table class="datasheet-table editor-section identification-section">
                                    <colgroup><col style="width:20%"><col style="width:30%"><col style="width:20%"><col style="width:30%"></colgroup>
                                    <tr id="section-a" class="datasheet-title"><th colspan="4">A. IDENTIFICATION &amp; GENERAL DATA</th></tr>
                                    <tr><td class="datasheet-label">Equipment Tag No.</td><td>{{ $fieldInput('identification.equipment_tag', $identification['equipment_tag'] ?? '') }}</td><td class="datasheet-label">P&amp;ID Drawing No.</td><td>{{ $fieldInput('identification.pid_drawing_number', $identification['pid_drawing_number'] ?? '') }}</td></tr>
                                    <tr><td class="datasheet-label">Service / Fluid Name</td><td>{{ $fieldInput('identification.service_fluid_name', $identification['service_fluid_name'] ?? '') }}</td><td class="datasheet-label">Piping Line No. / Spec</td><td>{{ $fieldInput('identification.piping_line_spec', $identification['piping_line_spec'] ?? '') }}</td></tr>
                                    <tr>
                                        <td class="datasheet-label">Valve Category</td>
                                        <td>
                                            <select id="snapshot-valve-category" name="snapshot_edits[model][valve_category]" class="tom-select sheet-input" data-searchable="true">
                                                @foreach ($valveCategories as $valveCategory)
                                                    <option value="{{ $valveCategory->value }}" @selected($category === $valveCategory->value)>{{ $valveCategory->value }}</option>
                                                @endforeach
                                            </select>
                                        </td>
                                        <td class="datasheet-label">Quantity Required</td>
                                        <td>{{ $fieldInput('identification.quantity_required', $identification['quantity_required'] ?? '') }}</td>
                                    </tr>
                                    <tr>
                                        <td class="datasheet-label">Valve Type</td>
                                        <td>
                                            <select name="snapshot_edits[model][valve_type]" aria-label="Valve type" class="tom-select sheet-input" data-searchable="true">
                                                @foreach ($valveTypes as $valveType)
                                                    <option value="{{ $valveType->value }}" @selected(old('snapshot_edits.model.valve_type', $model['valve_type'] ?? '') === $valveType->value)>{{ $valveType->value }}</option>
                                                @endforeach
                                            </select>
                                        </td>
                                        <td class="datasheet-label">Valve Model / Pattern</td>
                                        <td>{{ $snapshotInput('model.name', $model['name'] ?? '') }}</td>
                                    </tr>
                                    <tr>
                                        <td class="datasheet-label">Installation Location</td>
                                        <td colspan="3">{{ $fieldInput('identification.installation_location', $identification['installation_location'] ?? '') }}</td>
                                    </tr>
                                </table>

                                <table class="datasheet-table editor-section process-conditions-section">
                                    <colgroup><col style="width:20%"><col style="width:20%"><col style="width:20%"><col style="width:20%"><col style="width:20%"></colgroup>
                                    <tbody data-repeatable-container="additional_process_conditions">
                                    <tr id="section-b" class="datasheet-title"><th colspan="5">B. PROCESS &amp; OPERATING CONDITIONS</th></tr>
                                    <tr class="datasheet-subhead"><td>Parameter</td><td>Units</td><td>Minimum</td><td>Normal</td><td>Maximum</td></tr>
                                    <tr><td class="datasheet-label">Fluid Phase &amp; State</td><td class="text-center">—</td><td colspan="3">{{ $fieldInput('process_conditions.fluid_phase_state', $process['fluid_phase_state'] ?? '') }}</td></tr>
                                    @foreach ([
                                        'flow_rate' => ['Flow Rate (Volumetric / Mass)', 'm³/h'],
                                        'inlet_pressure' => ['Inlet Pressure (P1)', 'bar(g)'],
                                        'outlet_pressure' => ['Outlet Pressure (P2) / Shut-off ΔP', 'bar(g)'],
                                        'operating_temperature' => ['Operating Temperature (T1)', '°C'],
                                    ] as $key => [$label, $defaultUnit])
                                        <tr>
                                            <td class="datasheet-label">{{ $label }}</td>
                                            <td>{{ $fieldInput('process_conditions.'.$key.'.units', $metricUnit($key, $defaultUnit), 'text', 'sheet-unit') }}</td>
                                            @foreach (['minimum', 'normal', 'maximum'] as $point)
                                                <td>
                                                    @if ($key === 'outlet_pressure' && $point === 'maximum')
                                                        <div class="inline-fields">
                                                            {{ $fieldInput('process_conditions.'.$key.'.'.$point, $metricValue($key, $point), 'number', 'sheet-number sheet-inline') }}
                                                            <span>(Shut-off:</span>
                                                            {{ $fieldInput('process_conditions.outlet_pressure.shutoff_delta_p', data_get($process, 'outlet_pressure.shutoff_delta_p'), 'number', 'sheet-number sheet-inline') }}
                                                            <span>)</span>
                                                        </div>
                                                    @else
                                                        {{ $fieldInput('process_conditions.'.$key.'.'.$point, $metricValue($key, $point), 'number', 'sheet-number') }}
                                                    @endif
                                                </td>
                                            @endforeach
                                        </tr>
                                    @endforeach
                                    @foreach ([
                                        'density' => ['Density', 'kg/m³'],
                                        'specific_gravity' => ['Specific Gravity', null],
                                        'molecular_weight' => ['Molecular Weight', 'g/mol'],
                                        'viscosity' => ['Viscosity', 'cP'],
                                        'vapor_pressure' => ['Vapor Pressure (Pv)', 'bar(a)'],
                                    ] as $key => [$label, $defaultUnit])
                                        <tr class="process-condition-edit-row">
                                            <td class="datasheet-label">{{ $label }}</td>
                                            <td>
                                                @if ($defaultUnit === null)
                                                    <span>—</span>
                                                @else
                                                    {{ $fieldInput('process_conditions.'.$key.'.units', $metricUnit($key, $defaultUnit), 'text', 'sheet-unit') }}
                                                @endif
                                            </td>
                                            @foreach (['minimum', 'normal', 'maximum'] as $point)
                                                <td>{{ $fieldInput('process_conditions.'.$key.'.'.$point, $metricValue($key, $point), 'number', 'sheet-number') }}</td>
                                            @endforeach
                                        </tr>
                                    @endforeach
                                    <tr><td class="datasheet-label">Design Pressure / Temp.</td><td class="text-center">—</td><td colspan="3"><div class="inline-fields">{{ $fieldInput('process_conditions.design_pressure', $process['design_pressure'] ?? '', 'text', 'sheet-inline sheet-flex') }} @ {{ $fieldInput('process_conditions.design_temperature', $process['design_temperature'] ?? '', 'text', 'sheet-inline sheet-flex') }}</div></td></tr>
                                    @foreach ($repeatableRows['additional_process_conditions'] as $index => $row)
                                        <tr data-repeatable-row="additional_process_conditions" data-row-index="{{ $index }}">
                                            <td>
                                                <div class="repeatable-input-with-remove">
                                                    {{ $fieldInput('additional_process_conditions.'.$index.'.parameter', $row['parameter'] ?? '') }}
                                                    <button type="button" class="repeatable-remove-button" data-repeatable-remove="additional_process_conditions" aria-label="Remove custom process condition"><i data-lucide="minus" aria-hidden="true"></i></button>
                                                </div>
                                            </td>
                                            <td>{{ $fieldInput('additional_process_conditions.'.$index.'.units', $row['units'] ?? '') }}</td>
                                            @foreach (['minimum', 'normal', 'maximum'] as $point)
                                                <td>{{ $fieldInput('additional_process_conditions.'.$index.'.'.$point, $row[$point] ?? '', 'number', 'sheet-number') }}</td>
                                            @endforeach
                                        </tr>
                                    @endforeach
                                    <tr data-repeatable-add-row>
                                        <td colspan="5"><button type="button" class="repeatable-add-button" data-repeatable-add="additional_process_conditions" data-repeatable-max="20">+ Add process parameter</button></td>
                                    </tr>
                                    </tbody>
                                </table>
                                <template id="additional_process_conditions-template">
                                    <tr data-repeatable-row="additional_process_conditions" data-row-index="__INDEX__">
                                        <td>
                                            <div class="repeatable-input-with-remove">
                                                <input type="text" name="datasheet_fields[additional_process_conditions][__INDEX__][parameter]" aria-label="Custom process parameter" placeholder="Parameter" maxlength="100" class="sheet-input">
                                                <button type="button" class="repeatable-remove-button" data-repeatable-remove="additional_process_conditions" aria-label="Remove custom process condition"><i data-lucide="minus" aria-hidden="true"></i></button>
                                            </div>
                                        </td>
                                        <td><input type="text" name="datasheet_fields[additional_process_conditions][__INDEX__][units]" aria-label="Custom process condition units" placeholder="Units" maxlength="50" class="sheet-input"></td>
                                        <td><input type="text" name="datasheet_fields[additional_process_conditions][__INDEX__][minimum]" aria-label="Custom process condition minimum" placeholder="Min" maxlength="100" class="sheet-input sheet-number"></td>
                                        <td><input type="text" name="datasheet_fields[additional_process_conditions][__INDEX__][normal]" aria-label="Custom process condition normal" placeholder="Normal" maxlength="100" class="sheet-input sheet-number"></td>
                                        <td><input type="text" name="datasheet_fields[additional_process_conditions][__INDEX__][maximum]" aria-label="Custom process condition maximum" placeholder="Max" maxlength="100" class="sheet-input sheet-number"></td>
                                    </tr>
                                </template>

                                <table class="datasheet-table editor-section mechanical-section">
                                    <colgroup><col style="width:25%"><col style="width:25%"><col style="width:25%"><col style="width:25%"></colgroup>
                                    <tbody data-repeatable-container="additional_mechanical_specs">
                                    <tr id="section-c" class="datasheet-title"><th colspan="4">C. VALVE BODY &amp; MECHANICAL CONSTRUCTION</th></tr>
                                    <tr>
                                        <td class="datasheet-label">Nominal Valve Size (DN / NPS)</td>
                                        <td>{{ $fieldInput('mechanical.nominal_size', $nominalSize) }}</td>
                                        <td class="datasheet-label">End Connections</td>
                                        <td>{{ $fieldInput('mechanical.end_connections', $endConnections) }}</td>
                                    </tr>
                                    <tr><td class="datasheet-label">Pressure Class / Rating</td><td>{{ $snapshotInput('dimension.pressure_class', $dimension['pressure_class'] ?? '') }}</td><td class="datasheet-label">Flange Facing &amp; Finish</td><td>{{ $snapshotInput('model.flange_facing_finish', $model['flange_facing_finish'] ?? '') }}</td></tr>
                                    <tr><td class="datasheet-label">Design Standard (API / ASME)</td><td>{{ $snapshotInput('model.design_standard', $model['design_standard'] ?? '') }}</td><td class="datasheet-label">Bonnet / Cover Type</td><td>{{ $snapshotInput('model.bonnet_cover_type', $model['bonnet_cover_type'] ?? '') }}</td></tr>
                                    <tr><td class="datasheet-label">Face-to-Face Standard</td><td>{{ $snapshotInput('model.face_to_face_standard', $model['face_to_face_standard'] ?? '') }}</td><td class="datasheet-label">Bore / Port Configuration</td><td>{{ $snapshotInput('model.bore_port_configuration', $model['bore_port_configuration'] ?? '') }}</td></tr>
                                    @foreach ($repeatableRows['additional_mechanical_specs'] as $index => $row)
                                        @php
                                            $mechanicalValue = $combineMechanicalValue($row['value'] ?? null, $row['units'] ?? null);
                                        @endphp
                                        <tr data-repeatable-row="additional_mechanical_specs" data-row-index="{{ $index }}">
                                            <td colspan="4">
                                                <div class="repeatable-fields repeatable-mechanical-fields">
                                                    {{ $fieldInput('additional_mechanical_specs.'.$index.'.specification', $row['specification'] ?? '') }}
                                                    {{ $fieldInput('additional_mechanical_specs.'.$index.'.value', $mechanicalValue) }}
                                                    <button type="button" class="repeatable-remove-button" data-repeatable-remove="additional_mechanical_specs" aria-label="Remove mechanical specification"><i data-lucide="minus" aria-hidden="true"></i></button>
                                                </div>
                                            </td>
                                        </tr>
                                    @endforeach
                                    <tr data-repeatable-add-row>
                                        <td colspan="4"><button type="button" class="repeatable-add-button" data-repeatable-add="additional_mechanical_specs" data-repeatable-max="20">+ Add mechanical specification</button></td>
                                    </tr>
                                    </tbody>
                                </table>
                                <template id="additional_mechanical_specs-template">
                                    <tr data-repeatable-row="additional_mechanical_specs" data-row-index="__INDEX__">
                                        <td colspan="4">
                                            <div class="repeatable-fields repeatable-mechanical-fields">
                                                <input type="text" name="datasheet_fields[additional_mechanical_specs][__INDEX__][specification]" aria-label="Mechanical specification" placeholder="Specification" maxlength="100" class="sheet-input">
                                                <input type="text" name="datasheet_fields[additional_mechanical_specs][__INDEX__][value]" aria-label="Mechanical specification value" placeholder="Value" maxlength="350" class="sheet-input">
                                                <button type="button" class="repeatable-remove-button" data-repeatable-remove="additional_mechanical_specs" aria-label="Remove mechanical specification"><i data-lucide="minus" aria-hidden="true"></i></button>
                                            </div>
                                        </td>
                                    </tr>
                                </template>

                                <table class="datasheet-table editor-section bom-section">
                                    <colgroup><col style="width:8%"><col style="width:22%"><col style="width:70%"></colgroup>
                                    <tbody data-repeatable-container="additional_bom_items">
                                    <tr id="section-d" class="datasheet-title"><th colspan="3">D. MATERIALS OF CONSTRUCTION (BILL OF MATERIALS)</th></tr>
                                    <tr class="datasheet-subhead"><td>S. No.</td><td>Part name</td><td>Material details</td></tr>
                                    @forelse ($bom as $index => $row)
                                        @php
                                            $materialDetails = array_key_exists('material_details', $row)
                                                ? $row['material_details']
                                                : $combineMaterialDetails($row['material_code'] ?? null, $row['material_name'] ?? null);
                                        @endphp
                                        <tr data-bom-row data-row-index="{{ $index }}">
                                            <td class="text-center">{{ $loop->iteration }}</td>
                                            <td class="datasheet-label">
                                                <input type="hidden" name="bom_materials[{{ $index }}][bom_template_id]" value="{{ $bomSelections[$index]['bom_template_id'] }}">
                                                <input type="hidden" name="bom_materials[{{ $index }}][material_id]" value="{{ $bomSelections[$index]['material_id'] }}">
                                                {{ $snapshotInput('bom.'.$index.'.part_name', $row['part_name'] ?? '') }}
                                            </td>
                                            <td>
                                                <div class="inline-fields">
                                                    {{ $snapshotInput('bom.'.$index.'.material_details', $materialDetails, 'text', 'sheet-inline sheet-flex') }}
                                                    <button type="button" class="repeatable-remove-button" data-bom-remove aria-label="Remove catalog BOM item" title="Keep at least one catalog BOM item in the datasheet" @disabled(count($bom) <= 1)><i data-lucide="minus" aria-hidden="true"></i></button>
                                                </div>
                                            </td>
                                        </tr>
                                    @empty
                                        <tr><td colspan="3" class="text-center">No BOM materials configured</td></tr>
                                    @endforelse
                                    @foreach ($repeatableRows['additional_bom_items'] as $index => $row)
                                        @php
                                            $materialDetails = $combineMaterialDetails($row['material_code'] ?? null, $row['material_details'] ?? null);
                                        @endphp
                                        <tr data-repeatable-row="additional_bom_items" data-row-index="{{ $index }}">
                                            <td class="text-center">{{ count($bom) + $loop->iteration }}</td>
                                            <td>{{ $fieldInput('additional_bom_items.'.$index.'.part_name', $row['part_name'] ?? '') }}</td>
                                            <td>
                                                <div class="inline-fields">
                                                    {{ $fieldInput('additional_bom_items.'.$index.'.material_details', $materialDetails, 'text', 'sheet-inline sheet-flex') }}
                                                    <button type="button" class="repeatable-remove-button" data-repeatable-remove="additional_bom_items" aria-label="Remove BOM item"><i data-lucide="minus" aria-hidden="true"></i></button>
                                                </div>
                                            </td>
                                        </tr>
                                    @endforeach
                                    <tr data-bom-removal-status hidden>
                                        <td colspan="3">
                                            <div class="inline-row" style="justify-content: space-between;">
                                                <span role="status" aria-live="polite">A catalog BOM item was removed from this draft.</span>
                                                <button type="button" data-bom-undo class="repeatable-add-button">Undo removal</button>
                                            </div>
                                        </td>
                                    </tr>
                                    <tr data-repeatable-add-row>
                                        <td colspan="3"><button type="button" class="repeatable-add-button" data-repeatable-add="additional_bom_items" data-repeatable-max="20">+ Add BOM item</button></td>
                                    </tr>
                                    </tbody>
                                </table>
                                <template id="additional_bom_items-template">
                                    <tr data-repeatable-row="additional_bom_items" data-row-index="__INDEX__">
                                        <td class="text-center">+</td>
                                        <td><input type="text" name="datasheet_fields[additional_bom_items][__INDEX__][part_name]" aria-label="Additional BOM part name" placeholder="Part name" maxlength="255" class="sheet-input"></td>
                                        <td>
                                            <div class="inline-fields">
                                                <input type="text" name="datasheet_fields[additional_bom_items][__INDEX__][material_details]" aria-label="Additional BOM material details" placeholder="Material details" maxlength="500" class="sheet-input sheet-inline sheet-flex">
                                                <button type="button" class="repeatable-remove-button" data-repeatable-remove="additional_bom_items" aria-label="Remove BOM item"><i data-lucide="minus" aria-hidden="true"></i></button>
                                            </div>
                                        </td>
                                    </tr>
                                </template>
                            </div>
                        </div>
                    </section>

                    <section class="datasheet-page-container">
                        <div class="datasheet-scroll">
                            <div class="datasheet-page ds-editor-page-text">
                                <table id="control-performance-section" class="datasheet-table editor-section control-performance-section {{ $category === 'Control / Modulating' ? '' : 'hidden' }}">
                                    <colgroup><col style="width:25%"><col style="width:25%"><col style="width:25%"><col style="width:25%"></colgroup>
                                    <tbody data-repeatable-container="additional_control_cases">
                                    <tr id="section-e" class="datasheet-title"><th colspan="4">E. CONTROL VALVE SIZING &amp; PERFORMANCE (COMPLETE FOR MODULATING SERVICE)</th></tr>
                                    <tr class="control-performance-edit-row">
                                        <td class="datasheet-label">Flow Characteristic</td>
                                        <td colspan="3">{{ $snapshotInput('model.flow_characteristic', $model['flow_characteristic'] ?? '') }}</td>
                                    </tr>
                                    <tr class="control-performance-edit-row">
                                        <td class="datasheet-label">Valve Travel (% Open)</td>
                                        <td colspan="3">
                                            <div class="control-performance-range-fields">
                                                @foreach (['minimum' => 'Minimum', 'normal' => 'Normal', 'maximum' => 'Maximum'] as $point => $label)
                                                    <div class="control-performance-range-field">
                                                        <span class="control-performance-range-label">{{ $label }}</span>
                                                        {{ $fieldInput('control_performance.valve_travel.'.$point, data_get($performance, 'valve_travel.'.$point), 'number') }}
                                                    </div>
                                                @endforeach
                                            </div>
                                        </td>
                                    </tr>
                                    <tr class="control-performance-edit-row">
                                        <td class="datasheet-label">Required Capacity (Cv / Kv)</td>
                                        <td colspan="3">
                                            <div class="control-performance-range-fields control-performance-capacity-fields">
                                                <div class="control-performance-range-field">
                                                    <span class="control-performance-range-label">Units</span>
                                                    {{ $fieldInput('control_performance.required_capacity.units', data_get($performance, 'required_capacity.units', 'Cv')) }}
                                                </div>
                                                @foreach (['minimum' => 'Minimum', 'normal' => 'Normal', 'maximum' => 'Maximum'] as $point => $label)
                                                    <div class="control-performance-range-field">
                                                        <span class="control-performance-range-label">{{ $label }}</span>
                                                        {{ $fieldInput('control_performance.required_capacity.'.$point, data_get($performance, 'required_capacity.'.$point), 'number') }}
                                                    </div>
                                                @endforeach
                                            </div>
                                        </td>
                                    </tr>
                                    <tr class="control-performance-edit-row">
                                        <td class="datasheet-label">Predicted Noise (dBA)</td>
                                        <td colspan="3">{{ $fieldInput('control_performance.predicted_noise', $performance['predicted_noise'] ?? '') }}</td>
                                    </tr>
                                    <tr class="control-performance-edit-row">
                                        <td class="datasheet-label">Selected Rated Cv</td>
                                        <td colspan="3">{{ $fieldInput('control_performance.selected_rated_cv', $performance['selected_rated_cv'] ?? '', 'number') }}</td>
                                    </tr>
                                    <tr class="control-performance-edit-row">
                                        <td class="datasheet-label">Selected Rated Kv</td>
                                        <td colspan="3">{{ $fieldInput('control_performance.selected_rated_kv', $performance['selected_rated_kv'] ?? '', 'number') }}</td>
                                    </tr>
                                    <tr class="control-performance-edit-row">
                                        <td class="datasheet-label">Cavitation / Flashing Status</td>
                                        <td colspan="3">{{ $fieldInput('control_performance.cavitation_status', $performance['cavitation_status'] ?? '') }}</td>
                                    </tr>
                                    @foreach ($repeatableRows['additional_control_cases'] as $index => $row)
                                        <tr data-repeatable-row="additional_control_cases" data-row-index="{{ $index }}">
                                            <td colspan="4">
                                                <div class="repeatable-fields repeatable-control-fields">
                                                    {{ $fieldInput('additional_control_cases.'.$index.'.case_name', $row['case_name'] ?? '') }}
                                                    {{ $fieldInput('additional_control_cases.'.$index.'.valve_travel', $row['valve_travel'] ?? '') }}
                                                    {{ $fieldInput('additional_control_cases.'.$index.'.required_capacity', $row['required_capacity'] ?? '') }}
                                                    {{ $fieldInput('additional_control_cases.'.$index.'.predicted_noise', $row['predicted_noise'] ?? '') }}
                                                    <button type="button" class="repeatable-remove-button" data-repeatable-remove="additional_control_cases" aria-label="Remove control sizing case"><i data-lucide="minus" aria-hidden="true"></i></button>
                                                </div>
                                            </td>
                                        </tr>
                                    @endforeach
                                    <tr data-repeatable-add-row>
                                        <td colspan="4"><button type="button" class="repeatable-add-button" data-repeatable-add="additional_control_cases" data-repeatable-max="20">+ Add sizing case</button></td>
                                    </tr>
                                    </tbody>
                                </table>
                                <template id="additional_control_cases-template">
                                    <tr data-repeatable-row="additional_control_cases" data-row-index="__INDEX__">
                                        <td colspan="4">
                                            <div class="repeatable-fields repeatable-control-fields">
                                                <input type="text" name="datasheet_fields[additional_control_cases][__INDEX__][case_name]" aria-label="Sizing case name" placeholder="Case name" maxlength="100" class="sheet-input">
                                                <input type="text" name="datasheet_fields[additional_control_cases][__INDEX__][valve_travel]" aria-label="Sizing case valve travel" placeholder="Valve travel" maxlength="50" class="sheet-input">
                                                <input type="text" name="datasheet_fields[additional_control_cases][__INDEX__][required_capacity]" aria-label="Sizing case required capacity" placeholder="Required capacity" maxlength="100" class="sheet-input">
                                                <input type="text" name="datasheet_fields[additional_control_cases][__INDEX__][predicted_noise]" aria-label="Sizing case predicted noise" placeholder="Predicted noise" maxlength="100" class="sheet-input">
                                                <button type="button" class="repeatable-remove-button" data-repeatable-remove="additional_control_cases" aria-label="Remove control sizing case"><i data-lucide="minus" aria-hidden="true"></i></button>
                                            </div>
                                        </td>
                                    </tr>
                                </template>

                                <table class="datasheet-table editor-section actuation-section">
                                    <colgroup><col style="width:25%"><col style="width:25%"><col style="width:25%"><col style="width:25%"></colgroup>
                                    <tr id="section-f" class="datasheet-title"><th colspan="4">F. ACTUATION &amp; ACCESSORIES</th></tr>
                                    <tr><td class="datasheet-label">Operator / Actuator Type</td><td>{{ $fieldInput('actuation.actuator_type', $actuation['actuator_type'] ?? '') }}</td><td class="datasheet-label">Supply Air / Power Rating</td><td>{{ $fieldInput('actuation.supply_rating', $actuation['supply_rating'] ?? '') }}</td></tr>
                                    <tr><td class="datasheet-label">Fail-Safe Action</td><td>{{ $fieldInput('actuation.fail_safe_action', $actuation['fail_safe_action'] ?? '') }}</td><td class="datasheet-label">Stroking Time (Open / Close)</td><td>{{ $fieldInput('actuation.stroking_time', $actuation['stroking_time'] ?? '') }}</td></tr>
                                    <tr>
                                        <td class="datasheet-label">Mounted Accessories</td>
                                        <td colspan="3">
                                            <div class="ds-editor-checkbox-grid ds-editor-checkbox-grid--3">
                                                @foreach ($accessories as $accessory)
                                                    <label class="ds-editor-checkbox-label">
                                                        <input type="checkbox" name="datasheet_fields[actuation][mounted_accessories][]" value="{{ $accessory->value }}" @checked(in_array($accessory->value, $selectedAccessories, true))>
                                                        {{ $accessory->value }}
                                                    </label>
                                                @endforeach
                                            </div>
                                                <div class="mt-3" style="display: grid; gap: 0.5rem;" data-repeatable-container="additional_accessories">
                                                    @foreach ($repeatableRows['additional_accessories'] as $index => $row)
                                                        <div class="repeatable-fields repeatable-accessory-fields" data-repeatable-row="additional_accessories" data-row-index="{{ $index }}">
                                                            {{ $fieldInput('additional_accessories.'.$index.'.accessory', $row['accessory'] ?? '') }}
                                                            {{ $fieldInput('additional_accessories.'.$index.'.details', $row['details'] ?? '') }}
                                                            <button type="button" class="repeatable-remove-button" data-repeatable-remove="additional_accessories" aria-label="Remove accessory"><i data-lucide="minus" aria-hidden="true"></i></button>
                                                        </div>
                                                    @endforeach
                                                    <div data-repeatable-add-row>
                                                        <button type="button" class="repeatable-add-button" data-repeatable-add="additional_accessories" data-repeatable-max="20">+ Add accessory</button>
                                                    </div>
                                                </div>
                                        </td>
                                    </tr>
                                </table>
                                <template id="additional_accessories-template">
                                    <div class="repeatable-fields repeatable-accessory-fields" data-repeatable-row="additional_accessories" data-row-index="__INDEX__">
                                        <input type="text" name="datasheet_fields[additional_accessories][__INDEX__][accessory]" aria-label="Additional accessory" placeholder="Accessory" maxlength="100" class="sheet-input">
                                        <input type="text" name="datasheet_fields[additional_accessories][__INDEX__][details]" aria-label="Additional accessory details" placeholder="Details" maxlength="255" class="sheet-input">
                                        <button type="button" class="repeatable-remove-button" data-repeatable-remove="additional_accessories" aria-label="Remove accessory"><i data-lucide="minus" aria-hidden="true"></i></button>
                                    </div>
                                </template>

                                <table class="datasheet-table editor-section testing-compliance-section">
                                    <colgroup><col style="width:25%"><col style="width:25%"><col style="width:25%"><col style="width:25%"></colgroup>
                                    <tbody data-repeatable-container="additional_compliance">
                                    <tr id="section-g" class="datasheet-title"><th colspan="4">G. TESTING, INSPECTION &amp; COMPLIANCE</th></tr>
                                    <tr><td class="datasheet-label">Shell / Body Test Standard</td><td>{{ $fieldInput('testing_compliance.shell_test_standard', $shellTestStandard) }}</td><td class="datasheet-label">Seat / Closure Test Standard</td><td>{{ $fieldInput('testing_compliance.seat_test_standard', $seatTestStandard) }}</td></tr>
                                    <tr><td class="datasheet-label">Seat Leakage Class</td><td>{{ $fieldInput('testing_compliance.seat_leakage_class', $testing['seat_leakage_class'] ?? '') }}</td><td class="datasheet-label">Material Certification</td><td>{{ $fieldInput('testing_compliance.material_certification', $testing['material_certification'] ?? '') }}</td></tr>
                                    <tr><td class="datasheet-label">NDT / NDE Requirements</td><td colspan="3">{{ $fieldInput('testing_compliance.ndt_requirements', $testing['ndt_requirements'] ?? '') }}</td></tr>
                                    <tr>
                                        <td class="datasheet-label">Fire-safe Test Standard</td>
                                        <td colspan="3">
                                            <select id="fire-safe-test-standard" name="datasheet_fields[testing_compliance][fire_safe_test_standard]" aria-label="Fire-safe test standard" class="tom-select sheet-input" data-searchable="true">
                                                <option value="">NIL / Not Required</option>
                                                @foreach ($fireSafeTestStandards as $standard)
                                                    <option value="{{ $standard->value }}" @selected($fireSafeTestStandard === $standard->value)>{{ $standard->value }}</option>
                                                @endforeach
                                            </select>
                                        </td>
                                    </tr>
                                    <tr id="fire-safe-test-standard-other-row" @if (! $fireSafeOtherSelected) hidden @endif>
                                        <td class="datasheet-label">Specify Fire-safe Standard</td>
                                        <td colspan="3">
                                            <input id="fire-safe-test-standard-other" type="text" name="datasheet_fields[testing_compliance][fire_safe_test_standard_other]" value="{{ $fireSafeTestStandardOther }}" aria-label="Specify fire-safe test standard" placeholder="Custom Fire-safe Standard" class="sheet-input" @if ($fireSafeOtherSelected) required @else disabled @endif>
                                        </td>
                                    </tr>
                                    <tr>
                                        <td class="datasheet-label">Special Compliance</td>
                                        <td colspan="3">
                                            <div class="ds-editor-checkbox-grid">
                                                @foreach ($complianceOptions as $requirement)
                                                    <label class="ds-editor-checkbox-label">
                                                        <input type="checkbox" name="datasheet_fields[testing_compliance][special_compliance][]" value="{{ $requirement->value }}" @checked(in_array($requirement->value, $compliance, true))>
                                                        {{ $requirement->value }}
                                                    </label>
                                                @endforeach
                                            </div>
                                            <label class="mt-2" style="display: block;">Other compliance</label>
                                            {{ $fieldInput('testing_compliance.other_compliance', $testing['other_compliance'] ?? '') }}
                                        </td>
                                    </tr>
                                    @foreach ($repeatableRows['additional_compliance'] as $index => $row)
                                        <tr data-repeatable-row="additional_compliance" data-row-index="{{ $index }}">
                                            <td colspan="4">
                                                <div class="repeatable-fields">
                                                    {{ $fieldInput('additional_compliance.'.$index.'.item', $row['item'] ?? '') }}
                                                    {{ $fieldInput('additional_compliance.'.$index.'.standard', $row['standard'] ?? '') }}
                                                    {{ $fieldInput('additional_compliance.'.$index.'.status_notes', $row['status_notes'] ?? '') }}
                                                    <button type="button" class="repeatable-remove-button" data-repeatable-remove="additional_compliance" aria-label="Remove testing or compliance item"><i data-lucide="minus" aria-hidden="true"></i></button>
                                                </div>
                                            </td>
                                        </tr>
                                    @endforeach
                                    <tr data-repeatable-add-row>
                                        <td colspan="4"><button type="button" class="repeatable-add-button" data-repeatable-add="additional_compliance" data-repeatable-max="20">+ Add testing / compliance item</button></td>
                                    </tr>
                                    <tr><td class="datasheet-label">Notes / Vendor Remarks</td><td colspan="3"><textarea name="notes" aria-label="Notes / vendor remarks" placeholder="Notes / Vendor Remarks" rows="2" maxlength="5000" class="sheet-input">{{ old('notes', $snapshot['notes'] ?? '') }}</textarea></td></tr>
                                    </tbody>
                                </table>
                                <template id="additional_compliance-template">
                                    <tr data-repeatable-row="additional_compliance" data-row-index="__INDEX__">
                                        <td colspan="4">
                                            <div class="repeatable-fields">
                                                <input type="text" name="datasheet_fields[additional_compliance][__INDEX__][item]" aria-label="Testing or compliance item" placeholder="Test / compliance item" maxlength="100" class="sheet-input">
                                                <input type="text" name="datasheet_fields[additional_compliance][__INDEX__][standard]" aria-label="Testing or compliance standard" placeholder="Standard" maxlength="100" class="sheet-input">
                                                <input type="text" name="datasheet_fields[additional_compliance][__INDEX__][status_notes]" aria-label="Testing or compliance status or notes" placeholder="Status / notes" maxlength="255" class="sheet-input">
                                                <button type="button" class="repeatable-remove-button" data-repeatable-remove="additional_compliance" aria-label="Remove testing or compliance item"><i data-lucide="minus" aria-hidden="true"></i></button>
                                            </div>
                                        </td>
                                    </tr>
                                </template>

                                <table class="datasheet-table editor-section quality-planning-section">
                                    <colgroup><col style="width:34%"><col style="width:66%"></colgroup>
                                    <tbody data-repeatable-container="additional_quality_planning">
                                    <tr id="section-h" class="datasheet-title"><th colspan="2">H. QUALITY &amp; PROJECT PLANNING</th></tr>
                                    <tr>
                                        <td class="datasheet-label">Inspection &amp; Test Plan (ITP)</td>
                                        <td>
                                            <select name="datasheet_fields[quality_planning][itp_required]" aria-label="Inspection and test plan requirement" class="tom-select sheet-input">
                                                <option value="">Not specified</option>
                                                <option value="Required" @selected(old('datasheet_fields.quality_planning.itp_required', $qualityPlanning['itp_required'] ?? '') === 'Required')>Required</option>
                                                <option value="Not Required" @selected(old('datasheet_fields.quality_planning.itp_required', $qualityPlanning['itp_required'] ?? '') === 'Not Required')>Not Required</option>
                                            </select>
                                        </td>
                                    </tr>
                                    <tr>
                                        <td class="datasheet-label">Third-party Inspection (TPI)</td>
                                        <td>
                                            <select name="datasheet_fields[quality_planning][third_party_inspection_required]" aria-label="Third-party inspection requirement" class="tom-select sheet-input">
                                                <option value="">Not specified</option>
                                                <option value="Required" @selected(old('datasheet_fields.quality_planning.third_party_inspection_required', $qualityPlanning['third_party_inspection_required'] ?? '') === 'Required')>Required</option>
                                                <option value="Not Required" @selected(old('datasheet_fields.quality_planning.third_party_inspection_required', $qualityPlanning['third_party_inspection_required'] ?? '') === 'Not Required')>Not Required</option>
                                            </select>
                                        </td>
                                    </tr>
                                    <tr><td class="datasheet-label">Witness / Hold Points</td><td><textarea name="datasheet_fields[quality_planning][witness_hold_points]" aria-label="Witness and hold points" placeholder="Witness / Hold Points" rows="2" maxlength="1000" class="sheet-input">{{ old('datasheet_fields.quality_planning.witness_hold_points', $qualityPlanning['witness_hold_points'] ?? '') }}</textarea></td></tr>
                                    <tr><td class="datasheet-label">Required Quality Documents</td><td><textarea name="datasheet_fields[quality_planning][quality_documents_required]" aria-label="Required quality documents" placeholder="Required Quality Documents" rows="2" maxlength="1000" class="sheet-input">{{ old('datasheet_fields.quality_planning.quality_documents_required', $qualityPlanning['quality_documents_required'] ?? '') }}</textarea></td></tr>
                                    <tr><td class="datasheet-label">Required On-site Date</td><td>{{ $fieldInput('quality_planning.required_on_site_date', $qualityPlanning['required_on_site_date'] ?? '', 'date') }}</td></tr>
                                    <tr><td class="datasheet-label">Vendor Document Submission Due Date</td><td>{{ $fieldInput('quality_planning.vendor_document_submission_due_date', $qualityPlanning['vendor_document_submission_due_date'] ?? '', 'date') }}</td></tr>
                                    <tr><td class="datasheet-label">Inspection / FAT Target Date</td><td>{{ $fieldInput('quality_planning.inspection_fat_target_date', $qualityPlanning['inspection_fat_target_date'] ?? '', 'date') }}</td></tr>
                                    @foreach ($repeatableRows['additional_quality_planning'] as $index => $row)
                                        <tr data-repeatable-row="additional_quality_planning" data-row-index="{{ $index }}">
                                            <td colspan="2">
                                                <div class="repeatable-fields repeatable-quality-planning-fields">
                                                    {{ $fieldInput('additional_quality_planning.'.$index.'.item', $row['item'] ?? '') }}
                                                    {{ $fieldInput('additional_quality_planning.'.$index.'.requirement_notes', $row['requirement_notes'] ?? '') }}
                                                    <button type="button" class="repeatable-remove-button" data-repeatable-remove="additional_quality_planning" aria-label="Remove quality planning item"><i data-lucide="minus" aria-hidden="true"></i></button>
                                                </div>
                                            </td>
                                        </tr>
                                    @endforeach
                                    <tr data-repeatable-add-row>
                                        <td colspan="2"><button type="button" class="repeatable-add-button" data-repeatable-add="additional_quality_planning" data-repeatable-max="20">+ Add quality planning item</button></td>
                                    </tr>
                                    </tbody>
                                </table>
                                <template id="additional_quality_planning-template">
                                    <tr data-repeatable-row="additional_quality_planning" data-row-index="__INDEX__">
                                        <td colspan="2">
                                            <div class="repeatable-fields repeatable-quality-planning-fields">
                                                <input type="text" name="datasheet_fields[additional_quality_planning][__INDEX__][item]" aria-label="Quality planning item" placeholder="Planning item" maxlength="100" class="sheet-input">
                                                <input type="text" name="datasheet_fields[additional_quality_planning][__INDEX__][requirement_notes]" aria-label="Quality planning requirement or notes" placeholder="Requirement / notes" maxlength="255" class="sheet-input">
                                                <button type="button" class="repeatable-remove-button" data-repeatable-remove="additional_quality_planning" aria-label="Remove quality planning item"><i data-lucide="minus" aria-hidden="true"></i></button>
                                            </div>
                                        </td>
                                    </tr>
                                </template>

                                <table class="datasheet-table editor-section revision-section">
                                    <colgroup><col style="width:10%"><col style="width:18%"><col style="width:24%"><col style="width:16%"><col style="width:16%"><col style="width:16%"></colgroup>
                                    <tr class="datasheet-subhead"><th>Rev</th><th>Date</th><th>Revision Description</th><th>Prepared By</th><th>Checked By</th><th>Approved By</th></tr>
                                    <tr>
                                        <td id="revision-number-display" class="text-center">{{ $revisionNumber }}</td>
                                        <td class="text-center"><span id="revision-date-display">{{ $revisionDate }}</span></td>
                                        <td>{{ $fieldInput('revision.description', $revision['description'] ?? ($preloadSource ? '' : 'Issued for Design / Inquiry')) }}</td>
                                        <td>{{ $fieldInput('revision.prepared_by', $revision['prepared_by'] ?? '') }}</td>
                                        <td>{{ $fieldInput('revision.checked_by', $revision['checked_by'] ?? '') }}</td>
                                        <td>{{ $fieldInput('revision.approved_by', $revision['approved_by'] ?? '') }}</td>
                                    </tr>
                                </table>
                            </div>
                        </div>
                    </section>
                    </div>

                    <div class="inline-row" style="justify-content: flex-end;">
                        <button type="submit" class="btn btn-primary btn-primary--solid">Create datasheet</button>
                    </div>
                </div>
            </form>

            <form id="back-to-datasheet-setup" method="POST" action="{{ route('tenant.datasheets.editor.back', $draft) }}" class="hidden">
                @csrf
            </form>
        </div>
    </div>

    @push('scripts')
        <script>
            const categorySelect = document.getElementById('snapshot-valve-category');
            const controlSection = document.getElementById('control-performance-section');
            const documentRevisionInput = document.getElementById('document-revision-input');
            const revisionNumberDisplay = document.getElementById('revision-number-display');
            const revisionDateInput = document.querySelector('input[name="datasheet_fields[revision][date]"]');
            const revisionDateDisplay = document.getElementById('revision-date-display');

            function updateRevisionMetadataDisplays() {
                const match = documentRevisionInput.value.match(/^Rev ([0-9]{1,6})$/);
                revisionNumberDisplay.textContent = match ? match[1] : '—';
                revisionDateDisplay.textContent = revisionDateInput.value || '—';
            }

            documentRevisionInput.addEventListener('input', updateRevisionMetadataDisplays);
            revisionDateInput.addEventListener('input', updateRevisionMetadataDisplays);
            updateRevisionMetadataDisplays();

            function updateControlPerformanceFields() {
                const isModulating = categorySelect.value === 'Control / Modulating';
                controlSection.classList.toggle('hidden', !isModulating);
                controlSection.querySelectorAll('input, select, textarea').forEach((field) => {
                    field.disabled = !isModulating;
                });
            }

            categorySelect.addEventListener('change', updateControlPerformanceFields);
            updateControlPerformanceFields();

            const fireSafeTestStandardSelect = document.getElementById('fire-safe-test-standard');
            const fireSafeOtherStandardRow = document.getElementById('fire-safe-test-standard-other-row');
            const fireSafeOtherStandardInput = document.getElementById('fire-safe-test-standard-other');

            function updateFireSafeStandardFields() {
                const isOther = fireSafeTestStandardSelect.value === 'Other';
                fireSafeOtherStandardRow.hidden = !isOther;
                fireSafeOtherStandardInput.disabled = !isOther;
                fireSafeOtherStandardInput.required = isOther;
            }

            fireSafeTestStandardSelect.addEventListener('change', updateFireSafeStandardFields);
            updateFireSafeStandardFields();

            const editorForm = document.getElementById('datasheet-editor');
            const datasheetEditorBody = document.getElementById('datasheet-editor-body');
            const editModeButton = document.getElementById('editor-mode-edit');
            const previewModeButton = document.getElementById('editor-mode-preview');
            const editorModeStatus = document.getElementById('editor-mode-status');
            const datasheetPreviewSection = document.getElementById('datasheet-preview-section');
            const previewFrame = document.getElementById('datasheet-preview-frame');
            const previewStatus = document.getElementById('datasheet-preview-status');
            const previewError = document.getElementById('datasheet-preview-error');
            const repeatableGroupUpdates = new Map();
            const removedBomRows = [];
            const bomRemovalStatus = editorForm.querySelector('[data-bom-removal-status]');

            function updateBomPresentation() {
                const bomSection = editorForm.querySelector('.bom-section');
                const catalogRows = [...bomSection.querySelectorAll('[data-bom-row]')];
                const activeCatalogRows = catalogRows.filter((row) => !row.hidden);

                activeCatalogRows.forEach((row, index) => {
                    row.dataset.rowIndex = String(index);
                    row.querySelectorAll('[name]').forEach((field) => {
                        field.name = field.name
                            .replace(/bom_materials\[\d+\]/, `bom_materials[${index}]`)
                            .replace(/snapshot_edits\[bom\]\[\d+\]/, `snapshot_edits[bom][${index}]`);
                    });
                });

                const canRemoveCatalogRow = activeCatalogRows.length > 1;
                catalogRows.forEach((row) => {
                    const removeButton = row.querySelector('[data-bom-remove]');
                    removeButton.disabled = !canRemoveCatalogRow;
                    removeButton.setAttribute('aria-disabled', String(removeButton.disabled));
                });

                let sequence = 1;
                bomSection.querySelectorAll('[data-bom-row], [data-repeatable-row="additional_bom_items"]').forEach((row) => {
                    if (row.hidden) {
                        return;
                    }

                    const sequenceCell = row.querySelector('td');
                    if (sequenceCell) {
                        sequenceCell.textContent = String(sequence);
                        sequence += 1;
                    }
                });

                bomRemovalStatus.hidden = removedBomRows.length === 0;
            }

            editorForm.querySelectorAll('[data-repeatable-add]').forEach((addButton) => {
                const group = addButton.dataset.repeatableAdd;
                const container = editorForm.querySelector(`[data-repeatable-container="${group}"]`);
                const template = document.getElementById(`${group}-template`);
                const addRow = container?.querySelector('[data-repeatable-add-row]');
                const templateRow = template?.content.firstElementChild;
                const maxRows = Number(addButton.dataset.repeatableMax);

                if (!container || !templateRow || !addRow || !Number.isInteger(maxRows) || maxRows < 1) {
                    throw new Error(`Repeatable row group "${group}" is not configured correctly.`);
                }

                let nextIndex = 0;
                const getRows = () => container.querySelectorAll(`[data-repeatable-row="${group}"]`);
                getRows().forEach((row) => {
                    const rowIndex = Number(row.dataset.rowIndex);
                    if (Number.isInteger(rowIndex) && rowIndex >= nextIndex) {
                        nextIndex = rowIndex + 1;
                    }
                });

                const updateAddButton = () => {
                    addButton.disabled = getRows().length >= maxRows;
                    addButton.setAttribute('aria-disabled', String(addButton.disabled));
                };
                repeatableGroupUpdates.set(group, updateAddButton);

                addButton.addEventListener('click', () => {
                    if (addButton.disabled) {
                        return;
                    }

                    const row = templateRow.cloneNode(true);
                    row.dataset.rowIndex = String(nextIndex);
                    row.querySelectorAll('[name]').forEach((field) => {
                        field.name = field.name.replace('__INDEX__', String(nextIndex));
                    });
                    nextIndex += 1;
                    container.insertBefore(row, addRow);
                    updateAddButton();
                    if (group === 'additional_bom_items') {
                        updateBomPresentation();
                    }
                    row.querySelector('input, select, textarea')?.focus();
                });

                updateAddButton();
            });

            editorForm.addEventListener('click', (event) => {
                if (!(event.target instanceof Element)) {
                    return;
                }

                const removeBomButton = event.target.closest('[data-bom-remove]');
                if (removeBomButton) {
                    const row = removeBomButton.closest('[data-bom-row]');
                    if (!row || removeBomButton.disabled) {
                        return;
                    }

                    row.hidden = true;
                    row.querySelectorAll('[name]').forEach((field) => {
                        field.disabled = true;
                    });
                    removedBomRows.push(row);
                    updateBomPresentation();

                    return;
                }

                const undoBomButton = event.target.closest('[data-bom-undo]');
                if (undoBomButton) {
                    const row = removedBomRows.pop();
                    if (!row) {
                        throw new Error('No removed catalog BOM row is available to restore.');
                    }

                    row.hidden = false;
                    row.querySelectorAll('[name]').forEach((field) => {
                        field.disabled = false;
                    });
                    updateBomPresentation();

                    return;
                }

                const removeButton = event.target.closest('[data-repeatable-remove]');
                if (!removeButton) {
                    return;
                }

                const group = removeButton.dataset.repeatableRemove;
                const row = removeButton.closest('[data-repeatable-row]');
                const updateAddButton = repeatableGroupUpdates.get(group);

                if (!row || !updateAddButton) {
                    throw new Error(`Repeatable row group "${group}" is not configured correctly.`);
                }

                row.remove();
                updateAddButton();
                if (group === 'additional_bom_items') {
                    updateBomPresentation();
                }
            });

            updateBomPresentation();

            function setEditorMode(mode) {
                const isEditMode = mode === 'edit';

                editorForm.dataset.mode = mode;
                datasheetEditorBody.hidden = !isEditMode;
                datasheetEditorBody.classList.toggle('hidden', !isEditMode);
                datasheetEditorBody.inert = !isEditMode;
                datasheetPreviewSection.hidden = isEditMode;
                datasheetPreviewSection.classList.toggle('hidden', isEditMode);
                editModeButton.setAttribute('aria-pressed', String(isEditMode));
                previewModeButton.setAttribute('aria-pressed', String(!isEditMode));
                editorModeStatus.textContent = isEditMode
                    ? 'Edit mode. Datasheet fields are editable.'
                    : 'Preview mode. Showing the generated PDF layout.';

                if (isEditMode) {
                    previewFrame.hidden = true;
                    previewFrame.removeAttribute('srcdoc');
                    previewError.hidden = true;
                    previewStatus.textContent = '';
                }
            }

            async function loadDatasheetPreview() {
                const formData = new FormData(editorForm);
                previewModeButton.disabled = true;
                previewModeButton.setAttribute('aria-busy', 'true');
                previewError.hidden = true;
                previewFrame.hidden = true;
                previewFrame.removeAttribute('srcdoc');
                setEditorMode('preview');
                previewStatus.textContent = 'Generating preview…';

                try {
                    const response = await fetch(previewModeButton.dataset.previewUrl, {
                        method: 'POST',
                        headers: {
                            'Accept': 'application/json',
                            'X-Requested-With': 'XMLHttpRequest',
                        },
                        body: formData,
                        credentials: 'same-origin',
                        cache: 'no-store',
                    });

                    if (!response.ok) {
                        if (response.status === 422) {
                            const result = await response.json();
                            const messages = Object.values(result.errors || {}).flat();
                            previewError.textContent = messages.length > 0
                                ? messages.join(' ')
                                : (result.message || 'Please correct the datasheet values and try again.');
                        } else {
                            previewError.textContent = response.status === 419
                                ? 'Your session has expired. Refresh the page and try again.'
                                : `Preview could not be generated (HTTP ${response.status}). Please try again.`;
                        }

                        previewError.hidden = false;
                        previewStatus.textContent = 'Preview unavailable.';

                        return;
                    }

                    previewFrame.srcdoc = await response.text();
                    previewFrame.hidden = false;
                    previewStatus.textContent = 'Preview ready.';
                } catch {
                    previewError.textContent = 'A network error interrupted preview generation. Please try again.';
                    previewError.hidden = false;
                    previewStatus.textContent = 'Preview unavailable.';
                } finally {
                    previewModeButton.disabled = false;
                    previewModeButton.removeAttribute('aria-busy');
                }
            }

            editModeButton.addEventListener('click', () => setEditorMode('edit'));
            previewModeButton.addEventListener('click', loadDatasheetPreview);
        </script>
    @endpush
</x-layouts.dashboard>
