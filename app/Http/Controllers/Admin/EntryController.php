<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Enums\EntryStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreEntryRequest;
use App\Http\Requests\Admin\UpdateEntryRequest;
use App\Models\ContentType;
use App\Models\Entry;
use App\Models\EntryRevision;
use App\Models\Media;
use App\Models\Term;
use App\Support\ActivityLogger;
use App\Support\ContentLayout;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response as HttpResponse;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;

class EntryController extends Controller
{
    private const PARAGRAPH_SPLIT_REGEX = '/\R{2,}/';

    public function index(): Response
    {
        $this->authorize('viewAny', Entry::class);

        $type = request()->string('type')->toString();

        return Inertia::render('admin/entries/index', [
            'entries' => Entry::query()
                ->with(['author:id,name', 'contentType:id,name,handle'])
                ->when($type !== '', fn ($query) => $query->whereHas('contentType', fn ($q) => $q->where('handle', $type)))
                ->latest()
                ->paginate(10)
                ->through(fn (Entry $entry): array => [
                    'id' => $entry->id,
                    'title' => $entry->title,
                    'slug' => $entry->slug,
                    'status' => $entry->status->value,
                    'status_label' => $entry->status->label(),
                    'type' => $entry->contentType?->name,
                    'type_handle' => $entry->contentType?->handle,
                    'author' => $entry->author?->name,
                    'updated_at' => $entry->updated_at?->toDateTimeString(),
                ]),
            'filters' => ['type' => $type],
            'contentTypes' => ContentType::query()->orderBy('name')->get(['id', 'name', 'handle']),
        ]);
    }

    public function trash(): Response
    {
        $this->authorize('viewAny', Entry::class);

        return Inertia::render('admin/entries/trash', [
            'entries' => Entry::onlyTrashed()
                ->with(['author:id,name', 'contentType:id,name,handle'])
                ->latest('deleted_at')
                ->paginate(10)
                ->through(fn (Entry $entry): array => [
                    'id' => $entry->id,
                    'title' => $entry->title,
                    'type' => $entry->contentType?->name,
                    'author' => $entry->author?->name,
                    'deleted_at' => $entry->deleted_at?->toDateTimeString(),
                ]),
        ]);
    }

    public function create(): Response
    {
        $this->authorize('create', Entry::class);

        return Inertia::render('admin/entries/form', [
            'entry' => null,
            'contentTypes' => ContentType::query()->orderBy('name')->get(['id', 'name', 'handle']),
            'statuses' => collect(EntryStatus::cases())->map(fn (EntryStatus $status): array => [
                'value' => $status->value,
                'label' => $status->label(),
            ])->values(),
            'terms' => Term::query()->with('taxonomy:id,name')->orderBy('name')->get()->map(fn (Term $term): array => [
                'id' => $term->id,
                'name' => $term->name,
                'taxonomy' => $term->taxonomy?->name,
            ])->values(),
            'media' => $this->mediaLibrary(),
        ]);
    }

    public function loadMedia(Request $request): JsonResponse
    {
        $page = (int) $request->integer('page', 1);
        $search = $request->string('search')->toString();

        return response()->json($this->mediaLibrary($page, $search ?: null));
    }

    public function store(StoreEntryRequest $request): RedirectResponse
    {
        $data = $this->payload($request->validated());
        $data['author_id'] = $request->user()->id;

        $entry = Entry::query()->create($data);
        $entry->terms()->sync($request->input('term_ids', []));
        $this->storeRevision($entry, $request->user()->id, 'Dibuat');
        ActivityLogger::log('created', 'Entry dibuat: '.$entry->title, $entry, ['status' => $entry->status->value]);
        $this->bustPageCache();

        return redirect()->route('admin.entries.index', ['type' => $entry->contentType?->handle])
            ->with('success', 'Konten dibuat.');
    }

