<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Enums\EntryStatus;
use App\Http\Controllers\Controller;
use App\Models\Entry;
use App\Models\Media;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController extends Controller
{
    private const DEFAULT_WIDGETS = [
        'entries_total',
        'entries_published',
        'entries_attention',
        'media_total',
        'recent_entries',
        'quick_actions',
    ];

    public function __invoke(Request $request): Response
    {
        $user = $request->user();

        $canViewEntries = $user->can('entries.view');
        $canViewMedia = $user->can('media.view');
        $availableWidgets = $this->availableWidgets($user);
        $preference = $user->dashboardPreference;

        $metrics = [
            'entriesTotal' => null,
            'published' => null,
            'needsAttention' => null,
            'media' => null,
        ];
        $recentEntries = [];

        if ($canViewEntries) {
            $metrics['entriesTotal'] = Entry::query()->count();
            $metrics['published'] = Entry::query()
                ->where('status', EntryStatus::Published->value)
                ->count();
            $metrics['needsAttention'] = Entry::query()
                ->whereIn('status', [EntryStatus::Draft->value, EntryStatus::Pending->value])
                ->count();
            $recentEntries = Entry::query()
                ->with('contentType')
                ->latest('updated_at')
                ->limit(5)
                ->get()
                ->map(fn (Entry $entry): array => [
                    'id' => $entry->id,
                    'title' => $entry->title,
                    'type' => $entry->contentType?->handle,
                    'status' => $entry->status->value,
                    'updatedAt' => $entry->updated_at?->toISOString(),
                ])
                ->all();
        }

        if ($canViewMedia) {
            $metrics['media'] = Media::query()->count();
        }

        $widgetOrder = array_values(array_filter(
            $preference?->widget_order ?? [],
            fn (mixed $widget): bool => is_string($widget) && in_array($widget, $availableWidgets, true),
        ));
        $widgetOrder = array_values(array_unique(array_merge($widgetOrder, array_diff($availableWidgets, $widgetOrder))));
        $visibleWidgets = array_values(array_filter(
            $preference?->visible_widgets ?? $availableWidgets,
            fn (mixed $widget): bool => is_string($widget) && in_array($widget, $availableWidgets, true),
        ));

        return Inertia::render('dashboard', [
            'metrics' => $metrics,
            'recentEntries' => $recentEntries,
            'widgetOrder' => $widgetOrder,
            'visibleWidgets' => $visibleWidgets,
            'availableWidgets' => $availableWidgets,
            'permissions' => [
                'entriesCreate' => $user->can('entries.create'),
                'entriesUpdate' => $user->can('entries.update'),
                'mediaCreate' => $user->can('media.create'),
                'settingsManage' => $user->can('settings.manage'),
            ],
        ]);
    }

    public function updatePreferences(Request $request): RedirectResponse
    {
        $user = $request->user();
        $availableWidgets = $this->availableWidgets($user);

        $validated = $request->validate([
            'widget_order' => ['present', 'array', 'size:'.count($availableWidgets)],
            'widget_order.*' => ['required', 'string', 'distinct:strict', Rule::in($availableWidgets)],
            'visible_widgets' => ['present', 'array'],
            'visible_widgets.*' => ['required', 'string', 'distinct:strict', Rule::in($availableWidgets)],
        ]);

        $user->dashboardPreference()->updateOrCreate([], [
            'widget_order' => $validated['widget_order'],
            'visible_widgets' => $validated['visible_widgets'],
        ]);

        return back()->with('success', 'Pengaturan dashboard disimpan.');
    }

    /**
     * @return list<string>
     */
    private function availableWidgets(User $user): array
    {
        $canViewEntries = $user->can('entries.view');
        $canViewMedia = $user->can('media.view');
        $canCreateEntries = $user->can('entries.create');
        $canCreateMedia = $user->can('media.create');
        $canManageSettings = $user->can('settings.manage');

        return array_values(array_filter(self::DEFAULT_WIDGETS, fn (string $widget): bool => match ($widget) {
            'entries_total', 'entries_published', 'entries_attention', 'recent_entries' => $canViewEntries,
            'media_total' => $canViewMedia,
            'quick_actions' => $canCreateEntries || $canCreateMedia || $canManageSettings,
            default => false,
        }));
    }
}
