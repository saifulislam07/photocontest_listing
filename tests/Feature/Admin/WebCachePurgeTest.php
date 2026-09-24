<?php

namespace Tests\Feature\Admin;

use App\Models\Advertisement;
use App\Models\Contest;
use App\Models\Menu;
use App\Support\SiteContent;
use App\Support\WebCache;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;

/**
 * Admin changes must show on the website straight away: the API's own
 * caches are cleared, and the Next.js site is told which cached pages to drop.
 */
class WebCachePurgeTest extends AdminTestCase
{
    private const URL = 'http://web.test/api/revalidate';

    protected function setUp(): void
    {
        parent::setUp();

        config(['services.web.revalidate_url' => self::URL, 'services.web.revalidate_secret' => 's3cret']);
        WebCache::flush(); // nothing left over from an earlier test
        Http::fake([self::URL => Http::response(['ok' => true])]);
    }

    /** @return list<string> tags sent, across every purge request */
    private function sentTags(): array
    {
        WebCache::flush();

        return Http::recorded()
            ->filter(fn ($pair) => $pair[0]->url() === self::URL)
            ->flatMap(fn ($pair) => $pair[0]['tags'])
            ->unique()
            ->values()
            ->all();
    }

    public function test_bulk_deleting_contests_clears_the_cached_home_payload(): void
    {
        $this->actingAsAdmin();
        $contests = Contest::factory()->count(3)->published()->create();

        $this->getJson('/api/v1/home')->assertJsonCount(3, 'data.featured_contests'); // warm the cache

        $this->delete(route('admin.contests.bulk-destroy'), ['ids' => $contests->pluck('id')->all()])
            ->assertRedirect();

        $this->getJson('/api/v1/home')->assertJsonCount(0, 'data.featured_contests');
    }

    public function test_bulk_deleting_contests_purges_the_site_in_one_request(): void
    {
        $this->actingAsAdmin();
        $contests = Contest::factory()->count(3)->published()->create();
        WebCache::flush();
        Http::fake([self::URL => Http::response(['ok' => true])]);

        $this->delete(route('admin.contests.bulk-destroy'), ['ids' => $contests->pluck('id')->all()]);
        WebCache::flush();

        Http::assertSentCount(1);
        Http::assertSent(function (Request $request) use ($contests) {
            return $request->url() === self::URL
                && $request['secret'] === 's3cret'
                && in_array('contests', $request['tags'], true)
                && in_array("contest:{$contests[0]->slug}", $request['tags'], true);
        });
    }

    public function test_each_kind_of_content_purges_its_own_tags(): void
    {
        $this->actingAsAdmin();

        Menu::create(['name' => 'Main', 'location' => 'header', 'is_active' => true])
            ->items()->create(['label' => 'Contests', 'url' => '/contests']);
        Advertisement::create(['name' => 'Sponsor', 'placement' => 'contests_top', 'is_active' => true]);
        SiteContent::save(['free_title' => 'Free this week']);

        $tags = $this->sentTags();

        foreach (['menus', 'ads', 'config'] as $expected) {
            $this->assertContains($expected, $tags);
        }
    }

    public function test_nothing_is_sent_when_revalidation_is_not_configured(): void
    {
        config(['services.web.revalidate_url' => null]);

        Contest::factory()->published()->create();
        WebCache::flush();

        Http::assertNothingSent();
    }

    public function test_an_unreachable_website_never_breaks_an_admin_save(): void
    {
        $this->actingAsAdmin();
        Http::fake([self::URL => Http::response('down', 503)]);

        $this->post(route('admin.categories.store'), ['name' => 'Wildlife', 'is_active' => '1'])
            ->assertRedirect(route('admin.categories.index'));

        WebCache::flush(); // logs a warning, does not throw

        $this->assertDatabaseHas('categories', ['slug' => 'wildlife']);
    }
}
