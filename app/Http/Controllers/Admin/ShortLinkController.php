<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreShortLinkRequest;
use App\Http\Requests\Admin\UpdateShortLinkRequest;
use App\Models\ShortLink;
use App\Support\ActivityLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;

class ShortLinkController extends Controller
{
    public function index(): Response
    {
        $this->authorize('viewAny', ShortLink::class);

        return Inertia::render('admin/short-links/index', [
            'shortLinks' => ShortLink::query()
                ->latest()
                ->paginate(20)
                ->through(fn (ShortLink $shortLink): array => [
                    'id' => $shortLink->id,
                    'title' => $shortLink->title,
                    'code' => $shortLink->code,
                    'destination_url' => $shortLink->destination_url,
                    'short_url' => $shortLink->shortUrl(),
                    'clicks' => $shortLink->clicks,
                    'is_active' => $shortLink->is_active,
                    'last_clicked_at' => $shortLink->last_clicked_at?->toDateTimeString(),
                    'created_at' => $shortLink->created_at?->toDateTimeString(),
                ]),
        ]);
    }

    public function store(StoreShortLinkRequest $request): RedirectResponse
    {
        $shortLink = ShortLink::query()->create([
            'code' => $this->resolveCode($request->validated('code')),
            'title' => $request->validated('title'),
            'destination_url' => $request->validated('destination_url'),
            'is_active' => $request->boolean('is_active', true),
            'created_by' => $request->user()?->id,
        ]);

        ActivityLogger::log('created', 'Shortlink dibuat: '.$shortLink->code, $shortLink);

        return back()->with('success', 'Shortlink dibuat.');
    }

    public function update(UpdateShortLinkRequest $request, ShortLink $shortLink): RedirectResponse
    {
        $shortLink->update([
            'code' => $request->validated('code'),
            'title' => $request->validated('title'),
            'destination_url' => $request->validated('destination_url'),
            'is_active' => $request->boolean('is_active'),
        ]);

        ActivityLogger::log('updated', 'Shortlink diperbarui: '.$shortLink->code, $shortLink);

        return back()->with('success', 'Shortlink diperbarui.');
    }

    public function destroy(ShortLink $shortLink): RedirectResponse
    {
        $this->authorize('delete', $shortLink);
        ActivityLogger::log('deleted', 'Shortlink dihapus: '.$shortLink->code, $shortLink, ['id' => $shortLink->id]);
        $shortLink->delete();

        return back()->with('success', 'Shortlink dihapus.');
    }

    private function resolveCode(?string $code): string
    {
        $code = is_string($code) && $code !== '' ? $code : Str::lower(Str::random(6));

        while (ShortLink::query()->where('code', $code)->exists()) {
            $code = Str::lower(Str::random(6));
        }

        return $code;
    }
}
