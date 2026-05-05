<?php

namespace App\Http\Controllers\Frontend;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Contest;
use App\Models\ContestViewLog;
use App\Models\Country;
use App\Services\SubscriptionAccessService;
use Illuminate\Http\Request;

class ContestController extends Controller
{
    public function index(Request $request)
    {
        $contests = Contest::with(['category', 'country'])
            ->where('status', 'published')
            ->when($request->filled('q'), fn ($query) => $query->where('title', 'like', '%'.$request->q.'%'))
            ->latest('published_at')
            ->paginate(12)
            ->withQueryString();

        return view('frontend.contests.index', compact('contests'));
    }

    public function show(Contest $contest, Request $request)
    {
        abort_unless($contest->status === 'published', 404);

        ContestViewLog::create([
            'user_id' => $request->user()?->id,
            'contest_id' => $contest->id,
            'ip_address' => $request->ip(),
            'user_agent' => $request->userAgent(),
        ]);

        return view('frontend.contests.show', compact('contest'));
    }

    public function submissionLink(Contest $contest, Request $request, SubscriptionAccessService $access)
    {
        $access->recordView($request->user(), $contest, $request);

        return redirect()->away($contest->submission_url ?: $contest->official_url);
    }

    public function free()
    {
        return $this->filtered(fn ($query) => $query->where('entry_fee', 0), 'Free contests');
    }

    public function paid()
    {
        return $this->filtered(fn ($query) => $query->where('entry_fee', '>', 0), 'Paid contests');
    }

    public function deadlineSoon()
    {
        return $this->filtered(fn ($query) => $query->whereBetween('deadline', [today(), today()->addDays(14)])->orderBy('deadline'), 'Deadline soon');
    }

    public function category(Category $category)
    {
        return $this->filtered(fn ($query) => $query->whereBelongsTo($category), $category->name);
    }

    public function country(Country $country)
    {
        return $this->filtered(fn ($query) => $query->whereBelongsTo($country), $country->name);
    }

    private function filtered(callable $filter, string $heading)
    {
        $query = Contest::with(['category', 'country'])->where('status', 'published');
        $filter($query);

        return view('frontend.contests.index', [
            'heading' => $heading,
            'contests' => $query->paginate(12),
        ]);
    }
}
