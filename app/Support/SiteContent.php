<?php

namespace App\Support;

use App\Models\SiteSetting;

/**
 * Editable website copy: the brand line, the homepage section headings and
 * the footer text. Defined once here — the admin Settings form, its
 * validation and the app-config API all read this list.
 *
 * Stored as one JSON setting holding only the fields an editor changed; a
 * blank field falls back to the default, so clearing a box restores it.
 */
class SiteContent
{
    public const SETTING_KEY = 'site_content';

    /**
     * group => [field => [label, default, rows]]. `rows` > 1 renders a
     * textarea. A null default means the web app computes a value itself.
     *
     * @return array<string, array<string, array{0: string, 1: ?string, 2?: int}>>
     */
    public static function fields(): array
    {
        return [
            'Brand' => [
                'site_name' => ['Site name', 'Lumen'],
                'brand_tagline' => ['Line under the logo', 'PHOTO PRIZES'],
                'masthead_note' => ['Top strip text (blank shows the current awards season)', null],
                'copyright_name' => ['Name in the copyright line', 'Lumen Photo Prizes'],
            ],
            'Homepage — listing policy banner' => [
                'trust_title' => ['Heading', 'Every listing checked by an editor.'],
                'trust_body' => ['Text', "Fees, deadlines and rules verified against the organiser's own page · Rights clauses flagged · We never take a cut of your entry.", 2],
                'trust_link_label' => ['Button label', 'How we list contests'],
                'trust_link_url' => ['Button link', '/pages/about-us'],
            ],
            'Homepage — free contests panel' => [
                'free_eyebrow' => ['Small label', 'FREE TO ENTER'],
                'free_title' => ['Heading', 'No fee, no catch. Enter in minutes.'],
                'free_body' => ['Text', 'Open calls that cost nothing to enter — a good warm-up before the big juried prizes.', 2],
                'free_button' => ['Button label', 'See all free contests'],
            ],
            'Homepage — journal strip' => [
                'journal_eyebrow' => ['Small label', 'FROM THE JOURNAL'],
                'journal_title' => ['Heading', 'Advice, results and stories.'],
                'journal_body' => ['Text', 'How to pick a contest, read the rules and edit a winning set.'],
                'journal_link' => ['Link label', 'Read the journal'],
            ],
            'Footer' => [
                'newsletter_title' => ['Newsletter heading', 'Never miss a deadline again.'],
                'newsletter_note' => ['Newsletter note', 'New contests worth entering, once a week. No spam.'],
                'tip_label' => ['Tip card label', 'BEFORE YOU ENTER'],
                'tip_text' => ['Tip card quote', 'Read the rules and the rights clause before you pay a fee. A good contest never takes ownership of your images.', 3],
                'tip_author' => ['Tip card author (blank shows “The {site name} editors”)', null],
            ],
            'Payments' => [
                'payment_instructions' => ['How to pay (shown after a member picks a plan)', 'Send the plan price by bKash, Nagad or bank transfer, then enter the method and transaction ID below. Your plan starts as soon as an admin verifies the payment.', 4],
            ],
        ];
    }

    /** @return array<string, ?string> field => default */
    public static function defaults(): array
    {
        return collect(self::fields())
            ->flatMap(fn (array $group) => collect($group)->map(fn (array $field) => $field[1]))
            ->all();
    }

    /** @return array<string, string> only the fields an editor has set */
    public static function overrides(): array
    {
        $stored = json_decode((string) SiteSetting::cachedValue(self::SETTING_KEY, '{}'), true);

        return is_array($stored) ? array_intersect_key($stored, self::defaults()) : [];
    }

    /** @return array<string, ?string> every field, overrides applied */
    public static function all(): array
    {
        return [...self::defaults(), ...self::overrides()];
    }

    /**
     * Saves the submitted fields; blanks are dropped so they fall back to the
     * default.
     *
     * @param  array<string, ?string>  $values
     */
    public static function save(array $values): void
    {
        $overrides = collect($values)
            ->only(array_keys(self::defaults()))
            ->map(fn ($value) => is_string($value) ? trim($value) : $value)
            ->filter(fn ($value) => $value !== null && $value !== '')
            ->all();

        SiteSetting::updateOrCreate(
            ['key' => self::SETTING_KEY],
            ['value' => json_encode($overrides, JSON_UNESCAPED_UNICODE), 'type' => 'json'],
        );
    }

    /** @return array<string, array<int, mixed>> validation rules for content.* */
    public static function rules(): array
    {
        return collect(self::defaults())
            ->mapWithKeys(fn ($default, string $field) => ["content.{$field}" => match ($field) {
                'trust_link_url' => ['nullable', 'string', 'max:255', 'regex:/^(\/|https?:\/\/)/i'],
                'trust_body', 'free_body', 'tip_text' => ['nullable', 'string', 'max:500'],
                'payment_instructions' => ['nullable', 'string', 'max:1000'],
                default => ['nullable', 'string', 'max:120'],
            }])
            ->all();
    }
}
