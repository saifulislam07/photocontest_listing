<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\SubscriptionPackageRequest;
use App\Models\SubscriptionPackage;
use Illuminate\Support\Str;
use Illuminate\Http\Request;

class SubscriptionPackageController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        return view('admin.subscription-packages.index', [
            'packages' => SubscriptionPackage::latest()->paginate(20),
        ]);
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        return view('admin.subscription-packages.form', ['package' => new SubscriptionPackage()]);
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(SubscriptionPackageRequest $request)
    {
        $data = $request->validated();
        $data['slug'] = Str::slug($data['name']);
        SubscriptionPackage::create($data);

        return redirect()->route('admin.subscription-packages.index')->with('status', 'Package saved.');
    }

    /**
     * Display the specified resource.
     */
    public function show(string $id)
    {
        return redirect()->route('admin.subscription-packages.edit', $id);
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(string $id)
    {
        return view('admin.subscription-packages.form', ['package' => SubscriptionPackage::findOrFail($id)]);
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(SubscriptionPackageRequest $request, string $id)
    {
        SubscriptionPackage::findOrFail($id)->update($request->validated());

        return redirect()->route('admin.subscription-packages.index')->with('status', 'Package updated.');
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(string $id)
    {
        SubscriptionPackage::findOrFail($id)->delete();

        return back()->with('status', 'Package deleted.');
    }

    public function bulkDestroy(Request $request)
    {
        $data = $request->validate([
            'ids' => ['required', 'array', 'min:1'],
            'ids.*' => ['integer', 'exists:subscription_packages,id'],
        ]);

        SubscriptionPackage::whereIn('id', $data['ids'])->delete();

        return back()->with('status', count($data['ids']).' packages deleted.');
    }
}
