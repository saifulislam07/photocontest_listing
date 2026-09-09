<?php

namespace Tests\Feature\Payments;

use App\Models\Payment;
use App\Models\SubscriptionPackage;
use App\Models\User;
use App\Models\UserSubscription;
use App\Services\PaymentRecorder;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Plan 1.3 (9) / 4.2 — a retried gateway webhook must not credit twice.
 */
class PaymentIdempotencyTest extends TestCase
{
    use RefreshDatabase;

    private function recorder(): PaymentRecorder
    {
        return app(PaymentRecorder::class);
    }

    public function test_the_same_gateway_transaction_cannot_be_stored_twice(): void
    {
        $user = User::factory()->create();

        Payment::create([
            'user_id' => $user->id,
            'gateway' => 'stripe',
            'transaction_id' => 'txn_123',
            'amount' => 9.99,
            'status' => 'approved',
        ]);

        $this->expectException(QueryException::class);

        Payment::create([
            'user_id' => $user->id,
            'gateway' => 'stripe',
            'transaction_id' => 'txn_123',
            'amount' => 9.99,
            'status' => 'approved',
        ]);
    }

    public function test_the_same_reference_from_two_gateways_is_allowed(): void
    {
        $user = User::factory()->create();

        $this->recorder()->record($user->id, 'stripe', 'ref-1', ['amount' => 9.99, 'status' => 'pending']);
        $this->recorder()->record($user->id, 'bkash', 'ref-1', ['amount' => 9.99, 'status' => 'pending']);

        $this->assertSame(2, Payment::count());
    }

    public function test_manual_payments_without_a_reference_are_not_deduplicated(): void
    {
        $user = User::factory()->create();

        $this->recorder()->record($user->id, 'manual', null, ['amount' => 5.00, 'status' => 'pending']);
        $this->recorder()->record($user->id, 'manual', null, ['amount' => 5.00, 'status' => 'pending']);

        $this->assertSame(2, Payment::count());
    }

    public function test_a_replayed_webhook_returns_the_original_payment(): void
    {
        $user = User::factory()->create();
        $package = SubscriptionPackage::factory()->create(['duration_days' => 30]);
        $subscription = UserSubscription::factory()->pendingPayment()->create([
            'user_id' => $user->id,
            'subscription_package_id' => $package->id,
        ]);

        $attributes = [
            'user_subscription_id' => $subscription->id,
            'amount' => 9.99,
            'status' => 'approved',
        ];

        $first = $this->recorder()->record($user->id, 'stripe', 'txn_abc', $attributes);
        $second = $this->recorder()->record($user->id, 'stripe', 'txn_abc', $attributes);

        $this->assertSame($first->id, $second->id);
        $this->assertSame(1, Payment::count());
    }

    public function test_an_approved_payment_activates_the_subscription_once(): void
    {
        $user = User::factory()->create();
        $package = SubscriptionPackage::factory()->create(['duration_days' => 30]);
        $subscription = UserSubscription::factory()->pendingPayment()->create([
            'user_id' => $user->id,
            'subscription_package_id' => $package->id,
        ]);

        $this->recorder()->record($user->id, 'stripe', 'txn_abc', [
            'user_subscription_id' => $subscription->id,
            'amount' => 9.99,
            'status' => 'approved',
        ]);

        $subscription->refresh();
        $this->assertSame('active', $subscription->status);
        $firstEndsAt = $subscription->ends_at;

        // The retry must not extend the period a second time.
        $this->recorder()->record($user->id, 'stripe', 'txn_abc', [
            'user_subscription_id' => $subscription->id,
            'amount' => 9.99,
            'status' => 'approved',
        ]);

        $this->assertTrue($firstEndsAt->equalTo($subscription->fresh()->ends_at));
    }

    public function test_a_pending_payment_leaves_the_subscription_alone(): void
    {
        $user = User::factory()->create();
        $subscription = UserSubscription::factory()->pendingPayment()->create(['user_id' => $user->id]);

        $this->recorder()->record($user->id, 'stripe', 'txn_pending', [
            'user_subscription_id' => $subscription->id,
            'amount' => 9.99,
            'status' => 'pending',
        ]);

        $this->assertSame('pending_payment', $subscription->fresh()->status);
    }

    public function test_approving_a_pending_payment_activates_the_subscription(): void
    {
        $user = User::factory()->create();
        $package = SubscriptionPackage::factory()->create(['duration_days' => 7]);
        $subscription = UserSubscription::factory()->pendingPayment()->create([
            'user_id' => $user->id,
            'subscription_package_id' => $package->id,
        ]);

        $payment = $this->recorder()->record($user->id, 'manual', null, [
            'user_subscription_id' => $subscription->id,
            'amount' => 9.99,
            'status' => 'pending',
        ]);

        $this->recorder()->approve($payment);

        $subscription->refresh();
        $this->assertSame('active', $subscription->status);
        $this->assertSame(7, (int) $subscription->starts_at->diffInDays($subscription->ends_at));
        $this->assertNotNull($payment->fresh()->verified_at);
    }

    public function test_approving_twice_is_harmless(): void
    {
        $user = User::factory()->create();
        $subscription = UserSubscription::factory()->pendingPayment()->create(['user_id' => $user->id]);

        $payment = $this->recorder()->record($user->id, 'manual', null, [
            'user_subscription_id' => $subscription->id,
            'amount' => 9.99,
            'status' => 'pending',
        ]);

        $this->recorder()->approve($payment);
        $endsAt = $subscription->fresh()->ends_at;

        $this->recorder()->approve($payment->fresh());

        $this->assertTrue($endsAt->equalTo($subscription->fresh()->ends_at));
    }
}
