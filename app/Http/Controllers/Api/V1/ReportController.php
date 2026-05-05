<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\UserReportRequest;
use App\Models\UserReport;
use App\Support\ApiResponse;

class ReportController extends Controller
{
    use ApiResponse;

    public function store(UserReportRequest $request)
    {
        $report = UserReport::create([
            ...$request->validated(),
            'user_id' => $request->user()?->id,
        ]);

        return $this->success($report, 'Report submitted', status: 201);
    }
}
