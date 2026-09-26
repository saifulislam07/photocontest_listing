<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * /backdoor is the staff entrance: its own page in the admin theme, and
 * only accounts with a staff role get through it.
 */
class AdminLoginTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RolePermissionSeeder::class);
    }

    public function test_the_page_is_the_admin_themed_login_and_stays_out_of_search(): void
    {
        $this->get(route('admin.login'))
            ->assertOk()
            ->assertSee('Sign in to admin')
            ->assertSee('images/admin-logo.svg', false)
            ->assertSee('<meta name="robots" content="noindex, nofollow">', false)
            ->assertDontSee('Create an account');
    }

    public function test_staff_sign_in_to_the_dashboard(): void
    {
        $editor = User::factory()->create();
        $editor->assignRole('Editor');

        $this->post(route('admin.login.store'), ['email' => $editor->email, 'password' => 'password'])
            ->assertRedirect(route('admin.dashboard'));

        $this->assertAuthenticatedAs($editor);
    }

    public function test_a_member_without_a_staff_role_is_turned_away(): void
    {
        $member = User::factory()->create();

        $this->from(route('admin.login'))
            ->post(route('admin.login.store'), ['email' => $member->email, 'password' => 'password'])
            ->assertRedirect(route('admin.login'))
            ->assertSessionHasErrors(['email' => 'This account does not have admin access.']);

        $this->assertGuest();
    }

    public function test_a_wrong_password_shows_the_error_on_the_page(): void
    {
        $editor = User::factory()->create();
        $editor->assignRole('Editor');

        $this->from(route('admin.login'))
            ->followingRedirects()
            ->post(route('admin.login.store'), ['email' => $editor->email, 'password' => 'not-it'])
            ->assertSee('These credentials do not match our records.')
            ->assertSee('role="alert"', false);

        $this->assertGuest();
    }
}
