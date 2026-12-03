<?php

namespace App\Http\Requests\Admin;

use App\Models\Redirect;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreRedirectRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('seo.manage_technical') ?? false;
    }

    protected function prepareForValidation(): void
    {
        if (is_string($this->input('source_path'))) {
            $this->merge([
                'source_path' => Redirect::normalizePath($this->input('source_path')),
            ]);
        }
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'source_path' => ['required', 'string', 'max:500', Rule::unique('redirects', 'source_path')],
            'destination_url' => ['required', 'string', 'max:2048', 'regex:/^(\/|https?:\/\/)/i'],
            'status_code' => ['required', 'integer', Rule::in([301, 302])],
            'is_active' => ['sometimes', 'boolean'],
        ];
    }
}
