<?php

namespace Tests\Feature\ContestImport;

use App\Models\Contest;
use App\Models\ContestImportRun;
use App\Services\ContestImport\ContestImporter;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Sleep;
use Tests\TestCase;

class PhotoContestGuruImportTest extends TestCase
{
    use RefreshDatabase;

    private const PAGE1 = 'https://photocontestguru.com/all-contests/';

    private const PAGE2 = 'https://photocontestguru.com/all-contests/page/2/';

    private const ROBOTS = 'https://photocontestguru.com/robots.txt';

    private const AURORA = 'https://photocontestguru.com/contests/aurora-photo-awards-2027/';

    private const CITY_LIGHTS = 'https://photocontestguru.com/contests/city-lights-open-call/';

    private const MADRID = 'https://photocontestguru.com/contests/madrid-facades-2027/';

    private const AURORA_LOGO = 'https://photocontestguru.com/wp-content/uploads/2026/04/aurora-600x417.png';

    /** What the fake site serves; a test edits a page here to simulate the site changing. */
    private array $pages = [];

    protected function setUp(): void
    {
        parent::setUp();

        Sleep::fake();
        Storage::fake('public');
        Http::preventStrayRequests();
    }

    private function fakeSite(array $overrides = []): void
    {
        $this->pages = [
            self::PAGE1 => $this->fixture('page1.html'),
            self::PAGE2 => $this->fixture('page2.html'),
            self::AURORA => $this->fixture('detail-aurora.html'),
            self::CITY_LIGHTS => $this->fixture('detail-city-lights.html'),
            self::MADRID => $this->fixture('detail-madrid.html'),
        ];

        $serve = fn (string $url) => fn () => Http::response($this->pages[$url]);

        Http::fake($overrides + [
            self::ROBOTS => Http::response("User-agent: *\nDisallow: /wp-admin/\n"),
            self::PAGE1 => $serve(self::PAGE1),
            self::PAGE2 => $serve(self::PAGE2),
            self::AURORA => $serve(self::AURORA),
            self::CITY_LIGHTS => $serve(self::CITY_LIGHTS),
            self::MADRID => $serve(self::MADRID),
            self::AURORA_LOGO => Http::response($this->fixture('logo.png'), 200, ['Content-Type' => 'image/png']),
        ]);
    }

    private function editPage(string $url, string $search, string $replace): void
    {
        $this->assertStringContainsString($search, $this->pages[$url]);
        $this->pages[$url] = str_replace($search, $replace, $this->pages[$url]);
    }

    private function fixture(string $name): string
    {
        return file_get_contents(base_path("tests/Fixtures/photocontestguru/{$name}"));
    }

    private function import(bool $force = false): ContestImportRun
    {
        $importer = app(ContestImporter::class);

        return $importer->import($importer->source('photocontestguru'), force: $force);
    }

    public function test_clear_contests_go_live_and_doubtful_ones_are_held(): void
    {
        $this->fakeSite();

        $run = $this->import();

        $this->assertSame('completed', $run->status);
        $this->assertSame(4, $run->found);
        $this->assertSame(3, $run->created);
        $this->assertSame(2, $run->published);
        $this->assertSame(1, $run->held);
        $this->assertSame(1, $run->skipped, 'the 2020 contest has closed');

        $aurora = Contest::where('source_url', 'https://photocontestguru.com/contests/aurora-photo-awards-2027')->sole();
        $this->assertSame('photocontestguru', $aurora->source);
        $this->assertSame('published', $aurora->status);
        $this->assertNotNull($aurora->published_at);
        $this->assertNull($aurora->import_notes);
        $this->assertSame('Aurora Photo Awards 2027', $aurora->title);
        $this->assertSame('2027-10-11', $aurora->deadline->toDateString());
        $this->assertSame('19.00', $aurora->entry_fee);
        $this->assertSame('USD', $aurora->currency);
        $this->assertSame('Total prizes: 5000$', $aurora->prize);
        $this->assertSame('https://aurora-awards.example/enter', $aurora->submission_url, 'tracking parameters are dropped');
        $this->assertSame(3, $run->details_fetched);

        // "Early Bird €15 … / Standard €18": which price applies depends on the date.
        $madrid = Contest::where('title', 'Madrid Façades 2027')->sole();
        $this->assertSame('pending', $madrid->status);
        $this->assertNull($madrid->published_at);
        $this->assertStringContainsString('Entry fee changes by date', $madrid->import_notes);

        $cityLights = Contest::where('title', 'City Lights Open Call')->sole();
        $this->assertSame('published', $cityLights->status);
        $this->assertSame('0.00', $cityLights->entry_fee);

        $this->assertDatabaseHas('contest_import_runs', ['source' => 'photocontestguru', 'status' => 'completed', 'created' => 3, 'published' => 2, 'held' => 1]);
    }

