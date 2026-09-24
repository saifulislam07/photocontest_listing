<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\PublicContestSubmissionRequest;
use App\Http\Resources\ContestResource;
use App\Models\Category;
use App\Models\Contest;
use App\Models\Country;
use App\Services\ContestSubmissionService;
use App\Services\SubscriptionAccessService;
use App\Support\ApiResponse;
use App\Support\ContestSearch;
use App\Support\ContestViews;
use App\Support\ErrorCode;
use Illuminate\Http\Request;

class ContestController extends Controller
{
    use ApiResponse;

    /** Hard cap so `?per_page=100000` cannot be used to dump the table. */
    private const MAX_PER_PAGE = 50;

    /** Deep offset pages force MySQL to skip millions of rows; cap them (§8.3). */
    private const MAX_PAGE = 1000;

    public function index(Request $request)
    {
        $perPage = min(max($request->integer('per_page', 15), 1), self::MAX_PER_PAGE);

        $query = Contest::with(['category', 'country'])->where('status', 'published');
        $this->applyFilters($query, $request);

        $this->applySort($query, $request);

        // Backward compatible by design (§8.3): existing clients keep sending
        // ?page= and get the old offset envelope, new clients send ?cursor=.
        if ($request->filled('cursor') || $request->boolean('use_cursor')) {
            return $this->paginated($query->cursorPaginate($perPage), ContestResource::class);
        }

        abort_if($request->integer('page', 1) > self::MAX_PAGE, 400, 'Page limit exceeded, use cursor pagination.');

        return $this->paginated($query->paginate($perPage), ContestResource::class);
    }

    public function show(Contest $contest, Request $request)
    {
        abort_unless($contest->status === 'published', 404);

        ContestViews::record($contest, $request);

        return $this->success(new ContestResource($contest->load(['category', 'country', 'tags'])));
    }

    public function unlockLink(Contest $contest, Request $request, SubscriptionAccessService $access)
    {
        abort_unless($contest->status === 'published', 404);

        if (! $access->canViewSubmissionLink($request->user(), $contest, $request)) {
            return $this->error(
                'Daily free view limit reached. Please subscribe to continue.',
                ErrorCode::SubscriptionRequired,
                data: $access->linkViewStatus($request->user(), $request),
            );
        }

        $access->recordView($request->user(), $contest, $request);

        return $this->success([
            'contest_id' => $contest->id,
            'submission_url' => $contest->submission_url,
            'official_url' => $contest->official_url,
            'access' => $access->linkViewStatus($request->user(), $request),
        ], 'Submission link unlocked');
    }

    public function free(Request $request)
    {
        $request->merge(['free' => true]);

        return $this->index($request);
    }

    public function paid(Request $request)
    {
        $request->merge(['paid' => true]);

        return $this->index($request);
    }

    public function deadlineSoon(Request $request)
    {
        $request->merge(['deadline_soon' => true]);

        return $this->index($request);
    }

    public function category(Category $category, Request $request)
    {
        $request->merge(['category_id' => $category->id]);

        return $this->index($request);
    }

    public function country(Country $country, Request $request)
    {
        $request->merge(['country_id' => $country->id]);

        return $this->index($request);
    }

    public function accessStatus(Request $request, SubscriptionAccessService $access)
    {
        return $this->success($access->linkViewStatus($request->user(), $request));
    }

    /**
     * Dedicated search endpoint (plan 3.2).
     *
     * Same pipeline as index() with `q`, but it is its own route so the switch
     * to Meilisearch in Phase 3 can change this one handler without touching
     * the listing, and so search traffic can be rate limited separately.
     */
    public function search(Request $request)
    {
        $request->validate(['q' => ['required', 'string', 'min:2', 'max:120']]);

        return $this->index($request);
    }

    /**
     * Public contest submission (plan 3.2) — the API twin of the Blade form.
     * Both go through ContestSubmissionService, so they cannot drift.
     */
    public function submit(PublicContestSubmissionRequest $request, ContestSubmissionService $submissions)
    {
        $data = $request->validated();

        if ($submissions->isDuplicate($data['website'])) {
            return $this->error(
                'This contest has already been submitted.',
                ErrorCode::DuplicateSubmission,
            );
        }

        $contest = $submissions->submit($data, $request->file('logo'));

        return $this->success(
            ['id' => $contest->id, 'slug' => $contest->slug, 'status' => $contest->status],
            'Thanks. Your contest has been submitted for editorial review.',
            status: 201,
        );
    }

    /**
     * Deadline-soon listings are ordered by how close the deadline is;
     * everything else by recency.
     *
     * The trailing id is not decoration: published_at and deadline are not
     * unique, and cursor pagination needs a total order or rows repeat and
     * vanish between pages (§8.3).
     */
    private function applySort($query, Request $request): void
    {
        // A search should return the best match first, not the newest row.
        // Relevance is not unique either, hence the id tie-breaker.
        if ($request->filled('q')) {
            ContestSearch::orderByRelevance($query, (string) $request->q);
            $query->orderByDesc('id');

            return;
        }

        if ($request->boolean('deadline_soon')) {
            $query->orderBy('deadline')->orderBy('id');

            return;
        }

        $query->orderByDesc('published_at')->orderByDesc('id');
    }

    private function applyFilters($query, Request $request): void
    {
        $query
            ->when($request->filled('q'), fn ($q) => ContestSearch::apply($q, (string) $request->q))
            ->when($request->boolean('free'), fn ($q) => $q->where('entry_fee', 0))
            ->when($request->boolean('paid'), fn ($q) => $q->where('entry_fee', '>', 0))
            ->when($request->boolean('deadline_soon'), fn ($q) => $q->whereBetween('deadline', [today(), today()->addDays(14)]))
            ->when($request->filled('category_id'), fn ($q) => $q->where('category_id', $request->category_id))
            ->when($request->filled('country_id'), fn ($q) => $q->where('country_id', $request->country_id));
    }
}
