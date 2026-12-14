<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Entry;
use App\Models\Taxonomy;
use App\Models\Term;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;

class TaxonomyController extends Controller
{
    public function index(): Response
    {
        $this->authorize('viewAny', Entry::class);

        return Inertia::render('admin/taxonomies/index', [
            'taxonomies' => Taxonomy::query()->withCount('terms')->orderBy('name')->get()
                ->map(fn (Taxonomy $taxonomy): array => [
                    'id' => $taxonomy->id,
                    'name' => $taxonomy->name,
                    'handle' => $taxonomy->handle,
                    'hierarchical' => $taxonomy->hierarchical,
                    'terms_count' => $taxonomy->terms_count,
                ]),
            'terms' => Term::query()->with('taxonomy:id,name')->orderBy('name')->get()
                ->map(fn (Term $term): array => [
                    'id' => $term->id,
                    'name' => $term->name,
                    'slug' => $term->slug,
                    'taxonomy' => $term->taxonomy?->name,
                    'taxonomy_id' => $term->taxonomy_id,
                ]),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $this->authorize('create', Entry::class);

        $validated = $request->validate([
            'taxonomy_id' => ['required', 'integer', 'exists:taxonomies,id'],
            'name' => ['required', 'string', 'max:255'],
            'slug' => ['nullable', 'string', 'max:255'],
        ]);

        Term::query()->create([
            'taxonomy_id' => $validated['taxonomy_id'],
            'name' => $validated['name'],
            'slug' => Str::slug($validated['slug'] ?: $validated['name']),
        ]);

        return back()->with('success', 'Term dibuat.');
    }

    public function destroy(Term $term): RedirectResponse
    {
        $this->authorize('delete', Entry::class);
        $term->delete();

        return back()->with('success', 'Term dihapus.');
    }
}
