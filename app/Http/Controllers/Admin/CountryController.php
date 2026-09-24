<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\CountryRequest;
use App\Models\Country;
use Illuminate\Http\Request;

class CountryController extends Controller
{
    public function index(Request $request)
    {
        $countries = Country::query()
            ->withCount('contests')
            ->when($request->filled('q'), fn ($query) => $query->where('name', 'like', '%'.$request->string('q')->trim().'%'))
            ->orderBy('name')
            ->paginate(30)
            ->withQueryString();

        return view('admin.countries.index', compact('countries'));
    }

    public function create()
    {
        return view('admin.countries.form', ['country' => new Country(['is_active' => true])]);
    }

    public function store(CountryRequest $request)
    {
        Country::create($this->payload($request));

        return redirect()->route('admin.countries.index')->with('status', 'Country saved.');
    }

    public function edit(Country $country)
    {
        return view('admin.countries.form', compact('country'));
    }

    public function update(CountryRequest $request, Country $country)
    {
        $country->update($this->payload($request));

        return redirect()->route('admin.countries.index')->with('status', 'Country updated.');
    }

    public function destroy(Country $country)
    {
        // Contests keep existing; the foreign key sets them to "Global".
        $country->delete();

        return back()->with('status', 'Country deleted.');
    }

    public function bulkDestroy(Request $request)
    {
        $data = $request->validate([
            'ids' => ['required', 'array', 'min:1'],
            'ids.*' => ['integer', 'exists:countries,id'],
        ]);

        // Model by model, so each deletion clears the API and website caches.
        $countries = Country::whereIn('id', $data['ids'])->get();
        $countries->each->delete();

        return back()->with('status', $countries->count().' countries deleted. Their contests are now “Global”.');
    }

    private function payload(CountryRequest $request): array
    {
        return [...$request->safe()->except('is_active'), 'is_active' => $request->boolean('is_active')];
    }
}
