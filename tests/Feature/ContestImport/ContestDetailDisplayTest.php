<?php

namespace Tests\Feature\ContestImport;

use App\Models\Contest;
use App\Models\Tag;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Everything the importer fills in must reach both frontends: the API the
 * Next.js site reads, and the Blade contest page.
 */
class ContestDetailDisplayTest extends TestCase
{
    use RefreshDatabase;

    private function contest(): Contest
    {
        $contest = Contest::create([
            'title' => 'Aurora Photo Awards 2027',
            'slug' => 'aurora-photo-awards-2027',
            'status' => 'published',
            'published_at' => now(),
            'deadline' => now()->addMonth(),
            'prize' => 'Total prizes: 5000$',
            'description' => "Aurora celebrates the night sky.\n\nPrizes:\n- Grand Prize: \$3000",
            'eligibility' => 'Open to photographers from all countries.',
            'rules' => "Copyright & usage rights:\nPhotographers keep the copyright.",
            'banner_path' => 'contests/imported/aurora-photo-awards-2027-abc.png',
        ]);
        $contest->tags()->attach([
            Tag::create(['name' => 'Landscape', 'slug' => 'landscape'])->id,
            Tag::create(['name' => 'Night Photography', 'slug' => 'night-photography'])->id,
        ]);

        return $contest;
    }

    public function test_the_api_sends_every_imported_detail(): void
    {
        $this->contest();

        $this->getJson('/api/v1/contests/aurora-photo-awards-2027')
            ->assertOk()
            ->assertJsonPath('data.prize', 'Total prizes: 5000$')
            ->assertJsonPath('data.eligibility', 'Open to photographers from all countries.')
            ->assertJsonPath('data.rules', "Copyright & usage rights:\nPhotographers keep the copyright.")
            ->assertJsonPath('data.tags.0.name', 'Landscape')
            ->assertJsonPath('data.tags.1.name', 'Night Photography')
            ->assertJsonPath('data.banner_url', url('storage/contests/imported/aurora-photo-awards-2027-abc.png'));
    }

    public function test_the_blade_page_lists_the_contests_closing_soon(): void
    {
        $this->contest();
        $make = fn (string $title, int $days, string $status = 'published') => Contest::create([
            'title' => $title,
            'slug' => str($title)->slug(),
            'status' => $status,
            'deadline' => today()->addDays($days),
        ]);
        $make('Closes In Five Days', 5);
        $make('Closes Tomorrow', 1);
        $make('Closes Next Month', 40);
        $make('Pending Draft', 2, 'pending');

        $this->get('/contests/aurora-photo-awards-2027')
            ->assertOk()
            ->assertSee('Closing soon')
            ->assertSeeInOrder(['Closes Tomorrow', 'Closes In Five Days'])
            ->assertSee(today()->addDay()->format('j F Y'))
            ->assertDontSee('Closes Next Month')
            ->assertDontSee('Pending Draft');
    }

    public function test_the_blade_page_shows_every_imported_detail(): void
    {
        $this->contest();

        $this->get('/contests/aurora-photo-awards-2027')
            ->assertOk()
            ->assertSee('Grand Prize: $3000')
            ->assertSee('Total prizes: 5000$')
            ->assertSee('Open to photographers from all countries.')
            ->assertSee('Photographers keep the copyright.')
            ->assertSee('Landscape · Night Photography')
            ->assertSee('storage/contests/imported/aurora-photo-awards-2027-abc.png', false);
    }
}
