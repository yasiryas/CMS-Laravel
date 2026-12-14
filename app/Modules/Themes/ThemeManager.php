<?php

declare(strict_types=1);

namespace App\Modules\Themes;

use App\Models\Menu;

class ThemeManager
{
    public function active(): string
    {
        return (string) config('cms.theme', 'default');
    }

    public function view(string $name): string
    {
        $theme = $this->active();
        $themed = "themes.{$theme}.{$name}";

        if (view()->exists($themed)) {
            return $themed;
        }

        return "themes.default.{$name}";
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function menuItems(string $handle): array
    {
        $menu = Menu::query()
            ->where('handle', $handle)
            ->with(['items' => fn ($query) => $query->whereNull('parent_id')->where('is_active', true)->with(['entry.contentType', 'children' => fn ($q) => $q->where('is_active', true)->with('entry.contentType')])])
            ->first();

        if (! $menu) {
            return [];
        }

        return $menu->items->map(fn ($item): array => $this->serializeItem($item))->values()->all();
    }

    /**
     * @return array<string, mixed>
     */
    private function serializeItem($item): array
    {
        return [
            'id' => $item->id,
            'label' => $item->label,
            'url' => $item->resolvedUrl(),
            'target' => $item->target,
            'children' => $item->children->map(fn ($child): array => $this->serializeItem($child))->values()->all(),
        ];
    }
}
