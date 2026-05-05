<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\ContestResource;
use App\Models\Contest;
use App\Support\ApiResponse;
use Illuminate\Http\Request;

class FavoriteController extends Controller
{
    use ApiResponse;

    public function index(Request $request)
    {
        return $this->success(ContestResource::collection(
            $request->user()->favoriteContests()->with(['category', 'country'])->paginate(15)
        )->resolve());
    }

    public function store(Contest $contest, Request $request)
    {
        abort_unless($contest->status === 'published', 404);

        $request->user()->favoriteContests()->syncWithoutDetaching([$contest->id]);

        return $this->success(null, 'Contest saved');
    }

    public function destroy(Contest $contest, Request $request)
    {
        $request->user()->favoriteContests()->detach($contest->id);

        return $this->success(null, 'Contest removed');
    }
}
