<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Enums\EntryStatus;
use App\Http\Controllers\Controller;
use App\Models\Entry;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class EntryController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $type = $request->string('filter.type')->toString();
        $query = Entry::query()
            ->with(['author:id,name', 'contentType:id,name,handle', 'terms:id,name,slug'])
            ->whereHas('contentType')
            ->published()
            ->when($type !== '', fn ($q) => $q->whereHas('contentType', fn ($cq) => $cq->where('handle', $type)))
            ->latest('published_at');

        $entries = $query->paginate(15);

        return response()->json([
            'data' => $entries->getCollection()->map(fn (Entry $entry): array => $this->resource($entry))->values(),
            'links' => [
                'self' => $request->fullUrl(),
                'next' => $entries->nextPageUrl(),
                'prev' => $entries->previousPageUrl(),
            ],
            'meta' => [
                'total' => $entries->total(),
                'current_page' => $entries->currentPage(),
                'last_page' => $entries->lastPage(),
            ],
        ]);
    }

    public function show(string $slug): JsonResponse
    {
        $entry = Entry::query()
            ->with(['author:id,name', 'contentType:id,name,handle', 'terms:id,name,slug'])
            ->published()
            ->where('slug', $slug)
            ->firstOrFail();

        return response()->json(['data' => $this->resource($entry)]);
    }

    public function store(Request $request): JsonResponse
    {
        $this->authorize('create', Entry::class);

        $validated = $this->rules($request);
        $validated['author_id'] = $request->user()->id;
        $validated['slug'] = $validated['slug'] ?: Str::slug($validated['title']);
        $entry = Entry::query()->create($validated);

        return response()->json(['data' => $this->resource($entry->load(['author:id,name', 'contentType:id,name,handle', 'terms:id,name,slug']))], 201);
    }

    public function update(Request $request, Entry $entry): JsonResponse
    {
        $this->authorize('update', $entry);

        $validated = $this->rules($request, $entry);
        $validated['slug'] = $validated['slug'] ?: Str::slug($validated['title']);
        $entry->update($validated);

        return response()->json(['data' => $this->resource($entry->load(['author:id,name', 'contentType:id,name,handle', 'terms:id,name,slug']))]);
    }

    public function destroy(Entry $entry): JsonResponse
    {
        $this->authorize('delete', $entry);
        $entry->delete();

        return response()->json([], 204);
    }

    /**
     * @return array<string, mixed>
     */
    private function rules(Request $request, ?Entry $entry = null): array
    {
        $validated = $request->validate([
            'content_type_id' => ['required', 'integer', 'exists:content_types,id'],
            'title' => ['required', 'string', 'max:255'],
            'slug' => ['nullable', 'string', 'max:255'],
            'excerpt' => ['nullable', 'string'],
            'content' => ['nullable', 'array'],
            'status' => ['required', 'string'],
            'published_at' => ['nullable', 'date'],
            'meta_title' => ['nullable', 'string', 'max:255'],
            'meta_description' => ['nullable', 'string', 'max:500'],
        ]);

        $status = EntryStatus::from($validated['status']);
        $validated['status'] = $status;
        $validated['slug'] = $validated['slug'] ?? null;
        if ($status === EntryStatus::Published && blank($validated['published_at'] ?? null)) {
            $validated['published_at'] = now();
        }

        return $validated;
    }

    /**
     * @return array<string, mixed>
     */
    private function resource(Entry $entry): array
    {
        return [
            'type' => 'entries',
            'id' => (string) $entry->id,
            'attributes' => [
                'title' => $entry->title,
                'slug' => $entry->slug,
                'excerpt' => $entry->excerpt,
                'content' => $entry->content,
                'status' => $entry->status->value,
                'published_at' => $entry->published_at?->toIso8601String(),
                'meta_title' => $entry->meta_title,
                'meta_description' => $entry->meta_description,
                'created_at' => $entry->created_at?->toIso8601String(),
                'updated_at' => $entry->updated_at?->toIso8601String(),
            ],
            'relationships' => [
                'author' => ['data' => $entry->author ? ['type' => 'users', 'id' => (string) $entry->author->id, 'name' => $entry->author->name] : null],
                'content_type' => ['data' => $entry->contentType ? ['type' => 'content-types', 'id' => (string) $entry->contentType->id, 'handle' => $entry->contentType->handle] : null],
                'terms' => ['data' => $entry->terms->map(fn ($term): array => ['type' => 'terms', 'id' => (string) $term->id, 'name' => $term->name])->values()],
            ],
        ];
    }
}
