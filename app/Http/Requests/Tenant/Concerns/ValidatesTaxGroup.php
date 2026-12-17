<?php

namespace App\Http\Requests\Tenant\Concerns;

use App\Enums\TaxComponentScope;
use App\Models\TaxGroup;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

trait ValidatesTaxGroup
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $code = trim((string) $this->input('code', ''));
        $components = [];

        foreach (array_values((array) $this->input('components', [])) as $index => $component) {
            if (! is_array($component)) {
                continue;
            }

            $componentCode = trim((string) ($component['code'] ?? ''));
            $components[] = [
                'name' => trim((string) ($component['name'] ?? '')),
                'code' => $componentCode !== '' ? strtoupper($componentCode) : null,
                'rate' => $component['rate'] ?? null,
                'scope' => trim((string) ($component['scope'] ?? '')),
                'sort_order' => $component['sort_order'] ?? ($index + 1),
            ];
        }

        $this->merge([
            'name' => trim((string) $this->input('name', '')),
            'code' => $code !== '' ? $code : null,
            'description' => trim((string) $this->input('description', '')) ?: null,
            'is_default' => $this->boolean('is_default'),
            'is_active' => $this->has('is_active') ? $this->boolean('is_active') : true,
            'sort_order' => $this->filled('sort_order') ? (int) $this->input('sort_order') : 0,
            'components' => $components,
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    protected function taxGroupRules(?int $ignoreTaxGroupId = null): array
    {
        $nameUnique = Rule::unique('tenant.tax_groups', 'name')->whereNull('deleted_at');
        $codeUnique = Rule::unique('tenant.tax_groups', 'code')->whereNull('deleted_at');

        if ($ignoreTaxGroupId !== null) {
            $nameUnique->ignore($ignoreTaxGroupId);
            $codeUnique->ignore($ignoreTaxGroupId);
        }

        return [
            'name' => ['required', 'string', 'max:100', $nameUnique],
            'code' => ['nullable', 'string', 'max:50', $codeUnique],
            'description' => ['nullable', 'string', 'max:255'],
            'is_default' => ['required', 'boolean'],
            'is_active' => ['required', 'boolean'],
            'sort_order' => ['required', 'integer', 'min:0', 'max:65535'],
            'components' => ['required', 'array', 'min:1', 'max:20'],
            'components.*.name' => ['required', 'string', 'max:50'],
            'components.*.code' => ['nullable', 'string', 'max:30'],
            'components.*.rate' => ['required', 'numeric', 'min:0', 'max:100'],
            'components.*.scope' => ['required', Rule::in(TaxComponentScope::values())],
            'components.*.sort_order' => ['nullable', 'integer', 'min:0', 'max:65535'],
        ];
    }

    public function after(): array
    {
        return [
            function (Validator $validator): void {
                if ($validator->errors()->isNotEmpty()) {
                    return;
                }

                $components = (array) $this->input('components', []);
                $summary = TaxGroup::summarizeComponentRates($components);

                if ($summary['has_intra'] && $summary['has_inter'] && $summary['intra'] !== $summary['inter']) {
                    $validator->errors()->add(
                        'components',
                        "Intra-state component sum ({$summary['intra']}%) must match inter-state component sum ({$summary['inter']}%).",
                    );
                }

                if ($summary['intra'] > 100 || $summary['inter'] > 100) {
                    $validator->errors()->add(
                        'components',
                        'Combined tax component rates for a supply scope cannot exceed 100%.',
                    );
                }

                if ($this->boolean('is_default') && ! $this->boolean('is_active')) {
                    $validator->errors()->add(
                        'is_default',
                        'An inactive tax group cannot be set as the default tax group.',
                    );
                }
            },
        ];
    }
}
