<?php

namespace Tests\Feature\Admin;

use App\Models\SubscriptionPackage;

/**
 * AdminLTE's switch submits "true" unless told otherwise, and Laravel's
 * boolean rule rejects that string — so switching anything on failed
 * validation. Every switch must submit 1.
 */
class SwitchValueTest extends AdminTestCase
{
    public function test_admin_switches_submit_a_value_the_boolean_rule_accepts(): void
    {
        $this->actingAsAdmin();

        foreach ([
            route('admin.contest-sites.create'),
            route('admin.subscription-packages.create'),
            route('admin.settings.edit'),
            route('admin.categories.create'),
            route('admin.countries.create'),
            route('admin.menus.create'),
            route('admin.blog-posts.create'),
            route('admin.pages.create'),
        ] as $url) {
            $html = $this->get($url)->assertOk()->getContent();

            preg_match_all('/<input type="checkbox"[^>]*>/', $html, $boxes);

            $this->assertNotEmpty($boxes[0], "No checkboxes on {$url}");

            foreach ($boxes[0] as $box) {
                $this->assertStringNotContainsString('value="true"', $box, "A switch on {$url} still submits \"true\"");
            }
        }
    }

    public function test_switching_a_package_on_is_saved(): void
    {
        $this->actingAsAdmin();
        $package = SubscriptionPackage::factory()->create(['is_featured' => false]);

        $this->put(route('admin.subscription-packages.update', $package), [
            ...$package->only(['name', 'price', 'currency', 'duration_days', 'daily_link_view_limit']),
            'is_featured' => '1',
            'is_active' => '1',
        ])->assertSessionHasNoErrors();

        $this->assertTrue((bool) $package->refresh()->is_featured);
    }
}