    public function edit(Entry $entry): Response
    {
        $this->authorize('update', $entry);
        $entry->load(['terms:id', 'contentType:id,name,handle', 'revisions.user:id,name']);
        $contentTypeHandle = $entry->contentType?->handle;
        $isBuilderEntry = in_array($contentTypeHandle, ['post', 'page'], true);

        return Inertia::render('admin/entries/form', [
            'entry' => [
                'id' => $entry->id,
                'content_type_id' => $entry->content_type_id,
                'type_handle' => $contentTypeHandle,
                'title' => $entry->title,
                'slug' => $entry->slug,
                'excerpt' => $entry->excerpt,
                'content' => $isBuilderEntry
                    ? ($contentTypeHandle === 'page' && $entry->slug === 'home'
                        ? ContentLayout::homepage($entry->content)
                        : ContentLayout::normalize($entry->content))
                    : $entry->content,
                'status' => $entry->status->value,
                'published_at' => $entry->published_at?->format('Y-m-d\TH:i'),
                'scheduled_at' => $entry->scheduled_at?->format('Y-m-d\TH:i'),
                'focus_keyword' => $entry->focus_keyword,
                'meta_title' => $entry->meta_title,
                'meta_description' => $entry->meta_description,
                'canonical_url' => $entry->canonical_url,
                'og_image' => $entry->og_image,
                'og_title' => $entry->og_title,
                'og_description' => $entry->og_description,
                'twitter_title' => $entry->twitter_title,
                'twitter_description' => $entry->twitter_description,
                'twitter_image' => $entry->twitter_image,
                'schema_type' => $entry->schema_type,
                'breadcrumb_title' => $entry->breadcrumb_title,
                'cornerstone' => (bool) $entry->cornerstone,
                'robots_nofollow' => (bool) $entry->robots_nofollow,
                'robots_advanced' => $entry->robots_advanced ?? [],
                'noindex' => $entry->noindex,
                'term_ids' => $entry->terms->pluck('id')->values(),
                'revisions' => $entry->revisions()->latest('created_at')->limit(10)->get()->map(fn (EntryRevision $revision): array => [
                    'id' => $revision->id,
                    'note' => $revision->note,
                    'created_at' => $revision->created_at?->toDateTimeString(),
                    'user' => $revision->user?->name,
                ])->values(),
            ],
            'contentTypes' => ContentType::query()->orderBy('name')->get(['id', 'name', 'handle']),
            'statuses' => collect(EntryStatus::cases())->map(fn (EntryStatus $status): array => [
                'value' => $status->value,
                'label' => $status->label(),
            ])->values(),
            'terms' => Term::query()->with('taxonomy:id,name')->orderBy('name')->get()->map(fn (Term $term): array => [
                'id' => $term->id,
                'name' => $term->name,
                'taxonomy' => $term->taxonomy?->name,
            ])->values(),
            'media' => $this->mediaLibrary(),
        ]);
    }

    public function update(UpdateEntryRequest $request, Entry $entry): RedirectResponse
    {
        $entry->update($this->payload($request->validated(), $entry));
        $entry->terms()->sync($request->input('term_ids', []));
        $this->storeRevision($entry, $request->user()->id, 'Diperbarui');
        ActivityLogger::log('updated', 'Entry diperbarui: '.$entry->title, $entry, ['status' => $entry->status->value]);
        $this->bustPageCache();

        return redirect()->route('admin.entries.index', ['type' => $entry->contentType?->handle])
            ->with('success', 'Konten diperbarui.');
    }

    public function autosave(UpdateEntryRequest $request, Entry $entry): HttpResponse
    {
        $entry->update($this->payload($request->validated(), $entry));
        $entry->terms()->sync($request->input('term_ids', []));

        return response()->noContent();
    }

    public function destroy(Entry $entry): RedirectResponse
    {
        $this->authorize('delete', $entry);
        $type = $entry->contentType?->handle;
        ActivityLogger::log('trashed', 'Entry dipindahkan ke trash: '.$entry->title, $entry);
        $entry->delete();
        $this->bustPageCache();

        return redirect()->route('admin.entries.index', ['type' => $type])->with('success', 'Konten dipindah ke tempat sampah.');
    }

    public function restore(Entry $entry): RedirectResponse
    {
        $this->authorize('update', $entry);
        $entry->restore();
        ActivityLogger::log('restored', 'Entry dipulihkan: '.$entry->title, $entry);
        $this->bustPageCache();

        return redirect()->route('admin.entries.trash')->with('success', 'Konten dipulihkan.');
    }

    public function forceDelete(Entry $entry): RedirectResponse
    {
        $this->authorize('delete', $entry);
        ActivityLogger::log('deleted', 'Entry dihapus permanen: '.$entry->title, $entry, ['id' => $entry->id]);
        $entry->forceDelete();
        $this->bustPageCache();

        return redirect()->route('admin.entries.trash')->with('success', 'Konten dihapus permanen.');
    }

    public function restoreRevision(Entry $entry, EntryRevision $revision): RedirectResponse
    {
        $this->authorize('update', $entry);

        if ($revision->entry_id !== $entry->id) {
            abort(404);
        }

        $snapshot = $revision->snapshot ?? [];
        $entry->update([
            'title' => $snapshot['title'] ?? $entry->title,
            'slug' => $snapshot['slug'] ?? $entry->slug,
            'excerpt' => $snapshot['excerpt'] ?? $entry->excerpt,
            'content' => $snapshot['content'] ?? $entry->content,
            'status' => $snapshot['status'] ?? $entry->status->value,
        ]);

        $this->storeRevision($entry, request()->user()?->id, 'Restore revisi #'.$revision->id);
        ActivityLogger::log('revision_restored', 'Revisi dipulihkan: '.$entry->title, $entry, ['revision_id' => $revision->id]);
        $this->bustPageCache();

        return back()->with('success', 'Revisi dipulihkan.');
    }

