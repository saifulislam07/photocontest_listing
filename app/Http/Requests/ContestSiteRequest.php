<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ContestSiteRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('Manage contest sites') ?? false;
    }

    protected function prepareForValidation(): void
    {
        if ($this->filled('url')) {
            $this->merge(['url' => rtrim(trim((string) $this->input('url')), '/')]);
        }
    }

    public function rules(): array
    {
        $siteId = $this->route('contest_site')?->id ?? $this->route('contest_site');

        return [
            'name' => ['required', 'string', 'max:255'],
            'url' => ['required', 'url', 'max:255', Rule::unique('contest_sites', 'url')->ignore($siteId)],
            'category' => ['nullable', 'string', 'max:255'],
            'notes' => ['nullable', 'string'],
            'is_active' => ['sometimes', 'boolean'],
            'last_reviewed_at' => ['nullable', 'date'],
        ];
    }
}
