<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\ContestResource;
use App\Http\Resources\UserResource;
use App\Support\ApiResponse;
use Illuminate\Http\Request;

class UserController extends Controller
{
    use ApiResponse;

    public function profile(Request $request)
    {
        return $this->success(new UserResource($request->user()->load('roles')));
    }

    public function viewedContests(Request $request)
    {
        $contests = $request->user()
            ->contestViewLogs()
            ->with('contest.category', 'contest.country')
            ->latest()
            ->paginate(15)
            ->through(fn ($log) => $log->contest);

        return $this->success(ContestResource::collection($contests)->resolve());
    }
}
