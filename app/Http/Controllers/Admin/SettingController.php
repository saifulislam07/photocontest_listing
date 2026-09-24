<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\SiteSetting;
use App\Models\TrackingSetting;
use App\Support\SiteContent;
use Illuminate\Http\Request;

class SettingController extends Controller
{
    public function edit()
    {
        return view('admin.settings.edit', [
            'settings' => SiteSetting::pluck('value', 'key'),
            'tracking' => TrackingSetting::firstOrNew(),
            'contentFields' => SiteContent::fields(),
            'content' => SiteContent::overrides(),
        ]);
    }

    public function update(Request $request)
    {
        $data = $request->validate([
            'daily_free_link_view_limit' => ['required', 'integer', 'min:0'],
            'guest_can_view_links' => ['sometimes', 'boolean'],
            'google_analytics_id' => ['nullable', 'string', 'max:255'],
            'google_tag_manager_code' => ['nullable', 'string'],
            'google_search_console_token' => ['nullable', 'string', 'max:255'],
            'facebook_pixel_id' => ['nullable', 'string', 'max:255'],
            'facebook_messenger_code' => ['nullable', 'string'],
            ...SiteContent::rules(),
        ], [
            'content.trust_link_url.regex' => 'Use a site path starting with / or a full http(s) URL.',
        ]);

        SiteContent::save($request->input('content', []));

        foreach (['daily_free_link_view_limit', 'guest_can_view_links'] as $key) {
            SiteSetting::updateOrCreate(['key' => $key], ['value' => $data[$key] ?? false]);
        }

        TrackingSetting::updateOrCreate(['id' => TrackingSetting::value('id')], $request->only([
            'google_analytics_id',
            'google_tag_manager_code',
            'google_search_console_token',
            'facebook_pixel_id',
            'facebook_messenger_code',
        ]));

        return back()->with('status', 'Settings updated.');
    }
}
