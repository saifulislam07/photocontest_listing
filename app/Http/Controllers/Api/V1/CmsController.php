<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\AdvertisementResource;
use App\Http\Resources\MenuResource;
use App\Models\Advertisement;
use App\Models\Menu;
use App\Models\NewsletterSubscriber;
use App\Models\SeoSetting;
use App\Support\ApiResponse;
use App\Support\ErrorCode;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Validation\Rule;

/**
 * CMS pieces the React shell needs before it can render anything (plan 3.2):
 * navigation, sponsor slots, per-route SEO defaults and the footer signup.
 */
class CmsController extends Controller
{
    use ApiResponse;

    /**
     * Header and footer navigation. Cached — it is fetched on every page and
     * changes about once a month.
     */
    public function menu(string $location)
    {
        $menu = Cache::remember("api:v1:menu:{$location}", now()->addMinutes(30), function () use ($location) {
            $menu = Menu::with(['items' => fn ($query) => $query->whereNull('parent_id')->with('children')])
                ->where('location', $location)
                ->where('is_active', true)
                ->first();

            return $menu ? (new MenuResource($menu))->resolve() : null;
        });

        if (! $menu) {
            return $this->error("No active menu at '{$location}'.", ErrorCode::NotFound);
        }

        return $this->success($menu);
    }

    /**
     * Sponsor slots for one placement. Not cached at the response level: an ad
     * campaign starts and ends at a specific time, and a stale cache would show
     * an expired ad or hide a live one.
     */
    public function advertisements(Request $request)
    {
        $request->validate([
            'placement' => ['nullable', 'string', 'max:80'],
            'limit' => ['nullable', 'integer', 'min:1', 'max:20'],
        ]);

        $ads = Advertisement::live()
            ->when($request->filled('placement'), fn ($query) => $query->where('placement', $request->string('placement')))
            ->latest('id')
            ->limit($request->integer('limit', 10))
            ->get();

        return $this->success(AdvertisementResource::collection($ads)->resolve());
    }

    /**
     * Per-route SEO overrides, so Next.js generateMetadata() can read the same
     * values the Blade site uses instead of hard-coding them.
     */
    public function seo(string $routeName)
    {
        $seo = Cache::remember("api:v1:seo:{$routeName}", now()->addHour(), function () use ($routeName) {
            $setting = SeoSetting::where('route_name', $routeName)->first();

            return $setting ? [
                'route_name' => $setting->route_name,
                'meta_title' => $setting->meta_title,
                'meta_description' => $setting->meta_description,
                'meta_keywords' => $setting->meta_keywords,
                'canonical_url' => $setting->canonical_url,
            ] : null;
        });

        if (! $seo) {
            return $this->error("No SEO settings for route '{$routeName}'.", ErrorCode::NotFound);
        }

        return $this->success($seo);
    }

    /**
     * Footer newsletter signup.
     *
     * Re-subscribing an address that previously unsubscribed reactivates it
     * rather than failing on the unique index — and an already-active address
     * gets the same success response, so the form never reveals whether an
     * address is on the list.
     */
    public function subscribe(Request $request)
    {
        $data = $request->validate([
            'email' => ['required', 'email', 'max:255'],
            'name' => ['nullable', 'string', 'max:255'],
            'source' => ['nullable', Rule::in(['web', 'footer', 'popup', 'api'])],
        ]);

        $subscriber = NewsletterSubscriber::firstOrNew(['email' => $data['email']]);

        $subscriber->fill([
            'name' => $data['name'] ?? $subscriber->name,
            'source' => $data['source'] ?? 'web',
            'is_active' => true,
            'subscribed_at' => $subscriber->subscribed_at ?? now(),
            'unsubscribed_at' => null,
        ])->save();

        return $this->success(
            ['email' => $subscriber->email],
            'Subscribed to the newsletter.',
            status: 201,
        );
    }
}
