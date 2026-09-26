<?php

namespace Tests\Feature\Api\V1;

use App\Models\Payment;
use App\Models\SubscriptionPackage;
use App\Models\User;
use App\Models\UserSubscription;

/**
 * Picking a plan and reporting the offline payment for it.
 */
class SubscriptionPaymentTest extends ApiTestCase
{
    public function test_choosing_the_same_plan_twice_reuses_the_pending_order(): void
    {
        $user = $this->actingAsApiUser();
        $package = SubscriptionPackage::factory()->create();

        $first = $this->postJson("/api/v1/packages/{$package->slug}/subscribe")->assertCreated();
        $this->postJson("/api/v1/packages/{$package->slug}/subscribe")
            ->assertOk()
            ->assertJsonPath('data.id', $first->json('data.id'));

        $this->assertSame(1, $user->subscriptions()->count());
    }

    public function test_switching_plans_cancels_the_unpaid_pick(): void
    {
        $this->actingAsApiUser();
        $basic = SubscriptionPackage::factory()->create();
        $pro = SubscriptionPackage::factory()->create();

        $old = $this->postJson("/api/v1/packages/{$basic->slug}/subscribe")->json('data.id');
        $this->postJson("/api/v1/packages/{$pro->slug}/subscribe")->assertCreated();

        $this->assertDatabaseHas('user_subscriptions', ['id' => $old, 'status' => 'cancelled']);
        $this->getJson('/api/v1/subscriptions/pending')
            ->assertOk()
            ->assertJsonPath('data.package.slug', $pro->slug);
    }

    public function test_a_member_can_submit_a_payment_for_their_pending_plan(): void
    {
        $user = $this->actingAsApiUser();
        $package = SubscriptionPackage::factory()->create(['price' => 12.5]);
        $subscription = UserSubscription::factory()->pendingPayment()->create([
            'user_id' => $user->id,
            'subscription_package_id' => $package->id,
        ]);

        $this->postJson("/api/v1/subscriptions/{$subscription->id}/payment", [
            'method' => 'bkash',
            'transaction_id' => ' TXN123 ',
        ])
            ->assertCreated()
            ->assertJsonPath('data.payment.status', 'pending')
            ->assertJsonPath('data.payment.transaction_id', 'TXN123');

        $this->assertDatabaseHas('payments', [
            'user_subscription_id' => $subscription->id,
            'gateway' => 'bkash',
            'transaction_id' => 'TXN123',
            'amount' => 12.5,
            'status' => 'pending',
        ]);
    }

    public function test_a_second_payment_cannot_be_sent_while_one_is_under_review(): void
    {
        $user = $this->actingAsApiUser();
        $subscription = UserSubscription::factory()->pendingPayment()->create(['user_id' => $user->id]);

        $this->postJson("/api/v1/subscriptions/{$subscription->id}/payment", ['method' => 'bkash', 'transaction_id' => 'A1'])
            ->assertCreated();
        $this->postJson("/api/v1/subscriptions/{$subscription->id}/payment", ['method' => 'bkash', 'transaction_id' => 'A2'])
            ->assertStatus(409);
    }

    public function test_a_used_transaction_id_is_refused(): void
    {
        $other = UserSubscription::factory()->pendingPayment()->create();
        Payment::create([
            'user_id' => $other->user_id,
            'user_subscription_id' => $other->id,
            'gateway' => 'nagad',
            'transaction_id' => 'SAME',
            'amount' => 5,
            'status' => 'approved',
        ]);

        $user = $this->actingAsApiUser();
        $subscription = UserSubscription::factory()->pendingPayment()->create(['user_id' => $user->id]);

        $response = $this->postJson("/api/v1/subscriptions/{$subscription->id}/payment", ['method' => 'nagad', 'transaction_id' => 'SAME'])
            ->assertStatus(409);

        $this->assertErrorEnvelope($response, 'DUPLICATE_TRANSACTION');
    }

    public function test_another_members_order_is_not_found(): void
    {
        $subscription = UserSubscription::factory()->pendingPayment()->create(['user_id' => User::factory()]);
        $this->actingAsApiUser();

        $this->postJson("/api/v1/subscriptions/{$subscription->id}/payment", ['method' => 'bkash', 'transaction_id' => 'X'])
            ->assertNotFound();
    }

    public function test_the_method_must_be_a_known_one(): void
    {
        $user = $this->actingAsApiUser();
        $subscription = UserSubscription::factory()->pendingPayment()->create(['user_id' => $user->id]);

        $this->postJson("/api/v1/subscriptions/{$subscription->id}/payment", ['method' => 'paypal', 'transaction_id' => 'X'])
            ->assertStatus(422);
    }
}
