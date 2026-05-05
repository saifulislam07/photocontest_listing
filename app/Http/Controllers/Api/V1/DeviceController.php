<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\DeviceTokenRequest;
use App\Support\ApiResponse;

class DeviceController extends Controller
{
    use ApiResponse;

    public function store(DeviceTokenRequest $request)
    {
        $device = $request->user()->devices()->updateOrCreate(
            ['fcm_token' => $request->fcm_token],
            [
                'device_id' => $request->device_id,
                'platform' => $request->platform,
                'app_version' => $request->app_version,
                'ip_address' => $request->ip(),
                'user_agent' => $request->userAgent(),
                'last_seen_at' => now(),
            ],
        );

        return $this->success($device, 'Device token stored');
    }

    public function destroy(DeviceTokenRequest $request)
    {
        $request->user()->devices()->where('fcm_token', $request->fcm_token)->delete();

        return $this->success(null, 'Device token removed');
    }
}
