<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Contest;
use App\Models\Payment;
use App\Models\UserSubscription;
use App\Models\ScrapedLog;
use App\Models\User;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function __invoke()
    {
        return view('admin.dashboard', [
            'totalContests' => Contest::count(),
            'publishedContests' => Contest::where('status', 'published')->count(),
            'pendingContests' => Contest::where('status', 'pending')->count(),
            'expiredContests' => Contest::whereDate('deadline', '<', today())->count(),
            'totalUsers' => User::count(),
            'activeSubscribers' => UserSubscription::where('status', 'active')->where('ends_at', '>=', now())->count(),
            'revenue' => Payment::where('status', 'approved')->sum('amount'),
            'todayScraped' => ScrapedLog::whereDate('created_at', today())->count(),
        ]);
    }
}
