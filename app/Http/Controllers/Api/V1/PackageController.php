<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\SubscriptionPackageResource;
use App\Http\Resources\UserSubscriptionResource;
use App\Models\SubscriptionPackage;
use App\Models\UserSubscription;
use App\Support\ApiResponse;
use Illuminate\Http\Request;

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

        $subscription = UserSubscription::create([
            'user_id' => $request->user()->id,
            'subscription_package_id' => $package->id,
            'status' => 'pending_payment',
        ]);

        return $this->success(new UserSubscriptionResource($subscription->load('package')), 'Subscription created. Payment approval is required.', status: 201);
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
            $request->user()->subscriptions()->with('package')->latest()->paginate(15)
        )->resolve());
    }
}
