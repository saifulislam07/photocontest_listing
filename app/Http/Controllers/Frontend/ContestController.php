<?php

namespace App\Http\Controllers\Frontend;

use App\Http\Controllers\Controller;
use App\Http\Requests\PublicContestSubmissionRequest;
use App\Models\Advertisement;
use App\Models\Category;
use App\Models\Contest;
use App\Models\ContestViewLog;
use App\Models\Country;
use App\Services\SubscriptionAccessService;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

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

        return view('frontend.contests.index', [
            'contests' => $contests,
            'sponsors' => $this->sponsors(),
        ]);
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

    public function createSubmission()
    {
        return view('frontend.contests.submit', [
            'categories' => Category::where('is_active', true)->orderBy('name')->get(),
            'countries' => Country::where('is_active', true)->orderBy('name')->get(),
        ]);
    }

    public function storeSubmission(PublicContestSubmissionRequest $request)
    {
        $data = $request->validated();

        if (Contest::where('submission_url', $data['website'])->orWhere('official_url', $data['website'])->exists()) {
            return back()
                ->withInput()
                ->with('status', 'This contest appears to have already been submitted. Our editors will review it if it is pending.');
        }

        $rules = trim("Copyrights & Usage Rights:\n{$data['copyrights']}\n\nBacklink:\n".($data['backlink_url'] ?? 'Not provided'));
        $description = trim($data['description']."\n\nOrganizer contact: {$data['email']}");

        $contest = new Contest([
            'category_id' => $data['category_id'] ?? null,
            'country_id' => $data['country_id'] ?? null,
            'title' => $data['title'],
            'slug' => $this->uniqueSlug($data['title']),
            'organizer' => $data['organizer'],
            'entry_fee' => $data['fee_type'] === 'paid' ? ($data['entry_fee'] ?? 0) : 0,
            'currency' => $data['currency'] ?: 'USD',
            'prize' => $data['prize'],
            'deadline' => $data['deadline'],
            'submission_url' => $data['website'],
            'official_url' => $data['website'],
            'description' => $description,
            'rules' => $rules,
            'eligibility' => $data['eligibility'],
            'seo_title' => $data['teaser'] ?: $data['title'],
            'seo_description' => $data['short_description'],
            'seo_keywords' => $data['teaser'],
            'source_url' => $data['backlink_url'] ?? $data['website'],
            'status' => 'pending',
        ]);

        if ($request->hasFile('logo')) {
            $contest->banner_path = $request->file('logo')->store('contests', 'public');
        }

        $contest->save();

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

    private function uniqueSlug(string $title): string
    {
        $base = Str::slug($title);
        $slug = $base;
        $counter = 2;

        while (Contest::where('slug', $slug)->exists()) {
            $slug = "{$base}-{$counter}";
            $counter++;
        }

        return $slug;
    }
}
