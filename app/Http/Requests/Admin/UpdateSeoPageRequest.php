<?php

namespace App\Http\Requests\Admin;

use App\Models\SeoPage;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateSeoPageRequest extends FormRequest
{
    public function authorize(): bool
    {
        return auth('admin')->check() && auth('admin')->user()->isSuperAdmin();
    }

    public function rules(): array
    {
        return [
            'meta_title' => ['nullable', 'string', 'max:160'],
            'meta_description' => ['nullable', 'string', 'max:320'],
            'meta_keywords' => ['nullable', 'string', 'max:255'],
            'canonical_url' => ['nullable', 'url', 'max:500'],
            'robots' => ['required', 'string', Rule::in(array_keys(SeoPage::ROBOTS_OPTIONS))],
            'og_title' => ['nullable', 'string', 'max:160'],
            'og_description' => ['nullable', 'string', 'max:320'],
            'og_image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'remove_og_image' => ['nullable', 'boolean'],
            'schema_json' => [
                'nullable',
                'string',
                function (string $attribute, mixed $value, \Closure $fail): void {
                    if ($value === null || trim((string) $value) === '') {
                        return;
                    }
                    json_decode((string) $value, true);
                    if (json_last_error() !== JSON_ERROR_NONE) {
                        $fail('Schema JSON must be valid JSON.');
                    }
                },
            ],
        ];
    }
}
