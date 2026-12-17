<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Support\SeoAnalyzer;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class SeoController extends Controller
{
    public function analyze(Request $request, SeoAnalyzer $analyzer): JsonResponse
    {
        $user = $request->user();

        abort_unless(
            $user?->can('entries.create') || $user?->can('entries.update') || $user?->can('settings.manage'),
            403,
        );

        $validated = $request->validate([
            'title' => ['nullable', 'string', 'max:255'],
            'slug' => ['nullable', 'string', 'max:255'],
            'excerpt' => ['nullable', 'string'],
            'content' => ['nullable'],
            'focus_keyword' => ['nullable', 'string', 'max:120'],
            'meta_title' => ['nullable', 'string', 'max:255'],
            'meta_description' => ['nullable', 'string', 'max:500'],
            'og_image' => ['nullable', 'string', 'max:255'],
        ]);

        return response()->json($analyzer->analyze($validated));
    }
}
