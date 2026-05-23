<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\AdvertisementRequest;
use App\Models\Advertisement;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class AdvertisementController extends Controller
{
    public const PLACEMENTS = [
        'home_hero' => 'Home: after hero',
        'home_featured' => 'Home: after featured contests',
        'home_sidebar' => 'Home: sidebar',
        'contests_top' => 'Contest directory: top',
        'contests_sidebar' => 'Contest directory: sidebar',
        'contest_detail_sidebar' => 'Contest detail: sidebar',
    ];

    public function index(Request $request)
    {
        $advertisements = Advertisement::query()
            ->when($request->filled('placement'), fn ($query) => $query->where('placement', $request->placement))
            ->latest()
            ->paginate(20)
            ->withQueryString();

        return view('admin.advertisements.index', [
            'advertisements' => $advertisements,
            'placements' => self::PLACEMENTS,
        ]);
    }

    public function create()
    {
        return view('admin.advertisements.form', [
            'advertisement' => new Advertisement(['is_active' => true]),
            'placements' => self::PLACEMENTS,
        ]);
    }

    public function store(AdvertisementRequest $request)
    {
        Advertisement::create($this->payload($request));

        return redirect()->route('admin.advertisements.index')->with('status', 'Sponsor placement saved.');
    }

    public function edit(Advertisement $advertisement)
    {
        return view('admin.advertisements.form', [
            'advertisement' => $advertisement,
            'placements' => self::PLACEMENTS,
        ]);
    }

    public function update(AdvertisementRequest $request, Advertisement $advertisement)
    {
        $advertisement->update($this->payload($request, $advertisement));

        return redirect()->route('admin.advertisements.index')->with('status', 'Sponsor placement updated.');
    }

    public function destroy(Advertisement $advertisement)
    {
        $advertisement->delete();

        return back()->with('status', 'Sponsor placement deleted.');
    }

    public function bulkDestroy(Request $request)
    {
        $data = $request->validate([
            'ids' => ['required', 'array', 'min:1'],
            'ids.*' => ['integer', 'exists:advertisements,id'],
        ]);

        Advertisement::whereIn('id', $data['ids'])->delete();

        return back()->with('status', count($data['ids']).' sponsor placements deleted.');
    }

    private function payload(AdvertisementRequest $request, ?Advertisement $advertisement = null): array
    {
        $data = $request->safe()->except('image');
        $data['is_active'] = $request->boolean('is_active');

        if ($request->hasFile('image')) {
            if ($advertisement?->image_path) {
                Storage::disk('public')->delete($advertisement->image_path);
            }

            $data['image_path'] = $request->file('image')->store('advertisements', 'public');
        }

        return $data;
    }
}
