<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class PublicContestSubmissionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'max:255'],
            'organizer' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255'],
            'category_id' => ['nullable', 'exists:categories,id'],
            'country_id' => ['nullable', 'exists:countries,id'],
            'logo' => ['nullable', 'image', 'max:4096'],
            'website' => ['required', 'url', 'max:255'],
            'deadline' => ['required', 'date', 'after_or_equal:today'],
            'teaser' => ['nullable', 'string', 'max:70'],
            'short_description' => ['required', 'string', 'max:240'],
            'description' => ['required', 'string', 'max:8000'],
            'fee_type' => ['required', 'in:free,paid'],
            'entry_fee' => ['nullable', 'numeric', 'min:0', 'required_if:fee_type,paid'],
            'currency' => ['nullable', 'string', 'size:3'],
            'prize' => ['required', 'string', 'max:255'],
            'eligibility' => ['required', 'string', 'max:3000'],
            'copyrights' => ['required', 'string', 'max:3000'],
            'backlink_url' => ['nullable', 'url', 'max:255'],
        ];
    }

    public function messages(): array
    {
        return [
            'entry_fee.required_if' => 'Please enter the fee amount for paid contests.',
        ];
    }
}
