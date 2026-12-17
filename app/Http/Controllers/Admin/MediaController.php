<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Jobs\GenerateMediaConversion;
use App\Models\Media;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;

class MediaController extends Controller
{
    private const MAX_FILE_SIZE_KB = 20480;

    /**
     * @var list<string>
     */
    private const ALLOWED_MIMES = ['jpg', 'jpeg', 'png', 'gif', 'webp', 'svg', 'pdf', 'mp4', 'webm'];

    public function index(Request $request): Response
    {
        $this->authorize('viewAny', Media::class);

        $folder = $request->string('folder')->toString();

        return Inertia::render('admin/media/index', [
            'media' => Media::query()
                ->with('uploader:id,name')
                ->when($folder !== '', fn ($query) => $query->where('folder', $folder))
                ->latest()
                ->paginate(24)
                ->withQueryString()
                ->through(fn (Media $item): array => $this->toArray($item)),
            'folders' => Media::query()->distinct()->orderBy('folder')->pluck('folder')->filter()->values(),
            'filters' => ['folder' => $folder],
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $this->authorize('create', Media::class);

        $validated = $request->validate([
            'file' => ['required', 'file', 'max:'.self::MAX_FILE_SIZE_KB, 'mimes:'.implode(',', self::ALLOWED_MIMES)],
            'folder' => ['nullable', 'string', 'max:120'],
            'alt' => ['nullable', 'string', 'max:255'],
            'caption' => ['nullable', 'string', 'max:255'],
        ]);

        $file = $validated['file'];
        $folder = trim((string) ($validated['folder'] ?? ''), '/');
        $filename = Str::uuid()->toString().'.'.strtolower($file->getClientOriginalExtension());
        $path = $file->storeAs($folder !== '' ? 'media/'.$folder : 'media', $filename, 'public');

        $media = Media::query()->create([
            'user_id' => $request->user()->id,
            'folder' => $folder,
            'disk' => 'public',
            'path' => $path,
            'filename' => $filename,
            'original_name' => $file->getClientOriginalName(),
            'mime_type' => $file->getMimeType() ?? $file->getClientMimeType(),
            'size' => $file->getSize() ?: 0,
            'alt' => $validated['alt'] ?? null,
            'caption' => $validated['caption'] ?? null,
        ]);

        GenerateMediaConversion::dispatch($media->id);

        return back()->with('success', 'Media diunggah.');
    }

    public function destroy(Media $media): RedirectResponse
    {
        $this->authorize('delete', $media);

        Storage::disk($media->disk)->delete([$media->path]);
        $media->delete();

        return back()->with('success', 'Media dihapus.');
    }

    /**
     * @return array<string, mixed>
     */
    private function toArray(Media $media): array
    {
        return [
            'id' => $media->id,
            'url' => $media->url,
            'original_name' => $media->original_name,
            'mime_type' => $media->mime_type,
            'folder' => $media->folder,
            'size' => $media->size,
            'alt' => $media->alt,
            'uploader' => $media->uploader?->name,
            'created_at' => $media->created_at?->toDateTimeString(),
        ];
    }
}
