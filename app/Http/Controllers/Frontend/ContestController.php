<?php

namespace App\Http\Controllers\Frontend;

use App\Http\Controllers\Controller;
use App\Http\Requests\PublicContestSubmissionRequest;
use App\Models\Advertisement;
use App\Models\Category;
use App\Models\Contest;
use App\Models\Country;
use App\Services\ContestSubmissionService;
use App\Services\SubscriptionAccessService;
use App\Support\ContestSearch;
use App\Support\ContestViews;
use Illuminate\Http\Request;

class ContestController extends Controller
{
    public function index(Request $request)
    {
        $contests = Contest::with(['category', 'country'])
            ->where('status', 'published')
            ->when($request->filled('q'), fn ($query) => ContestSearch::apply($query, (string) $request->q))
            ->latest('published_at')
            ->paginate(12)
            ->withQueryString();

        return view('frontend.contests.index', [
            'contests' => $contests,
            'sponsors' => $this->sponsors(),
        ]);
    }

    public function show(Contest $contest, Request $request)
    {
        abort_unless($contest->status === 'published', 404);

        ContestViews::record($contest, $request);
        $contest->load(['category', 'country', 'tags']);

        // Sidebar: the next deadlines, soonest first (same window as the
        // "Deadline soon" listing).
        $closingSoon = Contest::query()
            ->where('status', 'published')
            ->whereKeyNot($contest->getKey())
            ->whereBetween('deadline', [today(), today()->addDays(14)])
            ->orderBy('deadline')
            ->orderBy('id')
            ->limit(10)
            ->get(['id', 'title', 'slug', 'deadline']);

        return view('frontend.contests.show', compact('contest', 'closingSoon'));
    }

    public function createSubmission()
    {
        return view('frontend.contests.submit', [
            'categories' => Category::where('is_active', true)->orderBy('name')->get(),
            'countries' => Country::where('is_active', true)->orderBy('name')->get(),
        ]);
    }

    public function storeSubmission(PublicContestSubmissionRequest $request, ContestSubmissionService $submissions)
    {
        $data = $request->validated();

        if ($submissions->isDuplicate($data['website'])) {
            return back()
                ->withInput()
                ->with('status', 'This contest appears to have already been submitted. Our editors will review it if it is pending.');
        }

        $submissions->submit($data, $request->file('logo'));

        return redirect()
            ->route('contests.submit')
            ->with('status', 'Thanks. Your contest has been submitted for editorial review.');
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
            'sponsors' => $this->sponsors(),
        ]);
    }

    private function sponsors()
    {
        return Advertisement::live()
            ->whereIn('placement', ['contests_top', 'contests_sidebar'])
            ->get()
            ->groupBy('placement');
    }
}
