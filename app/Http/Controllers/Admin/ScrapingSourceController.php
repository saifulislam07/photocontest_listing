<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ContestSource;
use Illuminate\Http\Request;

class ScrapingSourceController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        return view('admin.scraping-sources.index', [
            'sources' => ContestSource::latest()->paginate(20),
        ]);
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        return view('admin.scraping-sources.form', ['source' => new ContestSource()]);
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        ContestSource::create($request->validate([
            'name' => ['required', 'string', 'max:255'],
            'url' => ['required', 'url', 'max:255', 'unique:contest_sources,url'],
            'parser' => ['required', 'string', 'max:255'],
            'is_active' => ['sometimes', 'boolean'],
        ]));

        return redirect()->route('admin.scraping-sources.index')->with('status', 'Source saved.');
    }

    /**
     * Display the specified resource.
     */
    public function show(string $id)
    {
        return redirect()->route('admin.scraping-sources.edit', $id);
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(string $id)
    {
        return view('admin.scraping-sources.form', ['source' => ContestSource::findOrFail($id)]);
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, string $id)
    {
        $source = ContestSource::findOrFail($id);
        $source->update($request->validate([
            'name' => ['required', 'string', 'max:255'],
            'url' => ['required', 'url', 'max:255', 'unique:contest_sources,url,'.$source->id],
            'parser' => ['required', 'string', 'max:255'],
            'is_active' => ['sometimes', 'boolean'],
        ]));

        return redirect()->route('admin.scraping-sources.index')->with('status', 'Source updated.');
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(string $id)
    {
        ContestSource::findOrFail($id)->delete();

        return back()->with('status', 'Source deleted.');
    }
}
