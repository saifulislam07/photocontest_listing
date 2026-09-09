<?php

namespace Tests\Feature\Api\V1;

use App\Models\User;
use App\Notifications\ResetPasswordNotification;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;

/**
 * The forgot -> email -> reset journey, end to end.
 */
class PasswordResetTest extends ApiTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        // This file covers the React flow, so the front end is configured here;
        // phpunit.xml leaves it empty so the Blade tests keep their own path.
        config(['app.frontend_url' => 'https://photocontests.test']);
    }

    public function test_a_reset_link_is_sent_for_a_known_address(): void
    {
        Notification::fake();

        $user = User::factory()->create(['email' => 'user@example.com']);

        $this->postJson('/api/v1/auth/forgot-password', ['email' => 'user@example.com'])
            ->assertOk();

        Notification::assertSentTo($user, ResetPasswordNotification::class);
    }

    public function test_the_link_points_at_the_react_app_when_one_is_configured(): void
    {
        Notification::fake();

        $user = User::factory()->create(['email' => 'user@example.com']);

        $this->postJson('/api/v1/auth/forgot-password', ['email' => 'user@example.com'])->assertOk();

        Notification::assertSentTo($user, ResetPasswordNotification::class, function ($notification) use ($user) {
            $body = $notification->toMail($user)->render();

            return str_contains($body, 'https://photocontests.test/reset-password/')
                && str_contains($body, urlencode('user@example.com'));
        });
    }

    public function test_the_link_stays_on_the_blade_site_when_no_front_end_is_configured(): void
    {
        Notification::fake();
        // The migration keeps both front ends live; an unset frontend_url must
        // not silently move Blade users onto the React app.
        config(['app.frontend_url' => '']);

        $user = User::factory()->create(['email' => 'user@example.com']);

        $this->postJson('/api/v1/auth/forgot-password', ['email' => 'user@example.com'])->assertOk();

        Notification::assertSentTo($user, ResetPassword::class);
    }

    public function test_an_unknown_address_still_reports_success(): void
    {
        Notification::fake();

        // Otherwise this endpoint is an account enumeration oracle.
        $this->postJson('/api/v1/auth/forgot-password', ['email' => 'nobody@example.com'])
            ->assertOk();

        Notification::assertNothingSent();
    }

    public function test_a_password_can_be_reset_with_a_valid_token(): void
    {
        $user = User::factory()->create([
            'email' => 'user@example.com',
            'password' => Hash::make('old-password'),
        ]);

        $token = Password::createToken($user);

        $this->postJson('/api/v1/auth/reset-password', [
            'token' => $token,
            'email' => 'user@example.com',
            'password' => 'brand-new-password',
            'password_confirmation' => 'brand-new-password',
        ])->assertOk();

        $this->assertTrue(Hash::check('brand-new-password', $user->fresh()->password));
    }

    public function test_resetting_revokes_every_existing_token(): void
    {
        $user = User::factory()->create(['email' => 'user@example.com']);
        $user->createToken('phone');
        $user->createToken('laptop');

        $this->postJson('/api/v1/auth/reset-password', [
            'token' => Password::createToken($user),
            'email' => 'user@example.com',
            'password' => 'brand-new-password',
            'password_confirmation' => 'brand-new-password',
        ])->assertOk();

        // A reset is usually a response to compromise; other sessions must die.
        $this->assertSame(0, $user->tokens()->count());
    }

    public function test_an_invalid_token_is_rejected(): void
    {
        User::factory()->create(['email' => 'user@example.com', 'password' => Hash::make('old-password')]);

        $response = $this->postJson('/api/v1/auth/reset-password', [
            'token' => 'not-a-real-token',
            'email' => 'user@example.com',
            'password' => 'brand-new-password',
            'password_confirmation' => 'brand-new-password',
        ]);

        $response->assertStatus(422);
        $this->assertErrorEnvelope($response, 'VALIDATION_ERROR');
    }

    public function test_a_token_cannot_be_used_twice(): void
    {
        $user = User::factory()->create(['email' => 'user@example.com']);
        $token = Password::createToken($user);

        $payload = [
            'token' => $token,
            'email' => 'user@example.com',
            'password' => 'brand-new-password',
            'password_confirmation' => 'brand-new-password',
        ];

        $this->postJson('/api/v1/auth/reset-password', $payload)->assertOk();
        $this->postJson('/api/v1/auth/reset-password', $payload)->assertStatus(422);
    }

    public function test_the_new_password_must_be_confirmed(): void
    {
        $user = User::factory()->create(['email' => 'user@example.com']);

        $this->postJson('/api/v1/auth/reset-password', [
            'token' => Password::createToken($user),
            'email' => 'user@example.com',
            'password' => 'brand-new-password',
            'password_confirmation' => 'something-else',
        ])->assertStatus(422);
    }

    public function test_the_new_password_has_a_minimum_length(): void
    {
        $user = User::factory()->create(['email' => 'user@example.com']);

        $this->postJson('/api/v1/auth/reset-password', [
            'token' => Password::createToken($user),
            'email' => 'user@example.com',
            'password' => 'short',
            'password_confirmation' => 'short',
        ])->assertStatus(422);
    }

    public function test_reset_is_rate_limited(): void
    {
        User::factory()->create(['email' => 'user@example.com']);

        for ($attempt = 0; $attempt < 5; $attempt++) {
            $this->postJson('/api/v1/auth/reset-password', [
                'token' => 'wrong',
                'email' => 'user@example.com',
                'password' => 'brand-new-password',
                'password_confirmation' => 'brand-new-password',
            ])->assertStatus(422);
        }

        $this->postJson('/api/v1/auth/reset-password', [
            'token' => 'wrong',
            'email' => 'user@example.com',
            'password' => 'brand-new-password',
            'password_confirmation' => 'brand-new-password',
        ])->assertStatus(429);
    }
}
