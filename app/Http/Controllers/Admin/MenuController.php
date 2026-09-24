<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Menu;
use App\Models\MenuItem;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/**
 * Header and footer navigation. A menu is a named location ("header",
 * "footer") holding an ordered list of links; the links are managed on the
 * menu's own edit page.
 */
class MenuController extends Controller
{
    /** Locations the web app reads. Others can exist but nothing shows them. */
    public const KNOWN_LOCATIONS = ['header' => 'Site header', 'footer' => 'Site footer'];

    public function index()
    {
        return view('admin.menus.index', [
            'menus' => Menu::withCount('items')->orderBy('location')->get(),
            'locations' => self::KNOWN_LOCATIONS,
        ]);
    }

    public function create()
    {
        return view('admin.menus.form', [
            'menu' => new Menu(['is_active' => true]),
            'locations' => self::KNOWN_LOCATIONS,
        ]);
    }

    public function store(Request $request)
    {
        $menu = Menu::create($this->validated($request));

        return redirect()->route('admin.menus.edit', $menu)->with('status', 'Menu created. Add its links below.');
    }

    public function edit(Menu $menu)
    {
        return view('admin.menus.form', [
            'menu' => $menu->load('items'),
            'locations' => self::KNOWN_LOCATIONS,
        ]);
    }

    public function update(Request $request, Menu $menu)
    {
        $menu->update($this->validated($request, $menu));

        return redirect()->route('admin.menus.edit', $menu)->with('status', 'Menu updated.');
    }

    public function destroy(Menu $menu)
    {
        $menu->delete();

        return redirect()->route('admin.menus.index')->with('status', 'Menu deleted.');
    }

    public function storeItem(Request $request, Menu $menu)
    {
        $menu->items()->create([
            ...$this->validatedItem($request),
            'sort_order' => $request->filled('sort_order')
                ? $request->integer('sort_order')
                : (int) $menu->items()->max('sort_order') + 10,
        ]);

        return redirect()->route('admin.menus.edit', $menu)->with('status', 'Link added.');
    }

    public function updateItem(Request $request, Menu $menu, MenuItem $item)
    {
        $item->update([...$this->validatedItem($request), 'sort_order' => $request->integer('sort_order')]);

        return redirect()->route('admin.menus.edit', $menu)->with('status', 'Link updated.');
    }

    public function destroyItem(Menu $menu, MenuItem $item)
    {
        $item->delete();

        return redirect()->route('admin.menus.edit', $menu)->with('status', 'Link removed.');
    }

    private function validated(Request $request, ?Menu $menu = null): array
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'location' => ['required', 'string', 'max:50', 'alpha_dash', Rule::unique('menus', 'location')->ignore($menu)],
            'is_active' => ['sometimes', 'boolean'],
        ]);

        return [...$data, 'is_active' => $request->boolean('is_active')];
    }

    private function validatedItem(Request $request): array
    {
        $data = $request->validate([
            'label' => ['required', 'string', 'max:100'],
            // A site path ("/contests") or a full URL.
            'url' => ['required', 'string', 'max:255', 'regex:/^(\/|https?:\/\/)/i'],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:100000'],
            'opens_new_tab' => ['sometimes', 'boolean'],
        ], [
            'url.regex' => 'Use a site path starting with / or a full http(s) URL.',
        ]);

        return [
            'label' => $data['label'],
            'url' => $data['url'],
            'opens_new_tab' => $request->boolean('opens_new_tab'),
        ];
    }
}
