<?php

namespace App\Http\Requests\Tenant;

use Illuminate\Validation\Rule;

class PreviewGeneratedDatasheetRequest extends StoreGeneratedDatasheetRequest
{
    public function rules(): array
    {
        $rules = parent::rules();
        $rules['client_name'] = ['nullable', 'string', 'max:255'];
        $rules['document_revision'] = ['nullable', 'string', 'max:10', 'regex:/\ARev [0-9]{1,6}\z/'];
        $rules['draft_id'] = ['required', 'uuid', Rule::in([(string) $this->route('draft')])];
        $rules['datasheet_fields.revision'] = ['nullable', 'array:date,description,prepared_by,checked_by,approved_by'];
        $rules['datasheet_fields.revision.date'] = ['nullable', 'date_format:Y-m-d'];

        return $rules;
    }
}
