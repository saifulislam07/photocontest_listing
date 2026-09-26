<?php

namespace Tests\Feature\Admin;

use App\Models\Payment;
use App\Models\SubscriptionPackage;
use App\Models\UserSubscription;

class PaymentReviewTest extends AdminTestCase
{
    private function pendingPayment(): Payment
    {
        $package = SubscriptionPackage::factory()->create(['duration_days' => 30]);
        $subscription = UserSubscription::factory()->pendingPayment()->create(['subscription_package_id' => $package->id]);

        return Payment::create([
            'user_id' => $subscription->user_id,
            'user_subscription_id' => $subscription->id,
            'gateway' => 'bkash',
            'transaction_id' => 'TXN-1',
            'amount' => 10,
            'status' => 'pending',
        ]);
    }

    public function test_pending_payments_are_listed(): void
    {
        $this->actingAsAdmin();
        $this->pendingPayment();

        $this->get(route('admin.payments.index'))
            ->assertOk()
            ->assertSee('TXN-1');
    }

    public function test_approving_activates_the_plan(): void
    {
        $this->actingAsAdmin();
        $payment = $this->pendingPayment();

        $this->post(route('admin.payments.approve', $payment))->assertRedirect();

        $this->assertSame('approved', $payment->fresh()->status);
        $subscription = $payment->subscription->fresh();
        $this->assertSame('active', $subscription->status);
        $this->assertTrue($subscription->ends_at->isAfter(now()->addDays(29)));
    }

    public function test_rejecting_keeps_the_plan_waiting_for_payment(): void
    {
        $this->actingAsAdmin();
        $payment = $this->pendingPayment();

        $this->post(route('admin.payments.reject', $payment))->assertRedirect();

        $this->assertSame('rejected', $payment->fresh()->status);
        $this->assertSame('pending_payment', $payment->subscription->fresh()->status);
    }

    public function test_an_editor_cannot_approve_payments(): void
    {
        $this->actingAsAdmin('Editor');
        $payment = $this->pendingPayment();

        $this->post(route('admin.payments.approve', $payment))->assertForbidden();
        $this->assertSame('pending', $payment->fresh()->status);
    }
}
