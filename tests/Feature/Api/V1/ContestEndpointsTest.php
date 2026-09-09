<?php

namespace Tests\Feature\Api\V1;

use App\Models\Category;
use App\Models\Contest;
use App\Models\ContestViewLog;
use App\Models\Country;
use App\Models\LinkViewLog;
use App\Models\SiteSetting;
use App\Models\SubscriptionPackage;
use App\Models\UserSubscription;

class ContestEndpointsTest extends ApiTestCase
{
    public function test_index_returns_only_published_contests(): void
    {
        $published = Contest::factory()->published()->create();
        Contest::factory()->pending()->create();
        Contest::factory()->archived()->create();

        $response = $this->getJson('/api/v1/contests');

        $response->assertOk();
        $this->assertSuccessEnvelope($response);
        $response->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.slug', $published->slug);
    }

    public function test_index_returns_offset_pagination_meta_by_default(): void
    {
        Contest::factory()->count(3)->published()->create();

        $this->getJson('/api/v1/contests?per_page=2')
            ->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('meta.current_page', 1)
            ->assertJsonPath('meta.per_page', 2)
            ->assertJsonPath('meta.total', 3)
            ->assertJsonPath('meta.has_more', true);
    }

    public function test_index_switches_to_cursor_pagination_on_request(): void
    {
        Contest::factory()->count(3)->published()->create();

        $first = $this->getJson('/api/v1/contests?use_cursor=1&per_page=2')->assertOk();

        $first->assertJsonCount(2, 'data');
        $this->assertNotNull($first->json('meta.next_cursor'));
        // A cursor page must not pay for a COUNT (plan 8.3).
        $this->assertArrayNotHasKey('total', $first->json('meta'));

        $second = $this->getJson('/api/v1/contests?cursor='.$first->json('meta.next_cursor'))->assertOk();

        $second->assertJsonCount(1, 'data');
        $this->assertNotSame($first->json('data.0.id'), $second->json('data.0.id'));
    }

    public function test_per_page_is_capped(): void
    {
        Contest::factory()->count(3)->published()->create();

        $this->getJson('/api/v1/contests?per_page=100000')
            ->assertOk()
            ->assertJsonPath('meta.per_page', 50);
    }

    public function test_deep_offset_pages_are_rejected(): void
    {
        $this->getJson('/api/v1/contests?page=1001')->assertStatus(400);
    }

    public function test_index_filters_by_search_term(): void
    {
        Contest::factory()->published()->create(['title' => 'Wildlife Photography Award']);
        Contest::factory()->published()->create(['title' => 'Street Portrait Prize']);

        $response = $this->getJson('/api/v1/contests?q=Wildlife')->assertOk();

        $response->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.title', 'Wildlife Photography Award');
    }

    public function test_free_and_paid_endpoints_split_by_entry_fee(): void
    {
        $free = Contest::factory()->published()->create(['entry_fee' => 0]);
        $paid = Contest::factory()->published()->paid()->create();

        $this->getJson('/api/v1/contests/free')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.slug', $free->slug)
            ->assertJsonPath('data.0.is_free', true);

        $this->getJson('/api/v1/contests/paid')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.slug', $paid->slug);
    }

    public function test_deadline_soon_returns_contests_within_two_weeks_ordered_by_deadline(): void
    {
        $later = Contest::factory()->published()->deadlineWithin(10)->create();
        $sooner = Contest::factory()->published()->deadlineWithin(2)->create();
        Contest::factory()->published()->deadlineWithin(60)->create();

        $response = $this->getJson('/api/v1/contests/deadline-soon')->assertOk();

        $response->assertJsonCount(2, 'data')
            ->assertJsonPath('data.0.slug', $sooner->slug)
            ->assertJsonPath('data.1.slug', $later->slug);
    }

    public function test_category_and_country_endpoints_scope_results(): void
    {
        $category = Category::factory()->create();
        $country = Country::factory()->create();
        $match = Contest::factory()->published()->create([
            'category_id' => $category->id,
            'country_id' => $country->id,
        ]);
        Contest::factory()->published()->create();

        $this->getJson("/api/v1/categories/{$category->slug}/contests")
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.slug', $match->slug);

        $this->getJson("/api/v1/countries/{$country->slug}/contests")
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.slug', $match->slug);
    }

    public function test_show_returns_contest_and_records_a_view(): void
    {
        $contest = Contest::factory()->published()->create();

        $response = $this->getJson("/api/v1/contests/{$contest->slug}")->assertOk();

        $response->assertJsonPath('data.slug', $contest->slug);
        $this->assertDatabaseHas('contest_view_logs', ['contest_id' => $contest->id]);
    }

    public function test_show_hides_unpublished_contests(): void
    {
        $contest = Contest::factory()->pending()->create();

        $response = $this->getJson("/api/v1/contests/{$contest->slug}");

        $response->assertNotFound();
        $this->assertErrorEnvelope($response, 'NOT_FOUND');
        $this->assertDatabaseCount('contest_view_logs', 0);
    }

