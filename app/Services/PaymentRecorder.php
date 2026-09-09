<?php

namespace App\Services;

use App\Models\Payment;
use App\Models\UserSubscription;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;

/**
 * The single place a payment becomes real (plan §1.3 (9), §4.2).
 *
 * Gateways retry webhooks. Without protection the same transaction arrives
 * twice, two payment rows are written, and the subscription is extended twice.
 * Two things stop that here:
 *
 *   1. the payments_gateway_txn_unique constraint, which is the actual
 *      guarantee — application checks alone lose the race;
 *   2. this method, which turns the resulting constraint violation into
 *      "already processed" instead of a 500.
 */
class PaymentRecorder
{
    /**
     * @param  array<string, mixed>  $attributes  amount, currency, status, user_subscription_id
     */
    public function record(int $userId, string $gateway, ?string $transactionId, array $attributes): Payment
    {
        // A payment with no gateway reference (manual/offline) cannot be
        // deduplicated, so it is simply created.
        if ($transactionId === null || $transactionId === '') {
            return Payment::create($attributes + ['user_id' => $userId, 'gateway' => $gateway]);
        }

        $existing = Payment::where('gateway', $gateway)->where('transaction_id', $transactionId)->first();

        if ($existing) {
            return $existing;
        }

        try {
            return DB::transaction(function () use ($userId, $gateway, $transactionId, $attributes) {
                $payment = Payment::create($attributes + [
                    'user_id' => $userId,
                    'gateway' => $gateway,
                    'transaction_id' => $transactionId,
                ]);

                if (($attributes['status'] ?? null) === 'approved') {
                    $this->activateSubscription($payment);
                }

                return $payment;
            });
        } catch (QueryException $e) {
            // Lost the race against a concurrent delivery of the same webhook —
            // the other one won, so return its row.
            $winner = Payment::where('gateway', $gateway)->where('transaction_id', $transactionId)->first();

            if ($winner) {
                return $winner;
            }

            throw $e;
        }
    }

    /**
     * Marks a payment approved exactly once, even if called repeatedly.
     */
    public function approve(Payment $payment): Payment
    {
        if ($payment->status === 'approved') {
            return $payment;
        }

        return DB::transaction(function () use ($payment) {
            $payment->forceFill(['status' => 'approved', 'verified_at' => now()])->save();
            $this->activateSubscription($payment);

            return $payment;
        });
    }

    private function activateSubscription(Payment $payment): void
    {
        if (! $payment->user_subscription_id) {
            return;
        }

        // Row lock so two concurrent approvals cannot both extend the period.
        $subscription = UserSubscription::with('package')
            ->lockForUpdate()
            ->find($payment->user_subscription_id);

        if (! $subscription || $subscription->status === 'active') {
            return;
        }

        $startsAt = now();
        $days = (int) ($subscription->package?->duration_days ?? 30);

        $subscription->forceFill([
            'status' => 'active',
            'starts_at' => $startsAt,
            'ends_at' => $startsAt->copy()->addDays($days),
        ])->save();
    }
}
