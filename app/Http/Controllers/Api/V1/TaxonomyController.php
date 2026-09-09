<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\CategoryResource;
use App\Http\Resources\CountryResource;
use App\Http\Resources\TagResource;
use App\Models\Category;
use App\Models\Contest;
use App\Models\Country;
use App\Models\Tag;
use App\Support\ApiResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;

/**
 * Flat taxonomy lists for the React filter UI (plan 3.2).
 *
 * These were only reachable nested inside other payloads before, so a filter
 * dropdown had no way to load its options. All three are small, identical for
 * every visitor and change rarely, so they are cached (7.2) rather than
 * queried per request.
 */
class TaxonomyController extends Controller
{
    use ApiResponse;

    private const TTL_MINUTES = 30;

    public function categories(Request $request)
    {
        return $this->success($this->remember('categories', $request, fn () => CategoryResource::collection(
            Category::query()
                ->where('is_active', true)
                ->when($request->boolean('with_counts'), fn ($query) => $query->withCount([
                    'contests' => fn ($q) => $q->where('status', 'published'),
                ]))
                ->orderBy('name')
                ->get()
        )->resolve()));
    }

    public function countries(Request $request)
    {
        return $this->success($this->remember('countries', $request, fn () => CountryResource::collection(
            Country::query()
                ->where('is_active', true)
                ->when($request->boolean('with_counts'), fn ($query) => $query->withCount([
                    'contests' => fn ($q) => $q->where('status', 'published'),
                ]))
                ->orderBy('name')
                ->get()
        )->resolve()));
    }

    public function tags(Request $request)
    {
        return $this->success($this->remember('tags', $request, fn () => TagResource::collection(
            Tag::query()
                ->when($request->boolean('with_counts'), fn ($query) => $query->withCount('contests'))
                ->orderBy('name')
                ->get()
        )->resolve()));
    }

    /**
     * Facet counts for the listing sidebar (plan 3.2).
     *
     * One grouped query per facet rather than one COUNT per option: with a few
     * hundred categories the naive version is a few hundred queries.
     */
    public function filters(Request $request)
    {
        $payload = Cache::remember('api:v1:contest-filters', now()->addMinutes(self::TTL_MINUTES), function () {
            $published = fn () => Contest::query()->where('status', 'published');

            $byCategory = $published()->selectRaw('category_id, COUNT(*) as total')
                ->whereNotNull('category_id')->groupBy('category_id')->pluck('total', 'category_id');

            $byCountry = $published()->selectRaw('country_id, COUNT(*) as total')
                ->whereNotNull('country_id')->groupBy('country_id')->pluck('total', 'country_id');

            $categories = Category::where('is_active', true)->orderBy('name')->get(['id', 'name', 'slug']);
            $countries = Country::where('is_active', true)->orderBy('name')->get(['id', 'name', 'slug']);

            return [
                'categories' => $categories->map(fn ($category) => [
                    'id' => $category->id,
                    'name' => $category->name,
                    'slug' => $category->slug,
                    'count' => (int) ($byCategory[$category->id] ?? 0),
                ])->values(),

                'countries' => $countries->map(fn ($country) => [
                    'id' => $country->id,
                    'name' => $country->name,
                    'slug' => $country->slug,
                    'count' => (int) ($byCountry[$country->id] ?? 0),
                ])->values(),

                'fee' => [
                    'free' => $published()->where('entry_fee', 0)->count(),
                    'paid' => $published()->where('entry_fee', '>', 0)->count(),
                    'max' => (float) ($published()->max('entry_fee') ?? 0),
                ],

                'deadline' => [
                    'within_7_days' => $published()
                        ->whereBetween('deadline', [today()->toDateString(), today()->addDays(7)->toDateString()])
                        ->count(),
                    'within_30_days' => $published()
                        ->whereBetween('deadline', [today()->toDateString(), today()->addDays(30)->toDateString()])
                        ->count(),
                ],
            ];
        });

        return $this->success($payload);
    }

    /**
     * @param  \Closure(): array<int, mixed>  $callback
     * @return array<int, mixed>
     */
    private function remember(string $key, Request $request, \Closure $callback): array
    {
        $suffix = $request->boolean('with_counts') ? ':counted' : '';

        return Cache::remember("api:v1:{$key}{$suffix}", now()->addMinutes(self::TTL_MINUTES), $callback);
    }
}
