<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\ContestResource;
use App\Models\Category;
use App\Models\Contest;
use App\Models\ContestViewLog;
use App\Models\Country;
use App\Services\SubscriptionAccessService;
use App\Support\ApiResponse;
use Illuminate\Http\Request;

class ContestController extends Controller
{
    use ApiResponse;

    public function index(Request $request)
    {
        $query = Contest::with(['category', 'country'])->where('status', 'published');
        $this->applyFilters($query, $request);

        $contests = $query->latest('published_at')->paginate($request->integer('per_page', 15));

        return $this->success(ContestResource::collection($contests)->resolve(), meta: [
            'current_page' => $contests->currentPage(),
            'last_page' => $contests->lastPage(),
            'per_page' => $contests->perPage(),
            'total' => $contests->total(),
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

        return $this->success(new ContestResource($contest->load(['category', 'country'])));
    }

    public function unlockLink(Contest $contest, Request $request, SubscriptionAccessService $access)
    {
        abort_unless($contest->status === 'published', 404);

        if (! $access->canViewSubmissionLink($request->user(), $contest, $request)) {
            return $this->error(
                'Daily free view limit reached. Please subscribe to continue.',
                'SUBSCRIPTION_REQUIRED',
                status: 402,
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

    private function applyFilters($query, Request $request): void
    {
        $query
            ->when($request->filled('q'), fn ($q) => $q->where('title', 'like', '%'.$request->q.'%'))
            ->when($request->boolean('free'), fn ($q) => $q->where('entry_fee', 0))
            ->when($request->boolean('paid'), fn ($q) => $q->where('entry_fee', '>', 0))
            ->when($request->boolean('deadline_soon'), fn ($q) => $q->whereBetween('deadline', [today(), today()->addDays(14)])->orderBy('deadline'))
            ->when($request->filled('category_id'), fn ($q) => $q->where('category_id', $request->category_id))
            ->when($request->filled('country_id'), fn ($q) => $q->where('country_id', $request->country_id));
    }
}
