<?php

namespace Tests\Feature\Admin;

/**
 * Controllers flash `status` and `error`, but no admin page showed them, so
 * a save or delete gave no feedback at all. They now appear as toasts.
 */
class AdminToastTest extends AdminTestCase
{
    public function test_a_successful_save_shows_a_success_toast(): void
    {
        $this->actingAsAdmin();

        $this->followingRedirects()
            ->post(route('admin.categories.store'), ['name' => 'Landscape'])
            ->assertOk()
            ->assertSee('admin-toast--success', false)
            ->assertSee('Category saved.');
    }

    public function test_an_error_flash_shows_an_error_toast(): void
    {
        $this->actingAsAdmin();

        $this->withSession(['error' => 'This package has member subscriptions.'])
            ->get(route('admin.dashboard'))
            ->assertSee('admin-toast--error', false)
            ->assertSee('role="alert"', false)
            ->assertSee('This package has member subscriptions.');
    }

    public function test_a_failed_form_points_at_the_fields(): void
    {
        $this->actingAsAdmin();

        $this->from(route('admin.contests.create'))
            ->followingRedirects()
            ->post(route('admin.contests.store'), ['status' => 'pending'])
            ->assertSee('Please check the form')
            ->assertSee('The title field is required.');
    }

    public function test_no_toast_without_a_message(): void
    {
        $this->actingAsAdmin();

        $this->get(route('admin.dashboard'))
            ->assertOk()
            ->assertDontSee('data-toast>', false);
    }
}
