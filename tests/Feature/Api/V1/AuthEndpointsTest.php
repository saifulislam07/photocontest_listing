<?php

namespace Tests\Feature\Api\V1;

use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Laravel\Sanctum\Sanctum;
use Spatie\Permission\Models\Role;

class AuthEndpointsTest extends ApiTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Role::findOrCreate('Free User');
    }

    public function test_register_creates_a_user_and_returns_a_token(): void
    {
        $response = $this->postJson('/api/v1/auth/register', [
            'name' => 'Rafi Ahmed',
            'email' => 'rafi@example.com',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ]);

        $response->assertCreated();
        $this->assertSuccessEnvelope($response);
        $response->assertJsonPath('data.token_type', 'Bearer')
            ->assertJsonPath('data.user.email', 'rafi@example.com');

        $this->assertNotEmpty($response->json('data.access_token'));
        $this->assertDatabaseHas('users', ['email' => 'rafi@example.com']);
        $this->assertTrue(User::where('email', 'rafi@example.com')->first()->hasRole('Free User'));
    }

    public function test_issued_tokens_expire_and_carry_only_the_user_ability(): void
    {
        config(['sanctum.expiration' => 60 * 24 * 30]);

        $response = $this->postJson('/api/v1/auth/register', [
            'name' => 'Rafi Ahmed',
            'email' => 'rafi@example.com',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ])->assertCreated();

        // Plan 4.2: a leaked token has to stop working on its own.
        $this->assertNotNull($response->json('data.expires_at'));

        $token = User::where('email', 'rafi@example.com')->first()->tokens()->first();
        $this->assertSame(['user'], $token->abilities);
        $this->assertNotNull($token->expires_at);
    }

    public function test_register_rejects_a_duplicate_email(): void
    {
        User::factory()->create(['email' => 'taken@example.com']);

        $response = $this->postJson('/api/v1/auth/register', [
            'name' => 'Someone',
            'email' => 'taken@example.com',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ]);

        $response->assertStatus(422);
        $this->assertErrorEnvelope($response, 'VALIDATION_ERROR');
        $response->assertJsonPath('errors.email.0', fn ($message) => is_string($message));
    }

    public function test_login_returns_a_token_for_valid_credentials(): void
    {
        User::factory()->create([
            'email' => 'user@example.com',
            'password' => Hash::make('secret123'),
        ]);

        $response = $this->postJson('/api/v1/auth/login', [
            'email' => 'user@example.com',
            'password' => 'secret123',
        ]);

        $response->assertOk();
        $this->assertNotEmpty($response->json('data.access_token'));
    }

    public function test_login_rejects_a_wrong_password(): void
    {
        User::factory()->create([
            'email' => 'user@example.com',
            'password' => Hash::make('secret123'),
        ]);

        $response = $this->postJson('/api/v1/auth/login', [
            'email' => 'user@example.com',
            'password' => 'wrong-password',
        ]);

        $response->assertStatus(422);
        $this->assertErrorEnvelope($response, 'VALIDATION_ERROR');
    }

    public function test_login_is_rate_limited_per_ip_and_identity(): void
    {
        User::factory()->create([
            'email' => 'user@example.com',
            'password' => Hash::make('secret123'),
        ]);

        // Plan 4.2 caps credential attempts at 5/min.
        for ($attempt = 0; $attempt < 5; $attempt++) {
            $this->postJson('/api/v1/auth/login', [
                'email' => 'user@example.com',
                'password' => 'wrong-password',
            ])->assertStatus(422);
        }

        $response = $this->postJson('/api/v1/auth/login', [
            'email' => 'user@example.com',
            'password' => 'secret123',
        ]);

        $response->assertStatus(429);
        $this->assertErrorEnvelope($response, 'RATE_LIMITED');
    }

    public function test_forgot_password_requires_a_valid_email(): void
    {
        $this->postJson('/api/v1/auth/forgot-password', ['email' => 'not-an-email'])
            ->assertStatus(422);
    }

    public function test_me_returns_the_authenticated_user(): void
    {
        $user = $this->actingAsApiUser();

        $this->getJson('/api/v1/auth/me')
            ->assertOk()
            ->assertJsonPath('data.email', $user->email);
    }

    public function test_me_requires_authentication(): void
    {
        $response = $this->getJson('/api/v1/auth/me');

        $response->assertUnauthorized();
        $this->assertErrorEnvelope($response, 'UNAUTHENTICATED');
    }

    public function test_profile_can_be_updated(): void
    {
        $user = $this->actingAsApiUser();

        $this->patchJson('/api/v1/auth/profile', [
            'name' => 'New Name',
            'email' => $user->email,
        ])
            ->assertOk()
            ->assertJsonPath('data.name', 'New Name');

        $this->assertSame('New Name', $user->fresh()->name);
    }

    public function test_profile_update_rejects_an_email_already_taken(): void
    {
        $this->actingAsApiUser();
        $other = User::factory()->create();

        $this->patchJson('/api/v1/auth/profile', [
            'name' => 'New Name',
            'email' => $other->email,
        ])->assertStatus(422);
    }

    public function test_password_can_be_changed_with_the_current_password(): void
    {
        $user = User::factory()->create(['password' => Hash::make('old-password')]);
        $this->actingAsApiUser($user);

        $this->putJson('/api/v1/auth/password', [
            'current_password' => 'old-password',
            'password' => 'new-password-1',
            'password_confirmation' => 'new-password-1',
        ])->assertOk();

        $this->assertTrue(Hash::check('new-password-1', $user->fresh()->password));
    }

    public function test_password_change_rejects_a_wrong_current_password(): void
    {
        $user = User::factory()->create(['password' => Hash::make('old-password')]);
        $this->actingAsApiUser($user);

        $this->putJson('/api/v1/auth/password', [
            'current_password' => 'not-the-password',
            'password' => 'new-password-1',
            'password_confirmation' => 'new-password-1',
        ])->assertStatus(422);

        $this->assertTrue(Hash::check('old-password', $user->fresh()->password));
    }

    public function test_logout_revokes_only_the_current_token(): void
    {
        $user = User::factory()->create();
        $user->createToken('other-device');
        Sanctum::actingAs($user, ['user']);

        $this->postJson('/api/v1/auth/logout')->assertOk();

        // Sanctum::actingAs() uses a transient token, so the real one survives.
        $this->assertSame(1, $user->tokens()->count());
    }

    public function test_logout_all_revokes_every_token(): void
    {
        $user = User::factory()->create();
        $user->createToken('phone');
        $user->createToken('laptop');
        Sanctum::actingAs($user, ['user']);

        $this->postJson('/api/v1/auth/logout-all')->assertOk();

        $this->assertSame(0, $user->tokens()->count());
    }

    public function test_account_deletion_requires_the_current_password(): void
    {
        $user = User::factory()->create(['password' => Hash::make('secret123')]);
        $this->actingAsApiUser($user);

        $this->deleteJson('/api/v1/auth/account', ['password' => 'wrong'])
            ->assertStatus(422);

        $this->assertDatabaseHas('users', ['id' => $user->id]);

        $this->deleteJson('/api/v1/auth/account', ['password' => 'secret123'])
            ->assertOk();

        $this->assertDatabaseMissing('users', ['id' => $user->id]);
    }

    public function test_resend_verification_is_accepted_for_an_unverified_user(): void
    {
        $user = User::factory()->create(['email_verified_at' => null]);
        $this->actingAsApiUser($user);

        $this->postJson('/api/v1/auth/resend-verification')->assertOk();
    }
}
