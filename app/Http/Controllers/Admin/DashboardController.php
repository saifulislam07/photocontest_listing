<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Contest;
use App\Models\ContestSite;
use App\Models\Payment;
use App\Models\SubscriptionPackage;
use App\Models\User;
use App\Models\UserSubscription;

class DashboardController extends Controller
{
    public function __invoke()
    {
        $totalContests = Contest::count();
        $publishedContests = Contest::where('status', 'published')->count();
        $pendingContests = Contest::where('status', 'pending')->count();
        $expiredContests = Contest::whereDate('deadline', '<', today())->count();
        $activeSubscribers = UserSubscription::where('status', 'active')->where('ends_at', '>=', now())->count();
        $approvedPayments = Payment::where('status', 'approved');

        return view('admin.dashboard', [
            'totalContests' => $totalContests,
            'publishedContests' => $publishedContests,
            'pendingContests' => $pendingContests,
            'expiredContests' => $expiredContests,
            'totalUsers' => User::count(),
            'activeSubscribers' => $activeSubscribers,
            'revenue' => (clone $approvedPayments)->sum('amount'),
            'monthlyRevenue' => (clone $approvedPayments)->where('created_at', '>=', now()->startOfMonth())->sum('amount'),
            'pendingPayments' => Payment::where('status', 'pending')->count(),
            'activePackages' => SubscriptionPackage::where('is_active', true)->count(),
            'contestSites' => ContestSite::count(),
            'activeContestSites' => ContestSite::where('is_active', true)->count(),
            'publishRate' => $totalContests > 0 ? round(($publishedContests / $totalContests) * 100) : 0,
            'reviewQueueRate' => $totalContests > 0 ? round(($pendingContests / $totalContests) * 100) : 0,
            'recentContests' => Contest::with(['category', 'country'])->latest()->take(6)->get(),
            'recentPayments' => Payment::latest()->take(5)->get(),
            'packages' => SubscriptionPackage::latest()->take(5)->get(),
            'recentSites' => ContestSite::latest()->take(5)->get(),
        ]);
    }
}
