<?php

namespace App\Http\Requests\Admin;

use App\Models\Plan;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class UpdatePlanRequest extends FormRequest
{
    public function authorize(): bool
    {
        $plan = $this->route('plan');

        return $plan instanceof Plan
            && ($this->user('admin')?->can('update', $plan) ?? false);
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:5000'],
            'amount' => ['required', 'numeric', 'decimal:0,2', 'min:0', 'max:9999999999.99'],
            'interval_unit' => ['required', 'in:day,week,month,year'],
            'interval_count' => ['required', 'integer', 'min:1', 'max:120'],
            'is_trial' => ['required', 'boolean'],
            'active_users_limit' => ['nullable', 'integer', 'min:0', 'max:100000'],
            'active_valve_models_limit' => ['nullable', 'integer', 'min:0', 'max:100000'],
            'monthly_pdfs_limit' => ['nullable', 'integer', 'min:0', 'max:100000'],
            'is_active' => ['required', 'boolean'],
            'sort_order' => ['required', 'integer', 'min:0', 'max:65535'],
        ];
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'is_trial' => $this->boolean('is_trial'),
            'is_active' => $this->boolean('is_active'),
        ]);
    }

    /**
     * @return array<int, \Closure(Validator): void>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                if ($validator->errors()->hasAny(['amount', 'interval_unit', 'is_trial'])) {
                    return;
                }

                if (! $this->boolean('is_trial')) {
                    return;
                }

                if ((float) $this->input('amount') !== 0.0) {
                    $validator->errors()->add('amount', 'Trial plans must have a price of INR 0.00.');
                }

                if ($this->input('interval_unit') !== 'day') {
                    $validator->errors()->add('interval_unit', 'Trial plans must use a day-based interval.');
                }
            },
        ];
    }
}
