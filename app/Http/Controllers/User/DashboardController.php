<?php

namespace App\Http\Controllers\User;

use App\Http\Controllers\Controller;
use App\Models\Contest;
use App\Models\LinkViewLog;
use App\Models\Payment;
use App\Models\SubscriptionPackage;
use App\Services\SubscriptionAccessService;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function __invoke(Request $request, SubscriptionAccessService $access)
    {
        $user = $request->user();

        $activeSubscription = $user->subscriptions()
            ->with('package')
            ->where('status', 'active')
            ->where('starts_at', '<=', now())
            ->where('ends_at', '>=', now())
            ->latest('ends_at')
            ->first();

        $subscriptions = $user->subscriptions()
            ->with('package')
            ->latest()
            ->take(5)
            ->get();

        $favoriteContests = $user->favoriteContests()
            ->with(['category', 'country'])
            ->where('status', 'published')
            ->latest('user_favorite_contests.created_at')
            ->take(6)
            ->get();

        $viewedContests = $user->contestViewLogs()
            ->with(['contest.category', 'contest.country'])
            ->latest()
            ->take(6)
            ->get()
            ->pluck('contest')
            ->filter();

        $unlockedLinks = LinkViewLog::query()
            ->with(['contest.category', 'contest.country'])
            ->where('user_id', $user->id)
            ->latest()
            ->take(6)
            ->get();

        $deadlineSoon = Contest::query()
            ->with(['category', 'country'])
            ->where('status', 'published')
            ->whereNotNull('deadline')
            ->whereDate('deadline', '>=', today())
            ->orderBy('deadline')
            ->take(5)
            ->get();

        $recommendedContests = Contest::query()
            ->with(['category', 'country'])
            ->where('status', 'published')
            ->latest('published_at')
            ->take(4)
            ->get();

        $payments = Payment::query()
            ->where('user_id', $user->id)
            ->latest()
            ->take(5)
            ->get();

        return view('user.dashboard', [
            'user' => $user,
            'activeSubscription' => $activeSubscription,
            'subscriptions' => $subscriptions,
            'favoriteContests' => $favoriteContests,
            'viewedContests' => $viewedContests,
            'unlockedLinks' => $unlockedLinks,
            'deadlineSoon' => $deadlineSoon,
            'recommendedContests' => $recommendedContests,
            'payments' => $payments,
            'linkStatus' => $access->linkViewStatus($user, $request),
            'availablePackages' => SubscriptionPackage::where('is_active', true)->orderByDesc('is_featured')->take(3)->get(),
        ]);
    }
}