    public function test_show_never_leaks_the_submission_url(): void
    {
        $contest = Contest::factory()->published()->create(['submission_url' => 'https://secret.example/enter']);

        $response = $this->getJson("/api/v1/contests/{$contest->slug}")->assertOk();

        $response->assertJsonMissing(['submission_url' => 'https://secret.example/enter'])
            ->assertJsonPath('data.submission_url_visible', false);
    }

    public function test_unlock_link_requires_authentication(): void
    {
        $contest = Contest::factory()->published()->create();

        $response = $this->postJson("/api/v1/contests/{$contest->slug}/unlock-link");

        $response->assertUnauthorized();
        $this->assertErrorEnvelope($response, 'UNAUTHENTICATED');
    }

    public function test_unlock_link_returns_the_url_and_records_the_view(): void
    {
        $user = $this->actingAsApiUser();
        $contest = Contest::factory()->published()->create(['submission_url' => 'https://enter.example']);

        $response = $this->postJson("/api/v1/contests/{$contest->slug}/unlock-link")->assertOk();

        $response->assertJsonPath('data.submission_url', 'https://enter.example')
            ->assertJsonPath('data.access.used_today', 1);

        $this->assertDatabaseHas('link_view_logs', [
            'user_id' => $user->id,
            'contest_id' => $contest->id,
        ]);
    }

    public function test_unlock_link_stops_at_the_daily_limit(): void
    {
        SiteSetting::updateOrCreate(['key' => 'daily_free_link_view_limit'], ['value' => '1']);

        $this->actingAsApiUser();
        $first = Contest::factory()->published()->create();
        $second = Contest::factory()->published()->create();

        $this->postJson("/api/v1/contests/{$first->slug}/unlock-link")->assertOk();

        $response = $this->postJson("/api/v1/contests/{$second->slug}/unlock-link");

        $response->assertStatus(402);
        $this->assertErrorEnvelope($response, 'SUBSCRIPTION_REQUIRED');
        $response->assertJsonPath('data.remaining', 0);
    }

    public function test_reopening_the_same_contest_does_not_consume_another_view(): void
    {
        SiteSetting::updateOrCreate(['key' => 'daily_free_link_view_limit'], ['value' => '1']);

        $this->actingAsApiUser();
        $contest = Contest::factory()->published()->create();

        $this->postJson("/api/v1/contests/{$contest->slug}/unlock-link")->assertOk();
        $this->postJson("/api/v1/contests/{$contest->slug}/unlock-link")->assertOk();

        $this->assertDatabaseCount('link_view_logs', 1);
    }

    public function test_unlimited_subscription_bypasses_the_daily_limit(): void
    {
        SiteSetting::updateOrCreate(['key' => 'daily_free_link_view_limit'], ['value' => '1']);

        $user = $this->actingAsApiUser();
        $package = SubscriptionPackage::factory()->unlimited()->create();
        UserSubscription::factory()->create([
            'user_id' => $user->id,
            'subscription_package_id' => $package->id,
        ]);

        foreach (Contest::factory()->count(3)->published()->create() as $contest) {
            $this->postJson("/api/v1/contests/{$contest->slug}/unlock-link")->assertOk();
        }

        $this->getJson('/api/v1/link-view-status')
            ->assertOk()
            ->assertJsonPath('data.unlimited', true)
            ->assertJsonPath('data.daily_limit', null);
    }

    public function test_link_view_status_reports_remaining_quota(): void
    {
        SiteSetting::updateOrCreate(['key' => 'daily_free_link_view_limit'], ['value' => '3']);

        $user = $this->actingAsApiUser();
        LinkViewLog::create([
            'user_id' => $user->id,
            'contest_id' => Contest::factory()->published()->create()->id,
            'viewed_on' => today()->toDateString(),
        ]);

        $this->getJson('/api/v1/link-view-status')
            ->assertOk()
            ->assertJsonPath('data.daily_limit', 3)
            ->assertJsonPath('data.used_today', 1)
            ->assertJsonPath('data.remaining', 2);
    }

    public function test_yesterdays_views_do_not_count_against_today(): void
    {
        SiteSetting::updateOrCreate(['key' => 'daily_free_link_view_limit'], ['value' => '1']);

        $user = $this->actingAsApiUser();
        LinkViewLog::create([
            'user_id' => $user->id,
            'contest_id' => Contest::factory()->published()->create()->id,
            'viewed_on' => today()->subDay()->toDateString(),
        ]);

        $contest = Contest::factory()->published()->create();

        $this->postJson("/api/v1/contests/{$contest->slug}/unlock-link")->assertOk();
    }

    public function test_view_logs_are_not_written_when_disabled(): void
    {
        config(['telemetry.contest_view_log.enabled' => false]);

        $contest = Contest::factory()->published()->create();

        $this->getJson("/api/v1/contests/{$contest->slug}")->assertOk();

        $this->assertSame(0, ContestViewLog::count());
    }
}
