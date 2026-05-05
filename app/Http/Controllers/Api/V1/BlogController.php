<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\BlogPostResource;
use App\Models\BlogPost;
use App\Support\ApiResponse;

class BlogController extends Controller
{
    use ApiResponse;

    public function index()
    {
        return $this->success(BlogPostResource::collection(BlogPost::where('is_published', true)->latest('published_at')->paginate(12))->resolve());
    }

    public function show(BlogPost $post)
    {
        abort_unless($post->is_published, 404);

        return $this->success(new BlogPostResource($post));
    }
}
