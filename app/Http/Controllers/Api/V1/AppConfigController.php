<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\SiteSetting;
use App\Models\TrackingSetting;
use App\Support\ApiResponse;
use App\Support\SiteContent;

class AppConfigController extends Controller
{
    use ApiResponse;

    public function __invoke()
    {
        return $this->success([
            'app' => [
                'name' => config('app.name'),
                'maintenance_mode' => app()->isDownForMaintenance(),
                'force_update' => false,
                'minimum_version' => null,
                'support_email' => SiteSetting::cachedValue('support_email'),
            ],
            'access' => [
                'daily_free_link_view_limit' => (int) SiteSetting::cachedValue('daily_free_link_view_limit', 2),
                'guest_can_view_links' => filter_var(SiteSetting::cachedValue('guest_can_view_links', false), FILTER_VALIDATE_BOOLEAN),
            ],
            'tracking' => TrackingSetting::where('is_active', true)->latest()->first(),
            // Editable website copy, defaults merged in, so clients never
            // need their own fallbacks for a field an editor left blank.
            'content' => SiteContent::all(),
            'links' => [
                'terms' => url('/pages/terms-and-conditions'),
                'privacy' => url('/pages/privacy-policy'),
                'contact' => url('/pages/contact-us'),
            ],
        ]);
    }
}
