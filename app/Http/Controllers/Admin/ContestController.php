<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\ContestRequest;
use App\Models\Category;
use App\Models\Contest;
use App\Models\Country;
use Illuminate\Support\Str;
use Illuminate\Http\Request;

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
            ->when($request->filled('deadline_from'), fn ($query) => $query->whereDate('deadline', '>=', $request->deadline_from))
            ->when($request->filled('deadline_to'), fn ($query) => $query->whereDate('deadline', '<=', $request->deadline_to));

        return view('admin.contests.index', [
            'contests' => $query->latest()->paginate(20)->withQueryString(),
        ]);
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        return view('admin.contests.form', [
            'contest' => new Contest(),
            'categories' => Category::orderBy('name')->get(),
            'countries' => Country::orderBy('name')->get(),
        ]);
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(ContestRequest $request)
    {
        $data = $request->validated();
        $data['slug'] = Str::slug($data['title']);
        $data['published_at'] = ($data['status'] ?? null) === 'published' ? now() : null;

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
        $data = $request->validated();
        $data['published_at'] = ($data['status'] ?? null) === 'published' && ! $contest->published_at ? now() : $contest->published_at;
        $contest->update($data);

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

        Contest::whereIn('id', $data['ids'])->delete();

        return back()->with('status', count($data['ids']).' contests deleted.');
    }
}
