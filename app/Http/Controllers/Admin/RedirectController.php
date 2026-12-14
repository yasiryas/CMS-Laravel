<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Redirect;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class RedirectController extends Controller
{
    public function index(): Response
    {
        $this->authorizeManage();

        return Inertia::render('admin/redirects/index', [
            'redirects' => Redirect::query()->latest()->paginate(20)->through(fn (Redirect $redirect): array => [
                'id' => $redirect->id,
                'from_path' => $redirect->from_path,
                'to_path' => $redirect->to_path,
                'status_code' => $redirect->status_code,
                'hits' => $redirect->hits,
                'is_active' => $redirect->is_active,
            ]),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $this->authorizeManage();
        Redirect::query()->create($this->rules($request));

        return back()->with('success', 'Redirect dibuat.');
    }

    public function update(Request $request, Redirect $redirect): RedirectResponse
    {
        $this->authorizeManage();
        $redirect->update($this->rules($request, $redirect->id));

        return back()->with('success', 'Redirect diperbarui.');
    }

    public function destroy(Redirect $redirect): RedirectResponse
    {
        $this->authorizeManage();
        $redirect->delete();

        return back()->with('success', 'Redirect dihapus.');
    }

    /**
     * @return array<string, mixed>
     */
    private function rules(Request $request, ?int $ignoreId = null): array
    {
        $validated = $request->validate([
            'from_path' => ['required', 'string', 'max:255', 'unique:redirects,from_path'.($ignoreId ? ','.$ignoreId : '')],
            'to_path' => ['required', 'string', 'max:255'],
            'status_code' => ['required', 'integer', 'in:301,302'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $validated['from_path'] = '/'.ltrim(trim($validated['from_path']), '/');
        $validated['to_path'] = str_starts_with($validated['to_path'], 'http') ? $validated['to_path'] : '/'.ltrim(trim($validated['to_path']), '/');
        $validated['is_active'] = (bool) ($validated['is_active'] ?? true);

        if ($validated['from_path'] === $validated['to_path']) {
            abort(422, 'Path asal dan tujuan tidak boleh sama.');
        }

        return $validated;
    }

    private function authorizeManage(): void
    {
        abort_unless(request()->user()?->can('settings.manage'), 403);
    }
}
