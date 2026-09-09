<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\BlogPost;
use App\Models\Category;
use App\Models\Contest;
use App\Models\Country;
use App\Models\Page;
use App\Support\ApiResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;

/**
 * Paged feed for Next.js sitemap generation (plan 3.2).
 *
 * A sitemap over 500k contests cannot be a single response, and it must not
 * pay for a COUNT — hence cursor paging and a lean projection: slug and
 * updated_at are all a sitemap entry needs.
 */
class SitemapController extends Controller
{
    use ApiResponse;

    private const MAX_PER_PAGE = 1000;

    public function __invoke(Request $request)
    {
        $request->validate([
            'type' => ['nullable', 'in:contests,categories,countries,blog,pages'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:'.self::MAX_PER_PAGE],
        ]);

        $type = $request->string('type', 'contests')->toString();
        $perPage = min($request->integer('per_page', 500), self::MAX_PER_PAGE);

        $paginator = $this->queryFor($type)->cursorPaginate($perPage);

        return $this->paginated($paginator, message: "Sitemap feed: {$type}");
    }

    /**
     * Total URL counts, so the generator knows how many sitemap index files to
     * emit without walking every page first. Cached: it only informs chunking.
     */
    public function counts()
    {
        $counts = Cache::remember('api:v1:sitemap-counts', now()->addHour(), fn () => [
            'contests' => Contest::where('status', 'published')->count(),
            'categories' => Category::where('is_active', true)->count(),
            'countries' => Country::where('is_active', true)->count(),
            'blog' => BlogPost::where('is_published', true)->count(),
            'pages' => Page::where('is_published', true)->count(),
        ]);

        return $this->success($counts);
    }

    private function queryFor(string $type)
    {
        return match ($type) {
            'categories' => Category::query()
                ->where('is_active', true)
                ->select(['id', 'slug', 'updated_at'])
                ->orderBy('id'),

            'countries' => Country::query()
                ->where('is_active', true)
                ->select(['id', 'slug', 'updated_at'])
                ->orderBy('id'),

            'blog' => BlogPost::query()
                ->where('is_published', true)
                ->select(['id', 'slug', 'updated_at'])
                ->orderBy('id'),

            'pages' => Page::query()
                ->where('is_published', true)
                ->select(['id', 'slug', 'updated_at'])
                ->orderBy('id'),

            default => Contest::query()
                ->where('status', 'published')
                ->select(['id', 'slug', 'updated_at'])
                ->orderBy('id'),
        };
    }
}