    public function test_the_contest_page_fills_in_every_detail(): void
    {
        $this->fakeSite();

        $this->import();

        $aurora = Contest::where('title', 'Aurora Photo Awards 2027')->sole();
        $this->assertSame(
            "Total prizes: 5000$\n\n"
            ."Aurora celebrates the night sky & the landscapes beneath it.\n\n"
            ."Entries are judged by an international jury.\n\n"
            ."Prizes:\nProfessional category:\n- Grand Prize: $3000\n- Title: Night Photographer of the Year\n\nAmateur category:\n- Grand Prize: $2000\n\n"
            ."Jury:\nFive international judges.\n\n"
            .'Entry fee: Single entry - 19 USD, Series - 24 USD',
            $aurora->description,
        );
        $this->assertSame('Open to photographers from all countries.', $aurora->eligibility);
        $this->assertSame("Copyright & usage rights:\nPhotographers keep the copyright of their images.", $aurora->rules);
        $this->assertSame('https://aurora-awards.example', $aurora->official_url);
        $this->assertSame(['astro', 'landscape', 'night-photography'], $aurora->tags()->orderBy('slug')->pluck('slug')->all());
        $this->assertNotNull($aurora->import_detail_at);

        // The 600px logo from the contest page, stored like an uploaded banner.
        $this->assertStringStartsWith('contests/imported/aurora-photo-awards-2027-', $aurora->banner_path);
        Storage::disk('public')->assertExists($aurora->banner_path);

        // The prize line comes from the Prizes section when the teaser is not one.
        $cityLights = Contest::where('title', 'City Lights Open Call')->sole();
        $this->assertSame('A solo exhibition.', $cityLights->prize);
        $this->assertSame('Open', $cityLights->eligibility);
        $this->assertNull($cityLights->official_url, 'the website is the submit link itself; links must be unique');
        $this->assertNull($cityLights->banner_path);
        $this->assertSame(['street'], $cityLights->tags()->pluck('slug')->all(), 'the list card themes, as the page lists none');

        $this->assertSame('https://madrid.example', Contest::where('title', 'Madrid Façades 2027')->sole()->official_url);
    }

    public function test_a_contest_page_that_cannot_be_read_holds_the_contest_back(): void
    {
        $this->fakeSite([self::CITY_LIGHTS => Http::response('Not found', 404)]);

        $run = $this->import();

        $cityLights = Contest::where('title', 'City Lights Open Call')->sole();
        $this->assertSame('pending', $cityLights->status);
        $this->assertStringContainsString('Contest page could not be read', $cityLights->import_notes);
        $this->assertNull($cityLights->import_detail_at, 'so the next run tries its page again');
        $this->assertSame('completed', $run->status);
    }

    public function test_a_contest_page_showing_a_different_contest_is_not_used(): void
    {
        $this->fakeSite();
        $this->editPage(self::AURORA, '<h1 class="contest--title">Aurora Photo Awards 2027</h1>', '<h1 class="contest--title">Something Else</h1>');

        $this->import();

        $aurora = Contest::where('title', 'Aurora Photo Awards 2027')->sole();
        $this->assertSame('pending', $aurora->status);
        $this->assertStringContainsString('shows "Something Else"', $aurora->import_notes);
        $this->assertNull($aurora->eligibility);
    }

