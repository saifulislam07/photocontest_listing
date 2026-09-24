<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\BlogPostResource;
use App\Http\Resources\CategoryResource;
use App\Http\Resources\ContestResource;
use App\Models\BlogPost;
use App\Models\Category;
use App\Models\Contest;
use App\Support\ApiResponse;
use Illuminate\Support\Facades\Cache;

class HomeController extends Controller
{
    use ApiResponse;

    /**
     * The home payload is identical for every visitor, so it is computed once
     * and served from cache (plan §7.2) instead of running four queries per
     * request. Five minutes is short enough that a newly published contest
     * shows up quickly.
     */
    public function __invoke()
    {
        $payload = Cache::remember('api:v1:home', now()->addMinutes(5), fn () => [
            // Editor-picked contests lead; the newest fill the remaining slots.
            // Twelve: the featured row on the homepage is two rows of six.
            'featured_contests' => ContestResource::collection(
                Contest::with(['category', 'country'])
                    ->where('status', 'published')
                    ->orderByDesc('is_featured')
                    ->orderByDesc('published_at')
                    ->orderByDesc('id')
                    ->take(12)
                    ->get()
            )->resolve(),

            // The hero slider, in the order the editor published them. A closed
            // contest makes a poor slide, so those drop out on their own.
            'slider_contests' => ContestResource::collection(
                Contest::with(['category', 'country'])
                    ->where('status', 'published')
                    ->where('is_slider', true)
                    ->where(fn ($query) => $query
                        ->whereNull('deadline')
                        ->orWhere('deadline', '>=', today()->toDateString()))
                    ->orderByDesc('published_at')
                    ->orderByDesc('id')
                    ->take(8)
                    ->get()
            )->resolve(),

            // whereDate() would wrap the column in DATE() and defeat the
            // (status, deadline) index; deadline is already a date column.
            'deadline_soon' => ContestResource::collection(
                Contest::with(['category', 'country'])
                    ->where('status', 'published')
                    ->where('deadline', '>=', today()->toDateString())
                    ->orderBy('deadline')
                    ->orderBy('id')
                    ->take(8)
                    ->get()
            )->resolve(),

            'categories' => CategoryResource::collection(
                Category::where('is_active', true)->withCount('contests')->take(12)->get()
            )->resolve(),

            'latest_posts' => BlogPostResource::collection(
                BlogPost::where('is_published', true)->latest('published_at')->take(4)->get()
            )->resolve(),
        ]);

        return $this->success($payload);
    }
}