    /**
     * @param  array<string, mixed>  $validated
     * @return array<string, mixed>
     */
    private function payload(array $validated, ?Entry $entry = null): array
    {
        $status = EntryStatus::from($validated['status']);
        $slug = filled($validated['slug'] ?? null) ? Str::slug((string) $validated['slug']) : Str::slug((string) $validated['title']);
        $content = $validated['content'] ?? $entry?->content;

        $contentText = (string) ($validated['content_text'] ?? '');
        if (blank($content) && $contentText !== '') {
            $content = [
                'type' => 'doc',
                'content' => collect(preg_split(self::PARAGRAPH_SPLIT_REGEX, trim($contentText)) ?: [])
                    ->filter()
                    ->map(fn (string $paragraph): array => [
                        'type' => 'paragraph',
                        'content' => [['type' => 'text', 'text' => trim($paragraph)]],
                    ])->values()->all(),
            ];
        }

        $publishedAt = $validated['published_at'] ?? null;
        if ($status === EntryStatus::Published && blank($publishedAt)) {
            $publishedAt = now();
        }

        return [
            'content_type_id' => $validated['content_type_id'],
            'title' => $validated['title'],
            'slug' => $slug,
            'excerpt' => $validated['excerpt'] ?? null,
            'focus_keyword' => $validated['focus_keyword'] ?? null,
            'content' => $content,
            'status' => $status,
            'published_at' => $publishedAt,
            'scheduled_at' => $validated['scheduled_at'] ?? null,
            'meta_title' => $validated['meta_title'] ?? null,
            'meta_description' => $validated['meta_description'] ?? null,
            'canonical_url' => $validated['canonical_url'] ?? null,
            'og_image' => $validated['og_image'] ?? null,
            'og_title' => $validated['og_title'] ?? null,
            'og_description' => $validated['og_description'] ?? null,
            'twitter_title' => $validated['twitter_title'] ?? null,
            'twitter_description' => $validated['twitter_description'] ?? null,
            'twitter_image' => $validated['twitter_image'] ?? null,
            'schema_type' => $validated['schema_type'] ?? null,
            'breadcrumb_title' => $validated['breadcrumb_title'] ?? null,
            'cornerstone' => (bool) ($validated['cornerstone'] ?? false),
            'robots_nofollow' => (bool) ($validated['robots_nofollow'] ?? false),
            'robots_advanced' => collect($validated['robots_advanced'] ?? [])
                ->only(['noarchive', 'nosnippet', 'noimageindex'])
                ->map(fn (mixed $value): bool => (bool) $value)
                ->filter()
                ->all() ?: null,
            'noindex' => (bool) ($validated['noindex'] ?? false),
        ];
    }

    /**
     * @return array{media: array<int, array<string, mixed>>, current_page: int, last_page: int, total: int}
     */
    private function mediaLibrary(int $page = 1, ?string $search = null): array
    {
        $perPage = 24;
        $query = Media::query()->latest();

        if ($search !== null && $search !== '') {
            $query->where(function ($q) use ($search): void {
                $q->where('original_name', 'like', "%{$search}%")
                    ->orWhere('folder', 'like', "%{$search}%");
            });
        }

        $paginator = $query->paginate($perPage, ['*'], 'page', $page);

        return [
            'media' => $paginator->getCollection()->map(fn (Media $media): array => [
                'id' => $media->id,
                'url' => $media->url,
                'name' => $media->original_name,
                'mime_type' => $media->mime_type,
            ])->values()->all(),
            'current_page' => $paginator->currentPage(),
            'last_page' => $paginator->lastPage(),
            'total' => $paginator->total(),
        ];
    }

    private function storeRevision(Entry $entry, ?int $userId, string $note): void
    {
        EntryRevision::query()->create([
            'entry_id' => $entry->id,
            'user_id' => $userId,
            'snapshot' => [
                'title' => $entry->title,
                'slug' => $entry->slug,
                'excerpt' => $entry->excerpt,
                'content' => $entry->content,
                'status' => $entry->status->value,
            ],
            'note' => $note,
            'created_at' => now(),
        ]);
    }

    private function bustPageCache(): void
    {
        Cache::forever('cms.page_cache_version', ((int) Cache::get('cms.page_cache_version', 1)) + 1);
        Cache::forget('sitemap.xml');
    }
}
