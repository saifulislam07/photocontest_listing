<?php

namespace Tests\Unit;

use App\Services\ContestImport\EntryFeeParser;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class EntryFeeParserTest extends TestCase
{
    /** Fee lines seen on photocontestguru.com that are clear enough to publish. */
    public static function clearFees(): array
    {
        return [
            ['Single entry - 19 USD, Series - 24 USD', 19.0, 'USD'],
            ['$22/27 per image', 22.0, 'USD'],
            ['$10 USD', 10.0, 'USD'],
            ['Single image 29,- euro, project 35,- euro', 29.0, 'EUR'],
            ['€12,50', 12.5, 'EUR'],
            ['25 Euros per person', 25.0, 'EUR'],
            ['Free', 0.0, 'USD'],
            ['Free entry', 0.0, 'USD'],
        ];
    }

    #[DataProvider('clearFees')]
    public function test_a_clear_fee_is_read_and_can_be_published(string $text, float $amount, string $currency): void
    {
        $this->assertSame([$amount, $currency, null], EntryFeeParser::analyse($text));
    }

    /** Fee lines that must not go live without a person reading them. */
    public static function unclearFees(): array
    {
        return [
            'price changes by date' => ['Early Bird Fee – €15: January – April 2026 / Standard Fee – €18: May – November 2026', 'changes by date'],
            'early and regular' => ['Early Bird $30 / Regular $35', 'changes by date'],
            'free and paid mixed' => ['Early Bird: 1 photo for free, 2 photos for U$15', 'mixes free and paid'],
            'free if selected' => ['Free to submit, if selected there is a £50 participation fee', 'mixes free and paid'],
            'no price at all' => ['Available exclusively via Club Membership tiers.', 'not a clear price'],
            'free with conditions' => ['Free to submit, Participation fee based on number of images selected', 'not a clear price'],
            'several currencies' => ['$20 or €18', 'several currencies'],
            'cheaper option listed later' => ['Series 25$ / Single 20$', 'lower price after the first'],
            'student discount' => ['Amateur/Professionals €18 / Student € 10', 'lower price after the first'],
            'implausibly high' => ['£1,250 per portfolio', 'looks wrong'],
            'empty' => ['', 'No entry fee'],
        ];
    }

    #[DataProvider('unclearFees')]
    public function test_an_unclear_fee_is_held_for_review(string $text, string $reason): void
    {
        $this->assertStringContainsString($reason, (string) EntryFeeParser::analyse($text)[2]);
    }
}
