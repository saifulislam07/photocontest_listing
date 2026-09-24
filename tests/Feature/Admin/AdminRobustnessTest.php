<?php

namespace Tests\Feature\Admin;

use App\Models\Contest;
use App\Models\SubscriptionPackage;
use App\Models\UserSubscription;

/**
 * Admin actions that used to end in a 500 error page.
 */
class AdminRobustnessTest extends AdminTestCase
{
    public function test_two_contests_with_the_same_title_get_distinct_slugs(): void
    {
        $this->actingAsAdmin();
        $fields = ['title' => 'Autumn Light Prize', 'status' => 'pending', 'entry_fee' => 0, 'currency' => 'USD'];

        $this->post(route('admin.contests.store'), $fields)->assertRedirect(route('admin.contests.index'));
        $this->post(route('admin.contests.store'), $fields)->assertRedirect(route('admin.contests.index'));

        $this->assertSame(
            ['autumn-light-prize', 'autumn-light-prize-2'],
            Contest::orderBy('id')->pluck('slug')->all(),
        );
    }

    public function test_a_soft_deleted_contest_still_reserves_its_slug(): void
    {
        $this->actingAsAdmin();
        Contest::factory()->create(['slug' => 'autumn-light-prize'])->delete();

        $this->post(route('admin.contests.store'), [
            'title' => 'Autumn Light Prize', 'status' => 'pending', 'entry_fee' => 0, 'currency' => 'USD',
        ])->assertRedirect(route('admin.contests.index'));

        $this->assertDatabaseHas('contests', ['slug' => 'autumn-light-prize-2']);
    }

    public function test_two_packages_with_the_same_name_get_distinct_slugs(): void
    {
        $this->actingAsAdmin();
        $fields = ['name' => 'Pro', 'price' => 5, 'currency' => 'USD', 'duration_days' => 30];

        $this->post(route('admin.subscription-packages.store'), $fields)->assertRedirect();
        $this->post(route('admin.subscription-packages.store'), $fields)->assertRedirect();

        $this->assertSame(['pro', 'pro-2'], SubscriptionPackage::orderBy('id')->pluck('slug')->all());
    }

    public function test_a_package_with_subscriptions_is_kept_with_an_explanation(): void
    {
        $this->actingAsAdmin();
        $package = UserSubscription::factory()->create()->package;

        $this->from(route('admin.subscription-packages.index'))
            ->delete(route('admin.subscription-packages.destroy', $package))
            ->assertRedirect(route('admin.subscription-packages.index'))
            ->assertSessionHas('error');

        $this->assertModelExists($package);

        // And the message is actually shown.
        $this->get(route('admin.subscription-packages.index'))->assertSee('cannot be deleted');
    }

    public function test_bulk_delete_removes_unused_packages_and_keeps_used_ones(): void
    {
        $this->actingAsAdmin();
        $used = UserSubscription::factory()->create()->package;
        $unused = SubscriptionPackage::factory()->create();

        $this->delete(route('admin.subscription-packages.bulk-destroy'), ['ids' => [$used->id, $unused->id]])
            ->assertSessionHas('status', '1 packages deleted.')
            ->assertSessionHas('error');

        $this->assertModelExists($used);
        $this->assertModelMissing($unused);
    }

    public function test_success_messages_are_shown_after_a_save(): void
    {
        $this->actingAsAdmin();

        $this->followingRedirects()
            ->post(route('admin.categories.store'), ['name' => 'Wildlife', 'is_active' => '1'])
            ->assertOk()
            ->assertSee('Category saved.');
    }
}
