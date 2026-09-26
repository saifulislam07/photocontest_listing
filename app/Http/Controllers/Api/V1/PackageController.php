<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\SubscriptionPackageResource;
use App\Http\Resources\UserSubscriptionResource;
use App\Models\Payment;
use App\Models\SubscriptionPackage;
use App\Models\UserSubscription;
use App\Services\PaymentRecorder;
use App\Support\ApiResponse;
use App\Support\ErrorCode;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class PackageController extends Controller
{
    use ApiResponse;

    public function index()
    {
        return $this->success(SubscriptionPackageResource::collection(
            SubscriptionPackage::where('is_active', true)->orderByDesc('is_featured')->get()
        ));
    }

    public function show(SubscriptionPackage $package)
    {
        abort_unless($package->is_active, 404);

        return $this->success(new SubscriptionPackageResource($package));
    }

    public function subscribe(SubscriptionPackage $package, Request $request)
    {
        abort_unless($package->is_active, 404);

        $user = $request->user();

        // Choosing the same plan again (a double click, or coming back from
        // the pricing page) returns the order already waiting for payment
        // instead of stacking up another one.
        $existing = $user->subscriptions()
            ->where('subscription_package_id', $package->id)
            ->where('status', 'pending_payment')
            ->latest()
            ->first();

        if ($existing) {
            return $this->success(
                new UserSubscriptionResource($existing->load(['package', 'latestPayment'])),
                'This plan is already waiting for payment.',
            );
        }

        // Switching to another plan drops earlier picks nobody has paid for
        // yet. One with a payment under review is kept: money may have moved.
        $user->subscriptions()
            ->where('status', 'pending_payment')
            ->whereDoesntHave('payments', fn ($query) => $query->where('status', 'pending'))
            ->update(['status' => 'cancelled']);

        $subscription = UserSubscription::create([
            'user_id' => $user->id,
            'subscription_package_id' => $package->id,
            'status' => 'pending_payment',
        ]);

        return $this->success(new UserSubscriptionResource($subscription->load(['package', 'latestPayment'])), 'Subscription created. Payment approval is required.', status: 201);
    }

    /**
     * The plan the member has chosen but not yet had activated.
     */
    public function pending(Request $request)
    {
        $subscription = $request->user()->subscriptions()
            ->with(['package', 'latestPayment'])
            ->where('status', 'pending_payment')
            ->latest()
            ->first();

        return $this->success($subscription ? new UserSubscriptionResource($subscription) : null);
    }

    /**
     * The member reports an offline payment; an admin verifies and approves it.
     */
    public function submitPayment(UserSubscription $subscription, Request $request, PaymentRecorder $recorder)
    {
        // Someone else's order is reported as missing, not forbidden, so ids
        // cannot be probed.
        abort_unless($subscription->user_id === $request->user()->id, 404);

        $data = $request->validate([
            'method' => ['required', Rule::in(array_keys(Payment::MANUAL_METHODS))],
            'transaction_id' => ['required', 'string', 'max:100'],
        ]);

        $transactionId = trim($data['transaction_id']);

        if ($subscription->status !== 'pending_payment') {
            return $this->error('This plan is not waiting for payment.', ErrorCode::AlreadyExists);
        }

        if ($subscription->payments()->where('status', 'pending')->exists()) {
            return $this->error('A payment for this plan is already being reviewed.', ErrorCode::AlreadyExists);
        }

        if (Payment::where('gateway', $data['method'])->where('transaction_id', $transactionId)->exists()) {
            return $this->error(
                'This transaction ID has already been submitted.',
                ErrorCode::DuplicateTransaction,
                ['transaction_id' => ['This transaction ID has already been submitted.']],
            );
        }

        $package = $subscription->package;

        $recorder->record($subscription->user_id, $data['method'], $transactionId, [
            'user_subscription_id' => $subscription->id,
            'amount' => $package?->price ?? 0,
            'currency' => $package?->currency ?? 'USD',
            'status' => 'pending',
        ]);

        return $this->success(
            new UserSubscriptionResource($subscription->load(['package', 'latestPayment'])),
            'Payment submitted. Your plan starts once an admin verifies it.',
            status: 201,
        );
    }

    public function active(Request $request)
    {
        $subscription = $request->user()->subscriptions()
            ->with('package')
            ->where('status', 'active')
            ->where('starts_at', '<=', now())
            ->where('ends_at', '>=', now())
            ->latest()
            ->first();

        return $this->success($subscription ? new UserSubscriptionResource($subscription) : null);
    }

    public function history(Request $request)
    {
        return $this->success(UserSubscriptionResource::collection(
            $request->user()->subscriptions()->with(['package', 'latestPayment'])->latest()->paginate(15)
        )->resolve());
    }
}
