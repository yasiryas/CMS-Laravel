<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\ShortLink;
use Illuminate\Http\RedirectResponse;

class ShortLinkRedirectController extends Controller
{
    public function __invoke(string $code): RedirectResponse
    {
        $shortLink = ShortLink::query()
            ->where('code', $code)
            ->where('is_active', true)
            ->firstOrFail();

        $shortLink->increment('clicks');
        $shortLink->forceFill(['last_clicked_at' => now()])->saveQuietly();

        return redirect()->away($shortLink->destination_url, 302);
    }
}
