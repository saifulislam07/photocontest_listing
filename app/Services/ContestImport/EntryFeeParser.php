<?php

namespace App\Services\ContestImport;

/**
 * Turns free-text fees ("Single entry - 19 USD", "€15", "Free") into the
 * entry_fee + currency columns, and says when the text is not clear enough to
 * publish without a person reading it: a price that changes by date, free and
 * paid entries mixed, several currencies, or no price at all.
 */
class EntryFeeParser
{
    private const CURRENCIES = [
        'us$' => 'USD', 'u$' => 'USD', '$' => 'USD', 'usd' => 'USD', 'dollar' => 'USD', 'dollars' => 'USD',
        '€' => 'EUR', 'eur' => 'EUR', 'euro' => 'EUR', 'euros' => 'EUR',
        '£' => 'GBP', 'gbp' => 'GBP',
        'aud' => 'AUD', 'cad' => 'CAD', 'chf' => 'CHF', 'inr' => 'INR', 'jpy' => 'JPY', 'nzd' => 'NZD',
    ];

    /** Anything above this is more likely a misread prize than an entry fee. */
    private const MAX_PLAUSIBLE_FEE = 500;

    /** @return array{0: float, 1: string} [amount, ISO currency] of the first priced amount */
    public static function parse(?string $text, string $defaultCurrency = 'USD'): array
    {
        return self::amounts((string) $text, $defaultCurrency)[0] ?? [0.0, $defaultCurrency];
    }

    /**
     * @return array{0: float, 1: string, 2: ?string} [amount, currency, why it needs a human (null when clear)]
     */
    public static function analyse(?string $text, string $defaultCurrency = 'USD'): array
    {
        $text = trim(preg_replace('/\s+/u', ' ', (string) $text));

        if ($text === '') {
            return [0.0, $defaultCurrency, 'No entry fee listed.'];
        }

        $amounts = self::amounts($text, $defaultCurrency);

        if ($amounts === []) {
            // Plainly free, with nothing else attached ("Free", "Free entry").
            return preg_match('/^free( entry| to enter| to participate| of charge| submission)?[.!]?$/i', $text)
                ? [0.0, $defaultCurrency, null]
                : [0.0, $defaultCurrency, "Entry fee is not a clear price: \"{$text}\""];
        }

        // The first price is the basic single entry on these listings.
        [$amount, $currency] = $amounts[0];

        $issue = match (true) {
            (bool) preg_match('/\bfree\b/i', $text) => 'Entry fee mixes free and paid entries',
            (bool) preg_match('/early|regular|standard|\blate\b|until|before|after|discount/i', $text) => 'Entry fee changes by date',
            count(array_unique(array_column($amounts, 1))) > 1 => 'Entry fee is in several currencies',
            // "Series 25$ / Single 20$": the first price is not the basic one.
            min(array_column($amounts, 0)) < $amount => 'Entry fee lists a lower price after the first one',
            $amount <= 0 || $amount > self::MAX_PLAUSIBLE_FEE => 'Entry fee amount looks wrong',
            default => null,
        };

        return [$amount, $currency, $issue ? "{$issue}: \"{$text}\"" : null];
    }

    /** @return list<array{0: float, 1: string}> every amount written next to a currency, in order */
    private static function amounts(string $text, string $defaultCurrency): array
    {
        $symbol = 'US\$|U\$|\$|€|£|USD|EUR|GBP|AUD|CAD|CHF|INR|JPY|NZD|dollars?|euros?';
        // "1,500" / "1,500.50" (thousands), "15" / "15.50" / "15,50" (decimals),
        // and the continental "29,-".
        $amount = '(\d{1,3}(?:,\d{3})+(?:\.\d{1,2})?|\d+(?:[.,]\d{1,2}(?!\d))?)(?:,-)?';

        // Currency before the amount ("€15", "US$ 25") or after it ("19 USD").
        preg_match_all("/(?<cur>{$symbol})\s?{$amount}|{$amount}\s?(?<cur2>{$symbol})/iu", $text, $matches, PREG_SET_ORDER | PREG_UNMATCHED_AS_NULL);

        return array_map(function (array $m) use ($defaultCurrency) {
            $value = $m[2] ?? $m[3];
            $value = preg_match('/,\d{3}/', $value) ? str_replace(',', '', $value) : str_replace(',', '.', $value);

            return [(float) $value, self::CURRENCIES[mb_strtolower($m['cur'] ?? $m['cur2'])] ?? $defaultCurrency];
        }, $matches);
    }
}
