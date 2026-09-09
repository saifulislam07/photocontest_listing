<?php

namespace Tests\Feature\Api\V1;

use App\Models\BlogPost;
use App\Models\Category;
use App\Models\Contest;
use App\Models\Page;
use App\Models\SiteSetting;
use App\Models\SubscriptionPackage;

/**
 * Public content endpoints: home, app-config, blog, pages, packages.
 */
class ContentEndpointsTest extends ApiTestCase
{
    public function test_home_returns_every_section(): void
    {
        Contest::factory()->count(2)->published()->create();
        BlogPost::factory()->create();
        Category::factory()->create();

        $response = $this->getJson('/api/v1/home')->assertOk();

        $this->assertSuccessEnvelope($response);
        $response->assertJsonStructure([
            'data' => ['featured_contests', 'deadline_soon', 'categories', 'latest_posts'],
        ]);
        $this->assertCount(2, $response->json('data.featured_contests'));
    }

    public function test_home_excludes_contests_whose_deadline_has_passed(): void
    {
        Contest::factory()->published()->create(['deadline' => today()->subDay()->toDateString()]);
        $upcoming = Contest::factory()->published()->create(['deadline' => today()->addDays(5)->toDateString()]);

        $response = $this->getJson('/api/v1/home')->assertOk();

        $slugs = array_column($response->json('data.deadline_soon'), 'slug');
        $this->assertSame([$upcoming->slug], $slugs);
    }

    public function test_app_config_exposes_access_settings(): void
    {
        SiteSetting::updateOrCreate(['key' => 'daily_free_link_view_limit'], ['value' => '7']);
        SiteSetting::updateOrCreate(['key' => 'guest_can_view_links'], ['value' => '1']);

        $this->getJson('/api/v1/app-config')
            ->assertOk()
            ->assertJsonPath('data.access.daily_free_link_view_limit', 7)
            ->assertJsonPath('data.access.guest_can_view_links', true)
            ->assertJsonStructure(['data' => ['app', 'access', 'tracking', 'links']]);
    }

    public function test_app_config_reflects_a_setting_change_immediately(): void
    {
        SiteSetting::updateOrCreate(['key' => 'daily_free_link_view_limit'], ['value' => '2']);

        $this->getJson('/api/v1/app-config')
            ->assertOk()
            ->assertJsonPath('data.access.daily_free_link_view_limit', 2);

        // Settings are cached for an hour; the model's saved() hook has to drop
        // that cache or the admin panel appears to do nothing.
        SiteSetting::updateOrCreate(['key' => 'daily_free_link_view_limit'], ['value' => '9']);

        $this->getJson('/api/v1/app-config')
            ->assertOk()
            ->assertJsonPath('data.access.daily_free_link_view_limit', 9);
    }

    public function test_blog_index_lists_only_published_posts(): void
    {
        $published = BlogPost::factory()->create();
        BlogPost::factory()->draft()->create();

        $this->getJson('/api/v1/blog')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.slug', $published->slug);
    }

    public function test_blog_show_returns_a_published_post(): void
    {
        $post = BlogPost::factory()->create();

        $this->getJson("/api/v1/blog/{$post->slug}")
            ->assertOk()
            ->assertJsonPath('data.slug', $post->slug);
    }

    public function test_blog_show_hides_a_draft(): void
    {
        $post = BlogPost::factory()->draft()->create();

        $response = $this->getJson("/api/v1/blog/{$post->slug}");

        $response->assertNotFound();
        $this->assertErrorEnvelope($response, 'NOT_FOUND');
    }

    public function test_pages_index_lists_only_published_pages(): void
    {
        $published = Page::factory()->create();
        Page::factory()->draft()->create();

        $this->getJson('/api/v1/pages')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.slug', $published->slug);
    }

    public function test_page_show_returns_a_published_page(): void
    {
        $page = Page::factory()->create();

        $this->getJson("/api/v1/pages/{$page->slug}")
            ->assertOk()
            ->assertJsonPath('data.slug', $page->slug);
    }

    public function test_page_show_hides_a_draft(): void
    {
        $page = Page::factory()->draft()->create();

        $this->getJson("/api/v1/pages/{$page->slug}")->assertNotFound();
    }

    public function test_packages_index_lists_active_packages_featured_first(): void
    {
        $plain = SubscriptionPackage::factory()->create();
        $featured = SubscriptionPackage::factory()->create(['is_featured' => true]);
        SubscriptionPackage::factory()->inactive()->create();

        $response = $this->getJson('/api/v1/packages')->assertOk();

        $response->assertJsonCount(2, 'data')
            ->assertJsonPath('data.0.slug', $featured->slug)
            ->assertJsonPath('data.1.slug', $plain->slug);
    }

    public function test_package_show_hides_an_inactive_package(): void
    {
        $package = SubscriptionPackage::factory()->inactive()->create();

        $this->getJson("/api/v1/packages/{$package->slug}")->assertNotFound();
    }

    public function test_unknown_route_returns_the_error_envelope(): void
    {
        $response = $this->getJson('/api/v1/does-not-exist');

        $response->assertNotFound();
        $this->assertErrorEnvelope($response, 'NOT_FOUND');
    }
}
