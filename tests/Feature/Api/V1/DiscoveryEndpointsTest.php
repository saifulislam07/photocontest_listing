<?php

namespace Tests\Feature\Api\V1;

use App\Models\Advertisement;
use App\Models\Category;
use App\Models\Contest;
use App\Models\Country;
use App\Models\Menu;
use App\Models\MenuItem;
use App\Models\NewsletterSubscriber;
use App\Models\Page;
use App\Models\SeoSetting;
use App\Models\Tag;

/**
 * The endpoints added for the React front end (plan 3.2): taxonomy lists,
 * facets, search, navigation, sponsor slots, SEO, newsletter and sitemap feed.
 */
class DiscoveryEndpointsTest extends ApiTestCase
{
    public function test_categories_lists_active_ones_alphabetically(): void
    {
        Category::factory()->create(['name' => 'Wildlife']);
        Category::factory()->create(['name' => 'Architecture']);
        Category::factory()->inactive()->create(['name' => 'Retired']);

        $response = $this->getJson('/api/v1/categories')->assertOk();

        $this->assertSuccessEnvelope($response);
        $response->assertJsonCount(2, 'data')
            ->assertJsonPath('data.0.name', 'Architecture')
            ->assertJsonPath('data.1.name', 'Wildlife');
    }

    public function test_categories_can_include_published_contest_counts(): void
    {
        $category = Category::factory()->create();
        Contest::factory()->published()->create(['category_id' => $category->id]);
        Contest::factory()->pending()->create(['category_id' => $category->id]);

        // A pending contest must not inflate a public filter count.
        $this->getJson('/api/v1/categories?with_counts=1')
            ->assertOk()
            ->assertJsonPath('data.0.contests_count', 1);
    }

    public function test_countries_lists_active_ones(): void
    {
        Country::factory()->create(['name' => 'Bangladesh']);
        Country::factory()->inactive()->create();

        $this->getJson('/api/v1/countries')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.name', 'Bangladesh');
    }

    public function test_tags_are_listed(): void
    {
        Tag::create(['name' => 'Portrait', 'slug' => 'portrait']);
        Tag::create(['name' => 'Landscape', 'slug' => 'landscape']);

        $this->getJson('/api/v1/tags')
            ->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('data.0.name', 'Landscape');
    }

    public function test_filters_returns_facet_counts(): void
    {
        $category = Category::factory()->create();
        $country = Country::factory()->create();

        Contest::factory()->published()->create([
            'category_id' => $category->id,
            'country_id' => $country->id,
            'entry_fee' => 0,
            'deadline' => today()->addDays(3)->toDateString(),
        ]);
        Contest::factory()->published()->paid(30)->create([
            'category_id' => $category->id,
            'country_id' => $country->id,
            'deadline' => today()->addDays(45)->toDateString(),
        ]);
        Contest::factory()->pending()->create([
            'category_id' => $category->id,
            'country_id' => $country->id,
        ]);

        $response = $this->getJson('/api/v1/contests/filters')->assertOk();

        $response->assertJsonStructure(['data' => ['categories', 'countries', 'fee', 'deadline']]);

        // Facets are ordered by name, so look the entries up by slug rather
        // than assuming a position.
        $facetFor = fn (array $facets, string $slug) => collect($facets)->firstWhere('slug', $slug);

        // Only published contests count towards a public facet.
        $this->assertSame(2, $facetFor($response->json('data.categories'), $category->slug)['count']);
        $this->assertSame(2, $facetFor($response->json('data.countries'), $country->slug)['count']);
        $this->assertSame(1, $response->json('data.fee.free'));
        $this->assertSame(1, $response->json('data.fee.paid'));
        // JSON has no int/float distinction, so 30.0 comes back as 30.
        $this->assertEquals(30, $response->json('data.fee.max'));
        $this->assertSame(1, $response->json('data.deadline.within_7_days'));
        $this->assertSame(1, $response->json('data.deadline.within_30_days'));
    }

    public function test_search_returns_matching_contests(): void
    {
        Contest::factory()->published()->create(['title' => 'Wildlife Photography Award']);
        Contest::factory()->published()->create(['title' => 'Street Portrait Prize']);

        $this->getJson('/api/v1/contests/search?q=Wildlife')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.title', 'Wildlife Photography Award');
    }

    public function test_search_requires_a_usable_term(): void
    {
        $this->getJson('/api/v1/contests/search')->assertStatus(422);
        $this->getJson('/api/v1/contests/search?q=a')->assertStatus(422);
    }

    public function test_search_is_not_mistaken_for_a_contest_slug(): void
    {
        // "search" and "filters" are fixed segments declared before
        // {contest:slug}; if that order ever breaks, these 404.
        $this->getJson('/api/v1/contests/search?q=anything')->assertOk();
        $this->getJson('/api/v1/contests/filters')->assertOk();
    }

