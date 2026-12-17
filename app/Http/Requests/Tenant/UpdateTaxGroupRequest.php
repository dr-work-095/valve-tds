<?php

namespace App\Http\Requests\Tenant;

use App\Http\Requests\Tenant\Concerns\ValidatesTaxGroup;
use Illuminate\Foundation\Http\FormRequest;

class UpdateTaxGroupRequest extends FormRequest
{
    use ValidatesTaxGroup;

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $taxGroupId = (int) $this->route('taxGroup');

        return $this->taxGroupRules($taxGroupId);
    }
}
