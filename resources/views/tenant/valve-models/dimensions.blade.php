<x-layouts.dashboard :page-title="'Dimension matrix'" :admin-mode="false" :tenant="$tenant" :user="$user">
    <div class="page-container--compact">
        <div class="report-head-row">
            <div>
                <h1 class="page-title">Dimension matrix</h1>
                <p class="page-subtitle">{{ $valveModel->name }}</p>
            </div>
            <a href="{{ route('tenant.valve-models.edit', $valveModel) }}" class="text-link text-sm font-semibold">Back to model</a>
        </div>
        @if (session('status')) <div class="alert alert-success mb-4">{{ session('status') }}</div> @endif
        <form method="POST" action="{{ route('tenant.valve-models.dimensions.store', $valveModel) }}" class="form-card form-grid form-grid--3 mb-4" style="margin-top: 0;">
            @csrf
            @foreach ([['size_inch','Size inch','required'],['size_dn','DN'],['pressure_class','Pressure class','required'],['end_connection','End connection','required']] as $field)
                <div>
                    <label for="{{ $field[0] }}" class="form-label">{{ $field[1] }}</label>
                    <input id="{{ $field[0] }}" name="{{ $field[0] }}" value="{{ old($field[0]) }}" {{ ($field[2] ?? '') === 'required' ? 'required' : '' }} maxlength="50" list="{{ str_replace('_','-', $field[0]) }}-values" class="form-control">
                    @error($field[0])<p class="form-error mt-1">{{ $message }}</p>@enderror
                </div>
            @endforeach
            <datalist id="size-inch-values"><option value="1/2&quot;"><option value="2&quot;"><option value="4&quot;"><option value="12&quot;"></datalist>
            <datalist id="size-dn-values"><option value="DN15"><option value="DN50"><option value="DN100"><option value="DN300"></datalist>
            <datalist id="pressure-class-values"><option value="Class 150"><option value="Class 300"><option value="Class 600"><option value="PN16"></datalist>
            <datalist id="end-connection-values"><option value="Flanged RF"><option value="Butt Weld"><option value="RTJ"><option value="Threaded"></datalist>
            @foreach ([['face_to_face_mm','Face-to-face mm'],['end_to_end_mm','End-to-end mm'],['flange_od_mm','Flange OD mm'],['center_to_top_mm','Center-to-top mm'],['weight_kg','Weight kg']] as $field)
                <div>
                    <label for="{{ $field[0] }}" class="form-label">{{ $field[1] }}</label>
                    <input id="{{ $field[0] }}" name="{{ $field[0] }}" type="number" min="0" step="0.01" value="{{ old($field[0]) }}" class="form-control">
                    @error($field[0])<p class="form-error mt-1">{{ $message }}</p>@enderror
                </div>
            @endforeach
            <div class="sm-col-span-2 lg-col-span-2">
                <button type="submit" class="btn btn-primary btn-primary--solid">Add dimension</button>
            </div>
        </form>
        <div class="table-scroll">
            <table class="data-table data-table--report">
                <thead><tr><th>Size</th><th>DN</th><th>Class</th><th>End</th><th>Face-to-face</th><th>Weight</th><th>Actions</th></tr></thead>
                <tbody>
                    @forelse ($dimensions as $dimension)
                        <tr>
                            <td>{{ $dimension->size_inch }}</td><td>{{ $dimension->size_dn ?: '-' }}</td>
                            <td>{{ $dimension->pressure_class }}</td><td>{{ $dimension->end_connection }}</td>
                            <td>{{ $dimension->face_to_face_mm !== null ? number_format((float) $dimension->face_to_face_mm, 2).' mm' : '-' }}</td>
                            <td>{{ $dimension->weight_kg !== null ? number_format((float) $dimension->weight_kg, 2).' kg' : '-' }}</td>
                            <td>
                                <form method="POST" action="{{ route('tenant.valve-models.dimensions.destroy', [$valveModel, $dimension]) }}">
                                    @csrf @method('DELETE')
                                    <button type="submit" class="table-action-link table-action-link--danger">Delete</button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="report-cell-empty">No dimensions configured.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</x-layouts.dashboard>
