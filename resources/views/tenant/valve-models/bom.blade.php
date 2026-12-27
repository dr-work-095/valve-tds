<x-layouts.dashboard :page-title="'BOM template'" :admin-mode="false" :tenant="$tenant" :user="$user">
    <div class="page-container--compact">
        <div class="report-head-row">
            <div><h1 class="page-title">BOM template</h1><p class="page-subtitle">{{ $valveModel->name }}</p></div>
            <a href="{{ route('tenant.valve-models.edit', $valveModel) }}" class="text-link text-sm font-semibold">Back to model</a>
        </div>
        @if (session('status')) <div class="alert alert-success mb-4">{{ session('status') }}</div> @endif
        <form method="POST" action="{{ route('tenant.valve-models.bom.store', $valveModel) }}" class="form-card form-grid form-grid--2 mb-4" style="margin-top: 0;">
            @csrf
            <div><label for="part_number" class="form-label">Part number</label><input id="part_number" name="part_number" type="number" min="1" value="{{ old('part_number') }}" required class="form-control">@error('part_number')<p class="form-error mt-1">{{ $message }}</p>@enderror</div>
            <div><label for="part_name" class="form-label">Part name</label><input id="part_name" name="part_name" list="part-names" value="{{ old('part_name') }}" required maxlength="150" class="form-control"><datalist id="part-names"><option value="Body"><option value="Bonnet"><option value="Wedge"><option value="Stem"><option value="Seat Ring"><option value="Ball"><option value="Gasket"><option value="Bolting"></datalist>@error('part_name')<p class="form-error mt-1">{{ $message }}</p>@enderror</div>
            <div><label for="standard_material_id" class="form-label">Standard material</label><select id="standard_material_id" name="standard_material_id" required class="tom-select form-control" data-searchable="true"><option value="">Select material</option>@foreach ($materials as $material)<option value="{{ $material->id }}" @selected((string) old('standard_material_id') === (string) $material->id)>{{ $material->code }} - {{ $material->name }}</option>@endforeach</select>@error('standard_material_id')<p class="form-error mt-1">{{ $message }}</p>@enderror</div>
            <div>
                <label for="optional_material_ids" class="form-label">Optional material overrides</label>
                <select id="optional_material_ids" name="optional_material_ids[]" multiple size="5" class="tom-select form-control" data-searchable="true">@foreach ($materials as $material)<option value="{{ $material->id }}" @selected(in_array((string) $material->id, array_map('strval', (array) old('optional_material_ids', []))))>{{ $material->code }} - {{ $material->name }}</option>@endforeach</select>
            </div>
            <div class="sm-col-span-2"><button type="submit" class="btn btn-primary btn-primary--solid">Add BOM row</button></div>
        </form>
        <div class="table-scroll">
            <table class="data-table data-table--report">
                <thead><tr><th>Part</th><th>Name</th><th>Standard material</th><th>Actions</th></tr></thead>
                <tbody>
                    @forelse ($bomRows as $bom)
                        <tr><td>{{ $bom->part_number }}</td><td>{{ $bom->part_name }}</td><td>{{ $bom->standardMaterial?->code ?: '-' }}</td><td><form method="POST" action="{{ route('tenant.valve-models.bom.destroy', [$valveModel, $bom]) }}">@csrf @method('DELETE')<button type="submit" class="table-action-link table-action-link--danger">Delete</button></form></td></tr>
                    @empty
                        <tr><td colspan="4" class="report-cell-empty">No BOM rows configured.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</x-layouts.dashboard>
