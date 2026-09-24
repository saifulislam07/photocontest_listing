<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class CountryRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('Manage content') ?? false;
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'slug' => Str::slug((string) ($this->input('slug') ?: $this->input('name'))),
            'iso_code' => $this->filled('iso_code') ? Str::upper(trim((string) $this->input('iso_code'))) : null,
        ]);
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'slug' => ['required', 'string', 'max:255', Rule::unique('countries', 'slug')->ignore($this->route('country'))],
            'iso_code' => ['nullable', 'string', 'alpha', 'between:2,3'],
            'is_active' => ['sometimes', 'boolean'],
        ];
    }
}
