@props(['valveModel' => null, 'taxGroups' => collect()])
@csrf
<div class="form-grid form-grid--2">
    <div><label for="name" class="form-label">Model name</label><input id="name" name="name" value="{{ old('name', $valveModel->name ?? '') }}" required maxlength="255" class="form-control">@error('name')<p class="form-error mt-1">{{ $message }}</p>@enderror</div>
    <div>
        <label for="valve_category" class="form-label">Valve Category</label>
        <select id="valve_category" name="valve_category" required class="tom-select form-control" data-searchable="true">
            <option value="">Select a valve category</option>
            @foreach ($valveCategories as $category)
                <option value="{{ $category->value }}" @selected(old('valve_category', $valveModel->valve_category ?? '') === $category->value)>{{ $category->value }}</option>
            @endforeach
        </select>
        @error('valve_category')<p class="form-error mt-1">{{ $message }}</p>@enderror
    </div>
    <div>
        <label for="valve_type" class="form-label">Valve Type</label>
        <select id="valve_type" name="valve_type" required class="tom-select form-control" data-searchable="true">
            <option value="">Select a valve type</option>
            @foreach ($valveTypes as $type)
                <option value="{{ $type->value }}" @selected(old('valve_type', $valveModel->valve_type ?? '') === $type->value)>{{ $type->value }}</option>
            @endforeach
        </select>
        @error('valve_type')<p class="form-error mt-1">{{ $message }}</p>@enderror
    </div>
    <div><label for="design_standard" class="form-label">Design standard</label><input id="design_standard" name="design_standard" list="design-standards" value="{{ old('design_standard', $valveModel->design_standard ?? '') }}" required maxlength="255" class="form-control"><datalist id="design-standards"><option value="API 600"><option value="API 6D"><option value="BS 1414"></datalist></div>
    <div><label for="testing_standard" class="form-label">Testing standard</label><input id="testing_standard" name="testing_standard" list="testing-standards" value="{{ old('testing_standard', $valveModel->testing_standard ?? '') }}" required maxlength="255" class="form-control"><datalist id="testing-standards"><option value="API 598"><option value="EN 12266-1"></datalist></div>
    <div><label for="hsn_code" class="form-label">HSN / SAC code <span class="text-muted">(optional)</span></label><input id="hsn_code" name="hsn_code" value="{{ old('hsn_code', $valveModel->hsn_code ?? '') }}" maxlength="20" placeholder="e.g. 84818030" class="form-control form-control--upper">@error('hsn_code')<p class="form-error mt-1">{{ $message }}</p>@enderror</div>
    <div><label for="default_tax_group_id" class="form-label">Default tax group <span class="text-muted">(optional)</span></label><select id="default_tax_group_id" name="default_tax_group_id" class="tom-select form-control" data-searchable="true"><option value="">Use tenant default</option>@foreach ($taxGroups as $taxGroup)<option value="{{ $taxGroup->id }}" @selected((string) old('default_tax_group_id', $valveModel->default_tax_group_id ?? '') === (string) $taxGroup->id)>{{ $taxGroup->name }} ({{ number_format((float) $taxGroup->total_rate, 2) }}%)</option>@endforeach</select>@error('default_tax_group_id')<p class="form-error mt-1">{{ $message }}</p>@enderror</div>
    <div><label for="face_to_face_standard" class="form-label">Face-to-face standard</label><input id="face_to_face_standard" name="face_to_face_standard" value="{{ old('face_to_face_standard', $valveModel->face_to_face_standard ?? '') }}" maxlength="255" class="form-control"></div>
    <div><label for="end_connection_standard" class="form-label">End connection standard</label><input id="end_connection_standard" name="end_connection_standard" value="{{ old('end_connection_standard', $valveModel->end_connection_standard ?? '') }}" maxlength="255" class="form-control"></div>
    <div class="section-band sm-col-span-2" style="padding: 1rem 0 0; border-bottom: 0; border-top: 1px solid var(--border-color);"><h2 class="section-heading">Reusable construction defaults</h2><p class="text-xs text-muted mt-1">Shared valve construction details; project-specific line size and operating values belong on each datasheet.</p></div>
    <div><label for="flange_facing_finish" class="form-label">Flange facing &amp; finish</label><input id="flange_facing_finish" name="flange_facing_finish" value="{{ old('flange_facing_finish', $valveModel->flange_facing_finish ?? '') }}" maxlength="255" class="form-control">@error('flange_facing_finish')<p class="form-error mt-1">{{ $message }}</p>@enderror</div>
    <div><label for="bonnet_cover_type" class="form-label">Bonnet / cover type</label><input id="bonnet_cover_type" name="bonnet_cover_type" value="{{ old('bonnet_cover_type', $valveModel->bonnet_cover_type ?? '') }}" maxlength="255" class="form-control">@error('bonnet_cover_type')<p class="form-error mt-1">{{ $message }}</p>@enderror</div>
    <div><label for="bore_port_configuration" class="form-label">Bore / port configuration</label><input id="bore_port_configuration" name="bore_port_configuration" value="{{ old('bore_port_configuration', $valveModel->bore_port_configuration ?? '') }}" maxlength="255" class="form-control">@error('bore_port_configuration')<p class="form-error mt-1">{{ $message }}</p>@enderror</div>
    <div><label for="flow_characteristic" class="form-label">Flow characteristic</label><input id="flow_characteristic" name="flow_characteristic" value="{{ old('flow_characteristic', $valveModel->flow_characteristic ?? '') }}" maxlength="100" class="form-control">@error('flow_characteristic')<p class="form-error mt-1">{{ $message }}</p>@enderror</div>
    <div><label for="seat_leakage_class" class="form-label">Default seat leakage class</label><input id="seat_leakage_class" name="seat_leakage_class" value="{{ old('seat_leakage_class', $valveModel->seat_leakage_class ?? '') }}" maxlength="100" class="form-control">@error('seat_leakage_class')<p class="form-error mt-1">{{ $message }}</p>@enderror</div>
    <div><label for="is_active" class="form-label">Status</label><select id="is_active" name="is_active" class="tom-select form-control"><option value="1" @selected((string)old('is_active', $valveModel->is_active ?? 1)==='1')>Active</option><option value="0" @selected((string)old('is_active', $valveModel->is_active ?? 1)==='0')>Inactive</option></select></div>
    <div><label for="schematic" class="form-label">Schematic</label><input id="schematic" name="schematic" type="file" accept="image/jpeg,image/png,image/webp" class="form-file-input">@error('schematic')<p class="form-error mt-1">{{ $message }}</p>@enderror</div>
</div>
