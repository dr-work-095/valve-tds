<dialog id="dimension-modal" class="app-dialog app-dialog--lg">
    <form method="POST" action="{{ route('tenant.valve-models.dimensions.store', $valveModel) }}">
        @csrf
        <div class="app-dialog-header app-dialog-header--bar">
            <h2 class="app-dialog-title">Add dimension</h2>
            <button type="button" data-close-modal="dimension-modal" class="app-dialog-close" aria-label="Close">&times;</button>
        </div>
        <div class="app-dialog-content form-grid form-grid--2">
            @foreach ([['size_inch','Size inch','size-inch-values','2"','required'],['size_dn','DN','size-dn-values','DN50',''],['pressure_class','Pressure class','pressure-class-values','Class 150','required'],['end_connection','End connection','end-connection-values','Flanged RF','required']] as $field)
                <div>
                    <label for="dimension_{{ $field[0] }}" class="form-label">{{ $field[1] }}</label>
                    <input id="dimension_{{ $field[0] }}" name="{{ $field[0] }}" list="{{ $field[2] }}" value="{{ old($field[0]) }}" maxlength="50" {{ $field[4] ? 'required' : '' }} class="form-control">
                    @error($field[0])<p class="form-error mt-1">{{ $message }}</p>@enderror
                </div>
            @endforeach
            <datalist id="size-inch-values"><option value="1/2&quot;"><option value="2&quot;"><option value="4&quot;"><option value="12&quot;"></datalist>
            <datalist id="size-dn-values"><option value="DN15"><option value="DN50"><option value="DN100"><option value="DN300"></datalist>
            <datalist id="pressure-class-values"><option value="Class 150"><option value="Class 300"><option value="Class 600"><option value="PN16"></datalist>
            <datalist id="end-connection-values"><option value="Flanged RF"><option value="Butt Weld"><option value="RTJ"><option value="Threaded"></datalist>
            @foreach ([['face_to_face_mm','Face-to-face mm'],['end_to_end_mm','End-to-end mm'],['flange_od_mm','Flange OD mm'],['center_to_top_mm','Center-to-top mm'],['weight_kg','Weight kg']] as $field)
                <div>
                    <label for="dimension_{{ $field[0] }}" class="form-label">{{ $field[1] }}</label>
                    <input id="dimension_{{ $field[0] }}" name="{{ $field[0] }}" type="number" min="0" step="0.01" value="{{ old($field[0]) }}" class="form-control">
                    @error($field[0])<p class="form-error mt-1">{{ $message }}</p>@enderror
                </div>
            @endforeach
        </div>
        <div class="app-dialog-footer">
            <button type="button" data-close-modal="dimension-modal" class="btn btn-outline-neutral">Cancel</button>
            <button type="submit" class="btn btn-primary btn-primary--solid">Add dimension</button>
        </div>
    </form>
</dialog>

