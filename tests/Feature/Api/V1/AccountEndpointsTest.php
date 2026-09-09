<?php

namespace Tests\Feature\Api\V1;

use App\Models\Contest;
use App\Models\SubscriptionPackage;
use App\Models\UserSubscription;

/**
 * Authenticated account endpoints: profile, favorites, devices, subscriptions,
 * reports and support.
 */
class AccountEndpointsTest extends ApiTestCase
{
    public function test_profile_returns_the_current_user(): void
    {
        $user = $this->actingAsApiUser();

        $this->getJson('/api/v1/user/profile')
            ->assertOk()
            ->assertJsonPath('data.email', $user->email);
    }

    public function test_viewed_contests_lists_what_the_user_opened(): void
    {
        $user = $this->actingAsApiUser();
        $contest = Contest::factory()->published()->create();

        $this->getJson("/api/v1/contests/{$contest->slug}")->assertOk();

        $this->getJson('/api/v1/user/viewed-contests')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.slug', $contest->slug);
    }

    public function test_favorites_can_be_added_listed_and_removed(): void
    {
        $user = $this->actingAsApiUser();
        $contest = Contest::factory()->published()->create();

        $this->postJson("/api/v1/favorites/{$contest->slug}")->assertOk();
        $this->assertDatabaseHas('user_favorite_contests', [
            'user_id' => $user->id,
            'contest_id' => $contest->id,
        ]);

        $this->getJson('/api/v1/favorites')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.slug', $contest->slug);

        $this->deleteJson("/api/v1/favorites/{$contest->slug}")->assertOk();
        $this->assertDatabaseMissing('user_favorite_contests', [
            'user_id' => $user->id,
            'contest_id' => $contest->id,
        ]);
    }

    public function test_favouriting_twice_does_not_duplicate_the_row(): void
    {
        $this->actingAsApiUser();
        $contest = Contest::factory()->published()->create();

        $this->postJson("/api/v1/favorites/{$contest->slug}")->assertOk();
        $this->postJson("/api/v1/favorites/{$contest->slug}")->assertOk();

        $this->assertDatabaseCount('user_favorite_contests', 1);
    }

    public function test_an_unpublished_contest_cannot_be_favourited(): void
    {
        $this->actingAsApiUser();
        $contest = Contest::factory()->pending()->create();

        $this->postJson("/api/v1/favorites/{$contest->slug}")->assertNotFound();
    }

    public function test_favorites_require_authentication(): void
    {
        $this->getJson('/api/v1/favorites')->assertUnauthorized();
    }

    public function test_a_device_token_can_be_registered_and_removed(): void
    {
        $user = $this->actingAsApiUser();

        $this->postJson('/api/v1/devices', [
            'fcm_token' => 'token-abc',
            'platform' => 'android',
            'device_id' => 'device-1',
            'app_version' => '1.0.0',
        ])->assertOk();

        $this->assertDatabaseHas('user_devices', [
            'user_id' => $user->id,
            'fcm_token' => 'token-abc',
        ]);

        // Re-registering the same token updates the row instead of adding one.
        $this->postJson('/api/v1/devices', [
            'fcm_token' => 'token-abc',
            'platform' => 'ios',
        ])->assertOk();

        $this->assertDatabaseCount('user_devices', 1);

        $this->deleteJson('/api/v1/devices', ['fcm_token' => 'token-abc'])->assertOk();
        $this->assertDatabaseCount('user_devices', 0);
    }

    public function test_device_registration_validates_the_platform(): void
    {
        $this->actingAsApiUser();

        $this->postJson('/api/v1/devices', [
            'fcm_token' => 'token-abc',
            'platform' => 'blackberry',
        ])->assertStatus(422);
    }

    public function test_subscribing_creates_a_pending_subscription(): void
    {
        $user = $this->actingAsApiUser();
        $package = SubscriptionPackage::factory()->create();

        $this->postJson("/api/v1/packages/{$package->slug}/subscribe")
            ->assertCreated()
            ->assertJsonPath('data.status', 'pending_payment');

        $this->assertDatabaseHas('user_subscriptions', [
            'user_id' => $user->id,
            'subscription_package_id' => $package->id,
            'status' => 'pending_payment',
        ]);
    }

    public function test_an_inactive_package_cannot_be_subscribed_to(): void
    {
        $this->actingAsApiUser();
        $package = SubscriptionPackage::factory()->inactive()->create();

        $this->postJson("/api/v1/packages/{$package->slug}/subscribe")->assertNotFound();
    }

    public function test_active_subscription_endpoint_returns_the_live_one(): void
    {
        $user = $this->actingAsApiUser();
        $package = SubscriptionPackage::factory()->create();
        UserSubscription::factory()->create([
            'user_id' => $user->id,
            'subscription_package_id' => $package->id,
        ]);
        UserSubscription::factory()->expired()->create(['user_id' => $user->id]);

        $this->getJson('/api/v1/subscriptions/active')
            ->assertOk()
            ->assertJsonPath('data.status', 'active')
            ->assertJsonPath('data.package.slug', $package->slug);
    }

    public function test_active_subscription_endpoint_returns_null_when_there_is_none(): void
    {
        $user = $this->actingAsApiUser();
        UserSubscription::factory()->expired()->create(['user_id' => $user->id]);

        $this->getJson('/api/v1/subscriptions/active')
            ->assertOk()
            ->assertJsonPath('data', null);
    }

    public function test_subscription_history_lists_every_subscription(): void
    {
        $user = $this->actingAsApiUser();
        UserSubscription::factory()->create(['user_id' => $user->id]);
        UserSubscription::factory()->expired()->create(['user_id' => $user->id]);

        $this->getJson('/api/v1/subscriptions/history')
            ->assertOk()
            ->assertJsonCount(2, 'data');
    }

    public function test_a_report_can_be_filed(): void
    {
        $contest = Contest::factory()->published()->create();

        $this->postJson('/api/v1/reports', [
            'contest_id' => $contest->id,
            'type' => 'incorrect_contest',
            'subject' => 'Dead link',
            'message' => 'The submission link returns a 404.',
        ])->assertCreated();

        $this->assertDatabaseHas('user_reports', [
            'contest_id' => $contest->id,
            'status' => 'open',
        ]);
    }

    public function test_a_report_requires_a_message(): void
    {
        $this->postJson('/api/v1/reports', ['subject' => 'No body'])->assertStatus(422);
    }

    public function test_a_support_message_can_be_sent(): void
    {
        $this->postJson('/api/v1/contact-support', [
            'name' => 'Rafi',
            'email' => 'rafi@example.com',
            'subject' => 'Billing',
            'message' => 'I was charged twice.',
        ])->assertCreated();

        $this->assertDatabaseHas('contact_messages', ['email' => 'rafi@example.com']);
    }

    public function test_a_support_message_validates_the_email(): void
    {
        $this->postJson('/api/v1/contact-support', [
            'name' => 'Rafi',
            'email' => 'not-an-email',
            'message' => 'Hello',
        ])->assertStatus(422);
    }
}
