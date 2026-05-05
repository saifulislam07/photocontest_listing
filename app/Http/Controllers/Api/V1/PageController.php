<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\PageResource;
use App\Models\Page;
use App\Support\ApiResponse;

class PageController extends Controller
{
    use ApiResponse;

    public function index()
    {
        return $this->success(PageResource::collection(Page::where('is_published', true)->orderBy('title')->get()));
    }

    public function show(Page $page)
    {
        abort_unless($page->is_published, 404);

        return $this->success(new PageResource($page));
    }
}