    public function test_the_request_budget_spreads_a_big_first_import_over_several_runs(): void
    {
        config(['contest_import.sources.photocontestguru.max_details_per_run' => 2]);
        $this->fakeSite();

        $first = $this->import();
        $this->assertSame(2, $first->created);
        $this->assertSame(1, $first->deferred);

        $second = $this->import();
        $this->assertSame(1, $second->created);
        $this->assertSame(0, $second->deferred);
        $this->assertSame(3, Contest::count());
    }

    public function test_contest_pages_are_only_re_read_once_they_are_a_week_old(): void
    {
        $this->fakeSite();
        $this->import();

        $this->travel(3)->days();
        $this->editPage(self::AURORA, 'Five international judges.', 'Seven international judges.');
        $run = $this->import();
        $this->assertSame(0, $run->details_fetched, 'list pages only');
        $this->assertStringContainsString('Five international judges.', Contest::where('title', 'Aurora Photo Awards 2027')->sole()->description);

        $this->travel(5)->days();
        $run = $this->import();
        $this->assertSame(3, $run->details_fetched);
        $this->assertStringContainsString('Seven international judges.', Contest::where('title', 'Aurora Photo Awards 2027')->sole()->description);
    }

    public function test_a_second_run_creates_no_duplicates(): void
    {
        $this->fakeSite();

        $this->import();
        $run = $this->import();

        $this->assertSame(0, $run->created);
        $this->assertSame(3, $run->duplicates);
        $this->assertSame(3, Contest::count());
    }

    public function test_everything_is_held_when_auto_publish_is_off(): void
    {
        config(['contest_import.auto_publish' => false]);
        $this->fakeSite();

        $this->import();

        $this->assertSame(0, Contest::where('status', 'published')->count());
    }

    public function test_a_held_contest_goes_live_once_the_source_fixes_it(): void
    {
        $this->fakeSite();
        $this->import();
        $this->travel(1)->day();

        $this->editPage(self::PAGE2, 'Early Bird Fee – €15: January – April / Standard Fee – €18', '€18');
        $this->editPage(self::MADRID, 'Early Bird Fee – €15: January – April / Standard Fee – €18', '€18');
        $run = $this->import();

        $madrid = Contest::where('title', 'Madrid Façades 2027')->sole();
        $this->assertSame('published', $madrid->status);
        $this->assertSame('18.00', $madrid->entry_fee);
        $this->assertNull($madrid->import_notes);
        $this->assertSame(1, $run->refreshed);
        $this->assertSame(1, $run->published);
        $this->assertSame(0, $run->created);
    }

    public function test_a_contest_an_editor_changed_is_never_touched_again(): void
    {
        $this->fakeSite();
        $this->import();
        $this->travel(1)->day();

        $madrid = Contest::where('title', 'Madrid Façades 2027')->sole();
        $madrid->update(['title' => 'Madrid Facades (checked)', 'entry_fee' => 15]);
        $this->travel(1)->day();

        $this->editPage(self::PAGE2, 'Early Bird Fee – €15: January – April / Standard Fee – €18', '€18');
        $this->import();

        $madrid->refresh();
        $this->assertSame('Madrid Facades (checked)', $madrid->title);
        $this->assertSame('15.00', $madrid->entry_fee);
        $this->assertSame('pending', $madrid->status);
    }

    public function test_a_live_contest_is_not_overwritten_with_doubtful_data(): void
    {
        $this->fakeSite();
        $this->import();
        $this->travel(1)->day();

        $this->editPage(self::PAGE1, 'Single entry - 19 USD, Series - 24 USD', 'Early bird 12 USD, regular 24 USD');
        $this->import();

        $aurora = Contest::where('title', 'Aurora Photo Awards 2027')->sole();
        $this->assertSame('published', $aurora->status);
        $this->assertSame('19.00', $aurora->entry_fee);
        $this->assertNull($aurora->import_notes);
    }

