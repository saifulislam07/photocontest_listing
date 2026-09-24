<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\ContestRequest;
use App\Models\Category;
use App\Models\Contest;
use App\Models\ContestImportRun;
use App\Models\Country;
use App\Support\Slug;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class ContestController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(Request $request)
    {
        $query = Contest::query()
            ->with(['category', 'country'])
            ->withCount([
                'viewLogs as visits_count',
                'linkViewLogs as link_views_count',
            ])
            ->when($request->filled('q'), function ($query) use ($request) {
                $search = $request->string('q')->trim()->toString();

                $query->where(function ($query) use ($search) {
                    $query->where('title', 'like', "%{$search}%")
                        ->orWhere('organizer', 'like', "%{$search}%")
                        ->orWhere('status', 'like', "%{$search}%")
                        ->orWhere('entry_fee', 'like', "%{$search}%")
                        ->orWhereHas('category', fn ($query) => $query->where('name', 'like', "%{$search}%"))
                        ->orWhereHas('country', fn ($query) => $query->where('name', 'like', "%{$search}%"));
                });
            })
            ->when($request->filled('status'), fn ($query) => $query->where('status', $request->status))
            ->when($request->filled('source'), fn ($query) => $request->source === 'manual'
                ? $query->whereNull('source')
                : $query->where('source', $request->source))
            ->when($request->filled('deadline_from'), fn ($query) => $query->whereDate('deadline', '>=', $request->deadline_from))
            ->when($request->filled('deadline_to'), fn ($query) => $query->whereDate('deadline', '<=', $request->deadline_to));

        return view('admin.contests.index', [
            'contests' => $query->latest()->paginate(20)->withQueryString(),
            'sources' => collect(config('contest_import.sources'))->map(fn ($source) => $source['name']),
            // Latest run per source, so editors can see the daily import is alive.
            'importRuns' => ContestImportRun::whereIn('id', ContestImportRun::selectRaw('max(id)')->groupBy('source'))->get(),
        ]);
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        return view('admin.contests.form', [
            'contest' => new Contest,
            'categories' => Category::orderBy('name')->get(),
            'countries' => Country::orderBy('name')->get(),
        ]);
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(ContestRequest $request)
    {
        $data = $this->attributes($request);
        $data['slug'] = Slug::unique(Contest::class, $data['title'], 'contest');
        $data['published_at'] = ($data['status'] ?? null) === 'published' ? now() : null;

        if ($request->hasFile('banner')) {
            $data['banner_path'] = $request->file('banner')->store('contests', 'public');
        }

        Contest::create($data);

        return redirect()->route('admin.contests.index')->with('status', 'Contest saved.');
    }

    /**
     * Display the specified resource.
     */
    public function show(string $id)
    {
        return redirect()->route('admin.contests.edit', $id);
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(string $id)
    {
        return view('admin.contests.form', [
            'contest' => Contest::findOrFail($id),
            'categories' => Category::orderBy('name')->get(),
            'countries' => Country::orderBy('name')->get(),
        ]);
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(ContestRequest $request, string $id)
    {
        $contest = Contest::findOrFail($id);
        $data = $this->attributes($request);
        $data['published_at'] = ($data['status'] ?? null) === 'published' && ! $contest->published_at ? now() : $contest->published_at;

        if ($request->hasFile('banner')) {
            $data['banner_path'] = $request->file('banner')->store('contests', 'public');
        } elseif ($request->boolean('remove_banner')) {
            $data['banner_path'] = null;
        }

        $previousBanner = $contest->banner_path;
        $contest->update($data);

        // Only after the row points at the new file, so a failed save never
        // leaves the contest referencing an image that is gone.
        if ($previousBanner && $previousBanner !== $contest->banner_path) {
            Storage::disk('public')->delete($previousBanner);
        }

        return redirect()->route('admin.contests.index')->with('status', 'Contest updated.');
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(string $id)
    {
        Contest::findOrFail($id)->delete();

        return back()->with('status', 'Contest deleted.');
    }

    public function bulkDestroy(Request $request)
    {
        $data = $request->validate([
            'ids' => ['required', 'array', 'min:1'],
            'ids.*' => ['integer', 'exists:contests,id'],
        ]);

        // Model by model, not one query: the deleted event clears the API
        // cache and tells the website to drop the pages.
        Contest::whereIn('id', $data['ids'])->get()->each->delete();

        return back()->with('status', count($data['ids']).' contests deleted.');
    }

    /** Validated fields that map straight onto columns; the upload is handled separately. */
    private function attributes(ContestRequest $request): array
    {
        return [
            ...$request->safe()->except(['banner', 'remove_banner', 'is_featured', 'is_slider']),
            // An unticked checkbox is simply absent from the request.
            'is_featured' => $request->boolean('is_featured'),
            'is_slider' => $request->boolean('is_slider'),
            // An editor has now reviewed it, so the importer's doubts are settled.
            'import_notes' => null,
        ];
    }
}
