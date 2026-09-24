<?php

namespace App\Http\Requests;

use App\Models\Contest;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class ContestRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return $this->user()?->can('Manage contests') ?? false;
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'submission_url' => $this->normalizeUrl($this->input('submission_url')),
            'official_url' => $this->normalizeUrl($this->input('official_url')),
            'source_url' => $this->normalizeUrl($this->input('source_url')),
        ]);
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $contestId = $this->route('contest');

        return [
            'category_id' => ['nullable', 'exists:categories,id'],
            'country_id' => ['nullable', 'exists:countries,id'],
            'title' => ['required', 'string', 'max:255'],
            'organizer' => ['nullable', 'string', 'max:255'],
            'entry_fee' => ['nullable', 'numeric', 'min:0'],
            'currency' => ['nullable', 'string', 'size:3'],
            'prize' => ['nullable', 'string', 'max:255'],
            'deadline' => ['nullable', 'date'],
            'submission_url' => ['nullable', 'url', 'max:255', Rule::unique('contests', 'submission_url')->ignore($contestId)],
            'official_url' => ['nullable', 'url', 'max:255', Rule::unique('contests', 'official_url')->ignore($contestId)],
            'source_url' => ['nullable', 'url', 'max:255', Rule::unique('contests', 'source_url')->ignore($contestId)],
            'description' => ['nullable', 'string'],
            'rules' => ['nullable', 'string'],
            'eligibility' => ['nullable', 'string'],
            'banner' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120', 'dimensions:min_width=600,min_height=300'],
            'remove_banner' => ['sometimes', 'boolean'],
            'is_featured' => ['sometimes', 'boolean'],
            'is_slider' => ['sometimes', 'boolean'],
            'seo_title' => ['nullable', 'string', 'max:255'],
            'seo_description' => ['nullable', 'string'],
            'seo_keywords' => ['nullable', 'string'],
            'status' => ['required', 'in:pending,published,archived,rejected'],
        ];
    }

    public function after(): array
    {
        return [
            function (Validator $validator) {
                // Moderators may draft and edit, but going live is an editor's
                // call. Keeping an already-published contest published is fine.
                if ($this->input('status') === 'published' && ! $this->user()?->can('Publish contests')) {
                    $current = $this->route('contest') ? Contest::find($this->route('contest'))?->status : null;

                    if ($current !== 'published') {
                        $validator->errors()->add('status', 'You do not have permission to publish contests. Save it as pending for an editor to publish.');
                    }
                }
            },
            function (Validator $validator) {
                $contestId = $this->route('contest');
                $links = collect($this->only(['submission_url', 'official_url', 'source_url']))
                    ->filter()
                    ->map(fn ($url) => rtrim(strtolower(trim((string) $url)), '/'));

                if ($links->count() !== $links->unique()->count()) {
                    $validator->errors()->add('official_url', 'Contest links must be unique.');

                    return;
                }

                if ($links->isEmpty()) {
                    return;
                }

                $linkVariants = $links
                    ->flatMap(fn ($url) => [$url, $url.'/'])
                    ->unique()
                    ->values();

                $exists = Contest::query()
                    ->when($contestId, fn ($query) => $query->whereKeyNot($contestId))
                    ->where(function ($query) use ($linkVariants) {
                        $query->whereIn('submission_url', $linkVariants)
                            ->orWhereIn('official_url', $linkVariants)
                            ->orWhereIn('source_url', $linkVariants);
                    })
                    ->exists();

                if ($exists) {
                    $validator->errors()->add('official_url', 'This contest link already exists.');
                }
            },
        ];
    }

    private function normalizeUrl(?string $url): ?string
    {
        if (! $url) {
            return null;
        }

        return rtrim(trim($url), '/');
    }
}
