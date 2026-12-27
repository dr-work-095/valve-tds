<x-layouts.dashboard :page-title="'Edit valve model'" :admin-mode="false" :tenant="$tenant" :user="$user">
    <div class="page-container--compact">
        <h1 class="page-title mt-3 mb-4">Edit valve model</h1>
        @if (session('status'))
            <div class="alert alert-success mb-4">{{ session('status') }}</div>
        @endif
        @if ($readiness_missing !== [])
            <div class="alert alert-warning mb-4">
                <p class="font-semibold">This model is not ready for selection.</p>
                <ul class="report-bullet-list">@foreach ($readiness_missing as $requirement)<li>{{ $requirement }}</li>@endforeach</ul>
            </div>
        @endif
        <div class="tabs-bar">
            <nav class="tabs-list" aria-label="Valve model sections">
                <button type="button" data-tab="details" class="model-tab tab-btn is-active">Model details</button>
                <button type="button" data-tab="dimensions" id="dimensions" class="model-tab tab-btn">Dimensions</button>
                <button type="button" data-tab="bom" id="bom" class="model-tab tab-btn">BOM</button>
            </nav>
        </div>
        <div data-tab-panel="details" class="tab-panel panel panel-body">
            <form method="POST" action="{{ route('tenant.valve-models.update', $valveModel) }}" enctype="multipart/form-data">
                @method('PUT')
                @include('tenant.valve-models.form', ['valveModel' => $valveModel])
                <div class="sticky-save-bar">
                    <a href="{{ route('tenant.valve-models.index') }}" class="btn btn-outline-neutral">Cancel</a>
                    <button type="submit" class="btn btn-primary btn-primary--solid">Save valve model</button>
                </div>
            </form>
        </div>
        <div data-tab-panel="dimensions" class="tab-panel panel panel-body hidden">
            <div class="report-head-row">
                <h2 class="report-heading">Dimension matrix</h2>
                <button type="button" data-open-modal="dimension-modal" class="btn btn-primary btn-primary--solid btn-sm">Add dimension</button>
            </div>
            <div class="table-scroll">
                <table class="data-table data-table--report">
                    <thead><tr><th>Size</th><th>DN</th><th>Class</th><th>End connection</th><th>Face-to-face</th><th>End-to-end</th><th>Flange OD</th><th>Center-to-top</th><th>Weight</th><th>Actions</th></tr></thead>
                    <tbody>
                        @forelse ($dimensions as $dimension)
                            <tr>
                                <td>{{ $dimension->size_inch }}</td>
                                <td>{{ $dimension->size_dn ?: '-' }}</td>
                                <td>{{ $dimension->pressure_class }}</td>
                                <td>{{ $dimension->end_connection }}</td>
                                <td>{{ $dimension->face_to_face_mm !== null ? number_format((float) $dimension->face_to_face_mm, 2).' mm' : '-' }}</td>
                                <td>{{ $dimension->end_to_end_mm !== null ? number_format((float) $dimension->end_to_end_mm, 2).' mm' : '-' }}</td>
                                <td>{{ $dimension->flange_od_mm !== null ? number_format((float) $dimension->flange_od_mm, 2).' mm' : '-' }}</td>
                                <td>{{ $dimension->center_to_top_mm !== null ? number_format((float) $dimension->center_to_top_mm, 2).' mm' : '-' }}</td>
                                <td>{{ $dimension->weight_kg !== null ? number_format((float) $dimension->weight_kg, 2).' kg' : '-' }}</td>
                                <td>
                                    <form method="POST" action="{{ route('tenant.valve-models.dimensions.destroy', [$valveModel, $dimension]) }}">
                                        @csrf @method('DELETE')
                                        <button type="submit" class="table-action-link table-action-link--danger">Delete</button>
                                    </form>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="10" class="report-cell-empty">No dimensions configured.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
        <div data-tab-panel="bom" class="tab-panel panel panel-body hidden">
            <div class="report-head-row">
                <h2 class="report-heading">Bill of materials</h2>
                <button type="button" data-open-modal="bom-modal" class="btn btn-primary btn-primary--solid btn-sm">Add BOM row</button>
            </div>
            <div class="table-scroll">
                <table class="data-table data-table--report">
                    <thead><tr><th>Part</th><th>Component group</th><th>Name</th><th>Qty / unit</th><th>Standard material</th><th>Notes</th><th>Actions</th></tr></thead>
                    <tbody>
                        @forelse ($bomRows as $bom)
                            <tr>
                                <td>{{ $bom->part_number }}</td>
                                <td>{{ $bom->component_group ?: '-' }}</td>
                                <td>{{ $bom->part_name }}</td>
                                <td>{{ rtrim(rtrim(number_format((float) $bom->quantity_per_valve, 3), '0'), '.') }} {{ $bom->unit }}</td>
                                <td>{{ $bom->standardMaterial?->code ?: '-' }}</td>
                                <td>{{ $bom->notes ?: '-' }}</td>
                                <td>
                                    <form method="POST" action="{{ route('tenant.valve-models.bom.destroy', [$valveModel, $bom]) }}">
                                        @csrf @method('DELETE')
                                        <button type="submit" class="table-action-link table-action-link--danger">Delete</button>
                                    </form>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="7" class="report-cell-empty">No BOM rows configured.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
    @include('tenant.valve-models.modals', ['valveModel' => $valveModel, 'materials' => $materials, 'componentGroups' => $componentGroups])
</x-layouts.dashboard>