<dialog id="bom-modal" class="app-dialog app-dialog--lg">
    <form method="POST" action="{{ route('tenant.valve-models.bom.store', $valveModel) }}">
        @csrf
        <div class="app-dialog-header app-dialog-header--bar">
            <h2 class="app-dialog-title">Add BOM row</h2>
            <button type="button" data-close-modal="bom-modal" class="app-dialog-close" aria-label="Close">&times;</button>
        </div>
        <div class="app-dialog-content form-grid form-grid--2">
            <div>
                <label for="bom_part_number" class="form-label">Part number</label>
                <input id="bom_part_number" name="part_number" type="number" min="1" value="{{ old('part_number') }}" required class="form-control">
                @error('part_number')<p class="form-error mt-1">{{ $message }}</p>@enderror
            </div>
            <div>
                <label for="bom_part_name" class="form-label">Part name</label>
                <input id="bom_part_name" name="part_name" list="bom-part-names" value="{{ old('part_name') }}" required maxlength="150" class="form-control">
                <datalist id="bom-part-names"><option value="Body"><option value="Bonnet"><option value="Wedge"><option value="Stem"><option value="Seat Ring"><option value="Ball"><option value="Gasket"><option value="Bolting"></datalist>
                @error('part_name')<p class="form-error mt-1">{{ $message }}</p>@enderror
            </div>
            <div>
                <label for="bom_component_group" class="form-label">Component group</label>
                <select id="bom_component_group" name="component_group" required class="tom-select form-control" data-searchable="true">
                    <option value="">Select component group</option>
                    @foreach ($componentGroups as $group)<option value="{{ $group->value }}" @selected(old('component_group') === $group->value)>{{ $group->value }}</option>@endforeach
                </select>
                @error('component_group')<p class="form-error mt-1">{{ $message }}</p>@enderror
            </div>
            <div>
                <label for="bom_quantity_per_valve" class="form-label">Quantity per valve</label>
                <input id="bom_quantity_per_valve" name="quantity_per_valve" type="number" min="0.001" max="9999999.999" step="0.001" value="{{ old('quantity_per_valve', '1') }}" required class="form-control">
                @error('quantity_per_valve')<p class="form-error mt-1">{{ $message }}</p>@enderror
            </div>
            <div>
                <label for="bom_unit" class="form-label">Unit</label>
                <input id="bom_unit" name="unit" value="{{ old('unit', 'ea') }}" maxlength="20" required class="form-control">
                @error('unit')<p class="form-error mt-1">{{ $message }}</p>@enderror
            </div>
            <div>
                <label for="bom_standard_material_id" class="form-label">Standard material</label>
                <select id="bom_standard_material_id" name="standard_material_id" required class="tom-select form-control" data-searchable="true">
                    <option value="">Select material</option>
                    @foreach ($materials as $material)<option value="{{ $material->id }}" @selected((string) old('standard_material_id') === (string) $material->id)>{{ $material->code }} - {{ $material->name }}</option>@endforeach
                </select>
                @error('standard_material_id')<p class="form-error mt-1">{{ $message }}</p>@enderror
            </div>
            <div>
                <label for="bom_optional_material_ids" class="form-label">Optional material overrides</label>
                <select id="bom_optional_material_ids" name="optional_material_ids[]" multiple size="5" class="tom-select form-control" data-searchable="true">
                    @foreach ($materials as $material)<option value="{{ $material->id }}" @selected(in_array((string) $material->id, array_map('strval', (array) old('optional_material_ids', []))))>{{ $material->code }} - {{ $material->name }}</option>@endforeach
                </select>
            </div>
            <div class="sm-col-span-2">
                <label for="bom_notes" class="form-label">Component notes</label>
                <textarea id="bom_notes" name="notes" rows="2" maxlength="2000" class="form-control">{{ old('notes') }}</textarea>
                @error('notes')<p class="form-error mt-1">{{ $message }}</p>@enderror
            </div>
        </div>
        <div class="app-dialog-footer">
            <button type="button" data-close-modal="bom-modal" class="btn btn-outline-neutral">Cancel</button>
            <button type="submit" class="btn btn-primary btn-primary--solid">Add BOM row</button>
        </div>
    </form>
</dialog>

@push('scripts')
<script>
    document.querySelectorAll('[data-open-modal]').forEach((button) => {
        button.addEventListener('click', () => document.getElementById(button.dataset.openModal)?.showModal());
    });
    document.querySelectorAll('[data-close-modal]').forEach((button) => {
        button.addEventListener('click', () => document.getElementById(button.dataset.closeModal)?.close());
    });
    const tabs = document.querySelectorAll('.model-tab');
    const panels = document.querySelectorAll('[data-tab-panel]');
    function activateTab(name) {
        tabs.forEach((tab) => {
            const active = tab.dataset.tab === name;
            tab.classList.toggle('is-active', active);
        });
        panels.forEach((panel) => panel.classList.toggle('hidden', panel.dataset.tabPanel !== name));
    }
    tabs.forEach((tab) => tab.addEventListener('click', () => activateTab(tab.dataset.tab)));
    activateTab(window.location.hash.replace('#', '') || 'details');
    @if ($errors->hasAny(['size_inch','size_dn','pressure_class','end_connection','face_to_face_mm','end_to_end_mm','flange_od_mm','center_to_top_mm','weight_kg']))
        activateTab('dimensions');
        document.getElementById('dimension-modal')?.showModal();
    @elseif ($errors->hasAny(['part_number','part_name','component_group','quantity_per_valve','unit','notes','standard_material_id','optional_material_ids']))
        activateTab('bom');
        document.getElementById('bom-modal')?.showModal();
    @endif
</script>
@endpush
