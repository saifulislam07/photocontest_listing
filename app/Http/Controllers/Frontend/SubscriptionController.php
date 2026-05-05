<?php

namespace App\Http\Controllers\Frontend;

use App\Http\Controllers\Controller;
use App\Models\SubscriptionPackage;
use App\Models\UserSubscription;
use Illuminate\Http\Request;

class SubscriptionController extends Controller
{
    public function pricing()
    {
        return view('frontend.pricing', [
            'packages' => SubscriptionPackage::where('is_active', true)->orderByDesc('is_featured')->get(),
        ]);
    }

    public function subscribe(SubscriptionPackage $package, Request $request)
    {
        UserSubscription::create([
            'user_id' => $request->user()->id,
            'subscription_package_id' => $package->id,
            'status' => 'pending_payment',
        ]);

        return back()->with('status', 'Subscription created. Submit payment details for admin approval.');
    }
}