    public function test_a_live_contest_follows_a_clean_change_on_the_source(): void
    {
        $this->fakeSite();
        $this->import();
        $this->travel(1)->day();

        $this->editPage(self::PAGE1, '11 October 2027', '25 October 2027');
        $run = $this->import();

        $aurora = Contest::where('title', 'Aurora Photo Awards 2027')->sole();
        $this->assertSame('2027-10-25', $aurora->deadline->toDateString());
        $this->assertSame('published', $aurora->status);
        $this->assertSame(1, $run->refreshed);
    }

    public function test_a_changed_page_layout_stops_the_run_before_anything_is_saved(): void
    {
        $this->fakeSite([self::PAGE1 => Http::response(str_replace('contest--highlight', 'card-meta', $this->fixture('page1.html')))]);

        $run = $this->import();

        $this->assertSame('failed', $run->status);
        $this->assertStringContainsString('could be fully read', $run->error);
        $this->assertSame(0, Contest::count());
    }

    public function test_a_contest_an_editor_deleted_is_not_imported_again(): void
    {
        $this->fakeSite();
        $this->import();

        Contest::where('title', 'City Lights Open Call')->sole()->delete();
        $this->import();

        $this->assertSame(2, Contest::count());
        $this->assertSame(3, Contest::withTrashed()->count());
    }

    public function test_a_contest_already_added_by_hand_with_the_same_link_is_skipped(): void
    {
        Contest::create([
            'title' => 'City Lights (manual)',
            'slug' => 'city-lights-manual',
            // Same site, different spelling of the link.
            'official_url' => 'http://www.citylights.example/',
            'status' => 'published',
        ]);
        $this->fakeSite();

        $run = $this->import();

        $this->assertSame(2, $run->created);
        $this->assertSame(1, $run->duplicates);
    }

    public function test_it_waits_between_requests_and_identifies_itself(): void
    {
        $this->fakeSite();

        $this->import();

        // robots.txt, two list pages, three contest pages and one logo, one
        // after the other with a pause between each.
        Http::assertSentCount(7);
        Http::assertSent(fn (Request $request) => str_starts_with($request->header('User-Agent')[0], 'PhotoContestListingBot/'));
        Sleep::assertSleptTimes(6);
    }

    public function test_a_429_is_retried_after_the_time_the_site_asks_for(): void
    {
        $this->fakeSite([
            self::PAGE2 => Http::sequence()
                ->push('Too many requests', 429, ['Retry-After' => '60'])
                ->push($this->fixture('page2.html')),
        ]);

        $run = $this->import();

        $this->assertSame('completed', $run->status);
        $this->assertSame(3, $run->created);
        Sleep::assertSlept(fn ($duration) => (int) $duration->totalSeconds === 60);
    }

    public function test_a_403_stops_the_run_and_cools_the_source_down(): void
    {
        $this->fakeSite([self::PAGE2 => Http::response('Forbidden', 403)]);

        $run = $this->import();

        $this->assertSame('blocked', $run->status);
        // Not one more request after the block: the two contests already
        // read from page 1 wait for a later run.
        Http::assertSentCount(3);
        $this->assertSame(0, $run->created);
        $this->assertSame(2, $run->deferred);

        // The next scheduled run leaves the site alone.
        $next = $this->import();
        $this->assertSame('skipped', $next->status);
        Http::assertSentCount(3);

        // --force tries again (robots.txt is cached, so just the two pages).
        $this->import(force: true);
        Http::assertSentCount(5);
    }

    public function test_robots_txt_that_disallows_the_list_is_respected(): void
    {
        $this->fakeSite([self::ROBOTS => Http::response("User-agent: *\nDisallow: /all-contests/\n")]);

        $run = $this->import();

        $this->assertSame('blocked', $run->status);
        $this->assertSame(0, Contest::count());
        Http::assertNotSent(fn (Request $request) => $request->url() === self::PAGE1);
    }

    public function test_the_command_imports_every_enabled_source(): void
    {
        $this->fakeSite();

        $this->artisan('contests:import')->assertSuccessful();

        $this->assertSame(3, Contest::where('source', 'photocontestguru')->count());
    }
}
