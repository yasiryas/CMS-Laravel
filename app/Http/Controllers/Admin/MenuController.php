<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Entry;
use App\Models\Menu;
use App\Models\MenuItem;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;

class MenuController extends Controller
{
    public function index(): Response
    {
        $this->authorizeManage();

        return Inertia::render('admin/menus/index', [
            'menus' => Menu::query()->withCount('items')->orderBy('name')->get()->map(fn (Menu $menu): array => [
                'id' => $menu->id,
                'name' => $menu->name,
                'handle' => $menu->handle,
                'location' => $menu->location,
                'items_count' => $menu->items_count,
            ]),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $this->authorizeManage();

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'handle' => ['nullable', 'string', 'max:120', 'unique:menus,handle'],
            'location' => ['nullable', 'string', 'max:120'],
        ]);

        Menu::query()->create([
            'name' => $validated['name'],
            'handle' => $validated['handle'] ?: Str::slug($validated['name']),
            'location' => $validated['location'] ?? null,
        ]);

        return back()->with('success', 'Menu dibuat.');
    }

    public function edit(Menu $menu): Response
    {
        $this->authorizeManage();

        $menu->load($this->menuItemsEagerLoad());

        $allItems = MenuItem::query()
            ->where('menu_id', $menu->id)
            ->orderBy('sort_order')
            ->get(['id', 'label', 'parent_id']);

        return Inertia::render('admin/menus/edit', [
            'menu' => [
                'id' => $menu->id,
                'name' => $menu->name,
                'handle' => $menu->handle,
                'location' => $menu->location,
            ],
            'items' => $menu->items->map(fn (MenuItem $item): array => $this->serializeItem($item))->values(),
            'allItems' => $allItems->map(fn (MenuItem $item): array => [
                'id' => $item->id,
                'label' => $item->label,
                'parent_id' => $item->parent_id,
            ])->values(),
            'entries' => Entry::query()->with('contentType:id,handle,name')->published()->orderBy('title')->limit(200)->get()->map(fn (Entry $entry): array => [
                'id' => $entry->id,
                'title' => $entry->title,
                'slug' => $entry->slug,
                'type' => $entry->contentType?->name,
                'handle' => $entry->contentType?->handle,
            ])->values(),
        ]);
    }

    public function update(Request $request, Menu $menu): RedirectResponse
    {
        $this->authorizeManage();

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'handle' => ['required', 'string', 'max:120', 'unique:menus,handle,'.$menu->id],
            'location' => ['nullable', 'string', 'max:120'],
        ]);

        $menu->update($validated);

        return back()->with('success', 'Menu diperbarui.');
    }

    public function destroy(Menu $menu): RedirectResponse
    {
        $this->authorizeManage();
        $menu->delete();

        return redirect()->route('admin.menus.index')->with('success', 'Menu dihapus.');
    }

    public function storeItem(Request $request, Menu $menu): RedirectResponse
    {
        $this->authorizeManage();

        $validated = $this->itemRules($request);
        $validated['menu_id'] = $menu->id;
        $validated['sort_order'] = ((int) $menu->items()->max('sort_order')) + 1;

        MenuItem::query()->create($validated);

        return back()->with('success', 'Item menu ditambah.');
    }

    public function updateItem(Request $request, Menu $menu, MenuItem $item): RedirectResponse
    {
        $this->authorizeManage();
        abort_unless($item->menu_id === $menu->id, 404);

        $validated = $this->itemRules($request, $item);
        if (($validated['parent_id'] ?? null) === null) {
            $validated['parent_id'] = null;
        }

        $item->update($validated);

        return back()->with('success', 'Item menu diperbarui.');
    }

    public function reorder(Request $request, Menu $menu): RedirectResponse
    {
        $this->authorizeManage();

        $validated = $request->validate([
            'ids' => ['required', 'array'],
            'ids.*' => ['integer', 'distinct'],
        ]);

        foreach (array_values($validated['ids']) as $index => $id) {
            MenuItem::query()
                ->where('menu_id', $menu->id)
                ->where('id', $id)
                ->update(['sort_order' => $index]);
        }

        return back()->with('success', 'Urutan menu disimpan.');
    }

    public function destroyItem(Menu $menu, MenuItem $item): RedirectResponse
    {
        $this->authorizeManage();
        abort_unless($item->menu_id === $menu->id, 404);
        $item->delete();

        return back()->with('success', 'Item menu dihapus.');
    }

    /**
     * @return array<string, mixed>
     */
    private function itemRules(Request $request, ?MenuItem $ignore = null): array
    {
        $request->merge([
            'entry_id' => $request->input('entry_id') === '' ? null : $request->input('entry_id'),
            'parent_id' => $request->input('parent_id') === '' ? null : $request->input('parent_id'),
            'url' => $request->input('url') === '' ? null : $request->input('url'),
        ]);

        $validated = $request->validate([
            'label' => ['required', 'string', 'max:120'],
            'type' => ['required', 'string', 'in:url,page,post,entry'],
            'url' => ['nullable', 'string', 'max:255'],
            'entry_id' => ['nullable', 'integer', 'exists:entries,id'],
            'parent_id' => ['nullable', 'integer', 'exists:menu_items,id'],
            'target' => ['nullable', 'string', 'in:_self,_blank'],
            'sort_order' => ['nullable', 'integer', 'min:0'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        if (($validated['type'] ?? 'url') === 'url' && blank($validated['url'] ?? null)) {
            abort(422, 'URL wajib diisi.');
        }

        if (in_array($validated['type'] ?? '', ['page', 'post', 'entry'], true) && blank($validated['entry_id'] ?? null)) {
            abort(422, 'Konten wajib dipilih.');
        }

        if ($ignore && isset($validated['parent_id']) && (int) $validated['parent_id'] === $ignore->id) {
            abort(422, 'Parent menu tidak valid.');
        }

        $validated['target'] = $validated['target'] ?? '_self';
        $validated['is_active'] = (bool) ($validated['is_active'] ?? true);

        return $validated;
    }

    /**
     * @return array<string, mixed>
     */
    private function serializeItem(MenuItem $item): array
    {
        return [
            'id' => $item->id,
            'label' => $item->label,
            'type' => $item->type,
            'url' => $item->url,
            'entry_id' => $item->entry_id,
            'entry_title' => $item->entry?->title,
            'target' => $item->target,
            'sort_order' => $item->sort_order,
            'is_active' => $item->is_active,
            'children' => $item->children->map(fn (MenuItem $child): array => $this->serializeItem($child))->values(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function menuItemsEagerLoad(): array
    {
        return [
            'items' => fn ($query) => $query
                ->whereNull('parent_id')
                ->where('is_active', true)
                ->with([
                    'entry:id,title,slug,content_type_id',
                    'children' => fn ($q) => $q
                        ->where('is_active', true)
                        ->with('entry:id,title,slug,content_type_id'),
                ])
                ->orderBy('sort_order'),
        ];
    }

    private function authorizeManage(): void
    {
        abort_unless(request()->user()?->can('settings.manage'), 403);
    }
}
