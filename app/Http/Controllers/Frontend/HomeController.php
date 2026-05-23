<?php

namespace App\Http\Controllers\Frontend;

use App\Http\Controllers\Controller;
use App\Models\Advertisement;
use App\Models\BlogPost;
use App\Models\Category;
use App\Models\Contest;
use Illuminate\Http\Request;

class HomeController extends Controller
{
    public function __invoke(Request $request)
    {
        return view('frontend.home', [
            'featuredContests' => Contest::with(['category', 'country'])->where('status', 'published')->latest('published_at')->take(8)->get(),
            'deadlineSoon' => Contest::where('status', 'published')->whereDate('deadline', '>=', today())->orderBy('deadline')->take(6)->get(),
            'categories' => Category::where('is_active', true)->withCount('contests')->take(10)->get(),
            'posts' => BlogPost::where('is_published', true)->latest('published_at')->take(3)->get(),
            'sponsors' => Advertisement::live()
                ->whereIn('placement', ['home_hero', 'home_featured', 'home_sidebar'])
                ->get()
                ->groupBy('placement'),
        ]);
    }
}