    public function test_a_menu_is_returned_with_nested_items(): void
    {
        $menu = Menu::create(['name' => 'Header', 'location' => 'header', 'is_active' => true]);
        $parent = MenuItem::create(['menu_id' => $menu->id, 'label' => 'Contests', 'url' => '/contests', 'sort_order' => 1]);
        MenuItem::create(['menu_id' => $menu->id, 'parent_id' => $parent->id, 'label' => 'Free', 'url' => '/contests/free', 'sort_order' => 1]);
        MenuItem::create(['menu_id' => $menu->id, 'label' => 'Blog', 'url' => '/blog', 'sort_order' => 2]);

        $response = $this->getJson('/api/v1/menus/header')->assertOk();

        $response->assertJsonPath('data.location', 'header')
            ->assertJsonCount(2, 'data.items')
            ->assertJsonPath('data.items.0.label', 'Contests')
            ->assertJsonCount(1, 'data.items.0.children')
            ->assertJsonPath('data.items.0.children.0.label', 'Free');
    }

    public function test_an_inactive_menu_is_not_served(): void
    {
        Menu::create(['name' => 'Header', 'location' => 'header', 'is_active' => false]);

        $response = $this->getJson('/api/v1/menus/header');

        $response->assertNotFound();
        $this->assertErrorEnvelope($response, 'NOT_FOUND');
    }

    public function test_advertisements_are_filtered_by_placement_and_live_window(): void
    {
        Advertisement::create(['name' => 'Live', 'placement' => 'sidebar', 'is_active' => true]);
        Advertisement::create(['name' => 'Elsewhere', 'placement' => 'footer', 'is_active' => true]);
        Advertisement::create(['name' => 'Paused', 'placement' => 'sidebar', 'is_active' => false]);
        Advertisement::create([
            'name' => 'Expired', 'placement' => 'sidebar', 'is_active' => true,
            'ends_at' => now()->subDay(),
        ]);
        Advertisement::create([
            'name' => 'Not started', 'placement' => 'sidebar', 'is_active' => true,
            'starts_at' => now()->addDay(),
        ]);

        $response = $this->getJson('/api/v1/advertisements?placement=sidebar')->assertOk();

        $response->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.name', 'Live');
    }

    public function test_seo_settings_are_returned_for_a_route(): void
    {
        SeoSetting::create([
            'route_name' => 'contests.index',
            'meta_title' => 'All photo contests',
            'meta_description' => 'Browse every open contest.',
        ]);

        $this->getJson('/api/v1/seo/contests.index')
            ->assertOk()
            ->assertJsonPath('data.meta_title', 'All photo contests');
    }

    public function test_missing_seo_settings_return_not_found(): void
    {
        $this->getJson('/api/v1/seo/nope')->assertNotFound();
    }

    public function test_newsletter_signup_stores_the_address(): void
    {
        $this->postJson('/api/v1/newsletter/subscribe', ['email' => 'reader@example.com'])
            ->assertCreated();

        $this->assertDatabaseHas('newsletter_subscribers', [
            'email' => 'reader@example.com',
            'is_active' => true,
        ]);
    }

    public function test_resubscribing_reactivates_instead_of_failing(): void
    {
        NewsletterSubscriber::create([
            'email' => 'reader@example.com',
            'is_active' => false,
            'unsubscribed_at' => now()->subMonth(),
        ]);

        // email is unique; a naive create() would 500 here.
        $this->postJson('/api/v1/newsletter/subscribe', ['email' => 'reader@example.com'])
            ->assertCreated();

        $subscriber = NewsletterSubscriber::where('email', 'reader@example.com')->first();
        $this->assertTrue($subscriber->is_active);
        $this->assertNull($subscriber->unsubscribed_at);
        $this->assertSame(1, NewsletterSubscriber::count());
    }

    public function test_newsletter_signup_validates_the_address(): void
    {
        $this->postJson('/api/v1/newsletter/subscribe', ['email' => 'nope'])->assertStatus(422);
    }

    public function test_sitemap_feed_pages_through_contests_with_a_cursor(): void
    {
        Contest::factory()->count(3)->published()->create();
        Contest::factory()->pending()->create();

        $first = $this->getJson('/api/v1/sitemap-feed?per_page=2')->assertOk();

        $first->assertJsonCount(2, 'data');
        $this->assertNotNull($first->json('meta.next_cursor'));
        $this->assertArrayNotHasKey('total', $first->json('meta'));

        $second = $this->getJson('/api/v1/sitemap-feed?per_page=2&cursor='.$first->json('meta.next_cursor'))->assertOk();

        // Only the three published contests, never the pending one.
        $second->assertJsonCount(1, 'data');
        $this->assertNull($second->json('meta.next_cursor'));
    }

    public function test_sitemap_feed_serves_other_content_types(): void
    {
        Page::factory()->create();
        Page::factory()->draft()->create();

        $this->getJson('/api/v1/sitemap-feed?type=pages')
            ->assertOk()
            ->assertJsonCount(1, 'data');
    }

    public function test_sitemap_feed_rejects_an_unknown_type(): void
    {
        $this->getJson('/api/v1/sitemap-feed?type=secrets')->assertStatus(422);
    }

    public function test_sitemap_counts_are_returned(): void
    {
        Contest::factory()->count(2)->published()->create();
        Page::factory()->create();

        $this->getJson('/api/v1/sitemap-counts')
            ->assertOk()
            ->assertJsonPath('data.contests', 2)
            ->assertJsonPath('data.pages', 1);
    }
}
