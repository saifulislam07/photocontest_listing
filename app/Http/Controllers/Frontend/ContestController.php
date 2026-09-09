<?php

namespace App\Http\Controllers\Frontend;

use App\Http\Controllers\Controller;
use App\Http\Requests\PublicContestSubmissionRequest;
use App\Models\Category;
use App\Models\Contest;
use App\Models\Country;
use App\Services\ContestSubmissionService;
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

        return view('frontend.contests.show', compact('contest'));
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
}
