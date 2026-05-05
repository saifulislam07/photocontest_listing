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

class HomeController extends Controller
{
    use ApiResponse;

    public function __invoke()
    {
        return $this->success([
            'featured_contests' => ContestResource::collection(Contest::with(['category', 'country'])->where('status', 'published')->latest('published_at')->take(8)->get()),
            'deadline_soon' => ContestResource::collection(Contest::with(['category', 'country'])->where('status', 'published')->whereDate('deadline', '>=', today())->orderBy('deadline')->take(8)->get()),
            'categories' => CategoryResource::collection(Category::where('is_active', true)->withCount('contests')->take(12)->get()),
            'latest_posts' => BlogPostResource::collection(BlogPost::where('is_published', true)->latest('published_at')->take(4)->get()),
        ]);
    }
}
