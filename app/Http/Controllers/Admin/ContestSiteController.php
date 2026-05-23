<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\ContestSiteRequest;
use App\Models\ContestSite;
use Illuminate\Http\Request;

class ContestSiteController extends Controller
{
    public function index(Request $request)
    {
        $sites = ContestSite::query()
            ->when($request->filled('q'), function ($query) use ($request) {
                $search = $request->string('q')->trim()->toString();

                $query->where('name', 'like', "%{$search}%")
                    ->orWhere('url', 'like', "%{$search}%")
                    ->orWhere('category', 'like', "%{$search}%");
            })
            ->when($request->filled('status'), fn ($query) => $query->where('is_active', $request->status === 'active'))
            ->latest()
            ->paginate(20)
            ->withQueryString();

        return view('admin.contest-sites.index', compact('sites'));
    }

    public function create()
    {
        return view('admin.contest-sites.form', [
            'site' => new ContestSite(['is_active' => true]),
        ]);
    }

    public function store(ContestSiteRequest $request)
    {
        ContestSite::create($this->payload($request));

        return redirect()->route('admin.contest-sites.index')->with('status', 'Contest site saved.');
    }

    public function edit(ContestSite $contest_site)
    {
        return view('admin.contest-sites.form', ['site' => $contest_site]);
    }

    public function update(ContestSiteRequest $request, ContestSite $contest_site)
    {
        $contest_site->update($this->payload($request));

        return redirect()->route('admin.contest-sites.index')->with('status', 'Contest site updated.');
    }

    public function destroy(ContestSite $contest_site)
    {
        $contest_site->delete();

        return back()->with('status', 'Contest site deleted.');
    }

    public function bulkDestroy(Request $request)
    {
        $data = $request->validate([
            'ids' => ['required', 'array', 'min:1'],
            'ids.*' => ['integer', 'exists:contest_sites,id'],
        ]);

        ContestSite::whereIn('id', $data['ids'])->delete();

        return back()->with('status', count($data['ids']).' contest sites deleted.');
    }

    private function payload(ContestSiteRequest $request): array
    {
        return [
            ...$request->safe()->except('is_active'),
            'is_active' => $request->boolean('is_active'),
        ];
    }
}
