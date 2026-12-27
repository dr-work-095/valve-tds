@php
    $valueOrDash = fn (mixed $value): mixed => filled($value) ? $value : '—';
    $formatNumber = fn (mixed $value, string $unit = ''): string => $value === null || $value === ''
        ? '—'
        : number_format((float) $value, 2).' '.$unit;
    $formatExtraValue = fn (mixed $value): string => is_scalar($value)
        ? (string) $value
        : (json_encode($value, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?: '—');
    $modelDetails = [
        'Valve category' => $valveModel->valve_category,
        'Valve type' => $valveModel->valve_type,
        'Design standard' => $valveModel->design_standard,
        'Testing standard' => $valveModel->testing_standard,
        'HSN / SAC code' => $valveModel->hsn_code,
        'Default tax group' => $valveModel->defaultTaxGroup
            ? $valveModel->defaultTaxGroup->name.' ('.number_format((float) $valveModel->defaultTaxGroup->total_rate, 2).'%)'
            : null,
        'Face-to-face standard' => $valveModel->face_to_face_standard,
        'End connection standard' => $valveModel->end_connection_standard,
        'Flange facing & finish' => $valveModel->flange_facing_finish,
        'Bonnet / cover type' => $valveModel->bonnet_cover_type,
        'Bore / port configuration' => $valveModel->bore_port_configuration,
        'Flow characteristic' => $valveModel->flow_characteristic,
        'Seat leakage class' => $valveModel->seat_leakage_class,
        'Status' => $valveModel->is_active ? 'Active' : 'Inactive',
    ];
@endphp

<x-layouts.dashboard :page-title="'View valve model'" :admin-mode="false" :tenant="$tenant" :user="$user">
    <div class="page-container--compact section-stack">
        <header class="page-header" style="padding: 0 0 1.5rem;">
            <div>
                <a href="{{ route('tenant.valve-models.index') }}" class="text-link text-sm font-medium">
                    &larr; Back to valve models
                </a>
                <div class="inline-row mt-3">
                    <h1 class="page-title">{{ $valveModel->name }}</h1>
                    <span @class([
                        'badge',
                        'badge-emerald' => $valveModel->is_active,
                        'badge-slate' => ! $valveModel->is_active,
                    ])>
                        {{ $valveModel->is_active ? 'Active' : 'Inactive' }}
                    </span>
                </div>
                <p class="page-subtitle">Valve model details, dimensions, and bill of materials.</p>
            </div>
            <a href="{{ route('tenant.valve-models.edit', $valveModel) }}" class="btn btn-primary btn-primary--solid">
                Edit valve model
            </a>
        </header>

        <section class="panel" style="overflow: hidden;">
            <div class="panel-header">
                <h2 class="panel-title">Valve details</h2>
            </div>
            <dl class="meta-grid meta-grid--3" style="padding: 1.25rem;">
                @foreach ($modelDetails as $label => $value)
                    <div>
                        <dt class="kpi-label">{{ $label }}</dt>
                        <dd class="mt-1 wrap-anywhere text-sm font-medium text-primary-strong">{{ $valueOrDash($value) }}</dd>
                    </div>
                @endforeach
            </dl>
            @if (is_array($valveModel->custom_attributes) && $valveModel->custom_attributes !== [])
                <div style="border-top: 1px solid var(--border-color); padding: 1rem 1.25rem;">
                    <h3 class="report-subheading">Additional attributes</h3>
                    <dl class="meta-grid meta-grid--3 mt-3">
                        @foreach ($valveModel->custom_attributes as $key => $value)
                            <div>
                                <dt class="kpi-label">{{ \Illuminate\Support\Str::headline((string) $key) }}</dt>
                                <dd class="mt-1 wrap-anywhere text-sm text-primary-strong">{{ $formatExtraValue($value) }}</dd>
                            </div>
                        @endforeach
                    </dl>
                </div>
            @endif
            @if ($schematicUrl)
                <div style="border-top: 1px solid var(--border-color); padding: 1rem 1.25rem;">
                    <h3 class="report-subheading">Schematic</h3>
                    <img src="{{ $schematicUrl }}" alt="Schematic for {{ $valveModel->name }}" style="margin-top: 0.75rem; max-height: 24rem; max-width: 100%; border-radius: var(--radius-md); border: 1px solid var(--border-color); object-fit: contain;">
                </div>
            @endif
        </section>

        <section class="panel" style="overflow: hidden;">
            <div class="panel-header">
                <div>
                    <h2 class="panel-title">Dimensions</h2>
                    <p class="panel-subtitle">{{ $valveModel->dimensions->count() }} configured</p>
                </div>
            </div>
            <div class="table-scroll">
                <table class="data-table data-table--report" style="min-width: 1050px;">
                    <thead>
                        <tr>
                            <th>Size</th>
                            <th>DN</th>
                            <th>Pressure class</th>
                            <th>End connection</th>
                            <th>Face-to-face</th>
                            <th>End-to-end</th>
                            <th>Flange OD</th>
                            <th>Center-to-top</th>
                            <th>Weight</th>
                            <th>Additional dimensions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($valveModel->dimensions as $dimension)
                            <tr>
                                <td>{{ $valueOrDash($dimension->size_inch) }}</td>
                                <td>{{ $valueOrDash($dimension->size_dn) }}</td>
                                <td>{{ $valueOrDash($dimension->pressure_class) }}</td>
                                <td>{{ $valueOrDash($dimension->end_connection) }}</td>
                                <td>{{ $formatNumber($dimension->face_to_face_mm, 'mm') }}</td>
                                <td>{{ $formatNumber($dimension->end_to_end_mm, 'mm') }}</td>
                                <td>{{ $formatNumber($dimension->flange_od_mm, 'mm') }}</td>
                                <td>{{ $formatNumber($dimension->center_to_top_mm, 'mm') }}</td>
                                <td>{{ $formatNumber($dimension->weight_kg, 'kg') }}</td>
                                <td>
                                    @forelse ($dimension->extra_dimensions ?? [] as $key => $value)
                                        <div>{{ \Illuminate\Support\Str::headline((string) $key) }}: {{ $formatExtraValue($value) }}</div>
                                    @empty
                                        —
                                    @endforelse
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="10" class="report-cell-empty">No dimensions configured.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>

        <section class="panel" style="overflow: hidden;">
            <div class="panel-header">
                <div>
                    <h2 class="panel-title">Bill of materials</h2>
                    <p class="panel-subtitle">{{ $valveModel->bomTemplates->count() }} configured parts</p>
                </div>
            </div>
            <div class="table-scroll">
                <table class="data-table data-table--report" style="min-width: 1050px;">
                    <thead>
                        <tr>
                            <th>Part no.</th>
                            <th>Component</th>
                            <th>Group</th>
                            <th>Quantity</th>
                            <th>Standard material</th>
                            <th>Optional materials</th>
                            <th>Notes</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($valveModel->bomTemplates as $bom)
                            <tr style="vertical-align: top;">
                                <td>{{ $bom->part_number }}</td>
                                <td class="font-medium">{{ $bom->part_name }}</td>
                                <td>{{ $valueOrDash($bom->component_group) }}</td>
                                <td>{{ rtrim(rtrim(number_format((float) $bom->quantity_per_valve, 3), '0'), '.') }} {{ $bom->unit }}</td>
                                <td>
                                    @if ($bom->standardMaterial)
                                        <div class="font-medium">{{ $bom->standardMaterial->code }} — {{ $bom->standardMaterial->name }}</div>
                                    @else
                                        —
                                    @endif
                                </td>
                                <td>
                                    @forelse ((array) $bom->optional_material_ids as $materialId)
                                        @php($material = $optionalMaterials->get((int) $materialId))
                                        @if ($material)
                                            <div class="font-medium">{{ $material->code }} — {{ $material->name }}</div>
                                        @else
                                            <div>Unavailable material ({{ $materialId }})</div>
                                        @endif
                                    @empty
                                        —
                                    @endforelse
                                </td>
                                <td class="whitespace-pre-line">{{ $valueOrDash($bom->notes) }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="7" class="report-cell-empty">No BOM materials configured.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>
    </div>
</x-layouts.dashboard>
