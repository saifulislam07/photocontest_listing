<?php

namespace Tests\Feature\Admin;

use App\Models\Contest;
use App\Models\SiteSetting;
use App\Models\SubscriptionPackage;
use App\Models\User;
use PHPUnit\Framework\Attributes\DataProvider;

/**
 * Every admin section is gated by its own permission. Previously only the
 * form saves checked, so any staff role could read member emails, change
 * settings, create campaigns or delete sponsors and packages.
 */
class AdminPermissionsTest extends AdminTestCase
{
    /** section route => permission it needs */
    private const SECTIONS = [
        'admin.contests.index' => 'Manage contests',
        'admin.contest-sites.index' => 'Manage contest sites',
        'admin.members.index' => 'Manage users',
        'admin.email-marketing.index' => 'Manage email marketing',
        'admin.advertisements.index' => 'Manage advertisements',
        'admin.subscription-packages.index' => 'Manage subscriptions',
        'admin.payments.index' => 'Manage payments',
        'admin.categories.index' => 'Manage content',
        'admin.settings.edit' => 'Manage settings',
    ];

    public static function roles(): array
    {
        return [['Super Admin'], ['Admin'], ['Editor'], ['Moderator']];
    }

    #[DataProvider('roles')]
    public function test_each_role_reaches_exactly_the_sections_it_is_permitted(string $role): void
    {
        $user = $this->actingAsAdmin($role);

        $this->get(route('admin.dashboard'))->assertOk();

        foreach (self::SECTIONS as $route => $permission) {
            $expected = $user->can($permission) ? 200 : 403;

            $this->assertSame(
                $expected,
                $this->get(route($route))->status(),
                "{$role} on {$route} (needs {$permission})",
            );
        }
    }

    public function test_the_sidebar_only_lists_sections_the_role_can_open(): void
    {
        $this->actingAsAdmin('Moderator');

        $this->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee(route('admin.contests.index'), false)
            ->assertDontSee(route('admin.members.index'), false)
            ->assertDontSee(route('admin.settings.edit'), false)
            ->assertDontSee(route('admin.email-marketing.index'), false);
    }

    public function test_a_moderator_cannot_change_settings_delete_packages_or_create_campaigns(): void
    {
        $this->actingAsAdmin('Moderator');
        $package = SubscriptionPackage::factory()->create();

        $this->put(route('admin.settings.update'), ['daily_free_link_view_limit' => 999])->assertForbidden();
        $this->delete(route('admin.subscription-packages.destroy', $package))->assertForbidden();
        $this->post(route('admin.email-marketing.campaigns.store'), ['name' => 'x', 'subject' => 'y', 'status' => 'ready'])
            ->assertForbidden();

        $this->assertNull(SiteSetting::where('key', 'daily_free_link_view_limit')->value('value'));
        $this->assertModelExists($package);
        $this->assertDatabaseCount('email_campaigns', 0);
    }

    public function test_a_moderator_can_draft_but_not_publish(): void
    {
        $this->actingAsAdmin('Moderator');
        $fields = ['title' => 'Draft by a moderator', 'entry_fee' => 0, 'currency' => 'USD'];

        $this->post(route('admin.contests.store'), [...$fields, 'status' => 'published'])
            ->assertSessionHasErrors('status');

        $this->post(route('admin.contests.store'), [...$fields, 'status' => 'pending'])
            ->assertSessionHasNoErrors();

        $contest = Contest::firstOrFail();
        $this->assertSame('pending', $contest->status);

        $this->put(route('admin.contests.update', $contest), [...$fields, 'status' => 'published'])
            ->assertSessionHasErrors('status');
    }

    public function test_a_moderator_may_edit_a_contest_that_is_already_published(): void
    {
        $this->actingAsAdmin('Moderator');
        $contest = Contest::factory()->published()->create();

        $this->put(route('admin.contests.update', $contest), [
            'title' => 'Typo fixed',
            'status' => 'published',
            'entry_fee' => 0,
            'currency' => 'USD',
        ])->assertSessionHasNoErrors();

        $this->assertSame('Typo fixed', $contest->refresh()->title);
    }

    public function test_an_editor_can_publish(): void
    {
        $this->actingAsAdmin('Editor');

        $this->post(route('admin.contests.store'), [
            'title' => 'Published by an editor',
            'status' => 'published',
            'entry_fee' => 0,
            'currency' => 'USD',
        ])->assertSessionHasNoErrors();

        $this->assertSame('published', Contest::firstOrFail()->status);
    }

    public function test_members_without_a_staff_role_are_kept_out_entirely(): void
    {
        $this->actingAs(User::factory()->create());

        $this->get(route('admin.dashboard'))->assertForbidden();
    }
}
