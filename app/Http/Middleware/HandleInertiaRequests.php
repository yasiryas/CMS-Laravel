<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Models\ContentType;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;
use Inertia\Middleware;

class HandleInertiaRequests extends Middleware
{
    /**
     * The root template that's loaded on the first page visit.
     *
     * @see https://inertiajs.com/server-side-setup#root-template
     */
    protected $rootView = 'app';

    /**
     * Determines the current asset version.
     *
     * @see https://inertiajs.com/asset-versioning
     */
    public function version(Request $request): ?string
    {
        return parent::version($request);
    }

    /**
     * Define the props that are shared by default.
     *
     * @see https://inertiajs.com/shared-data
     *
     * @return array<string, mixed>
     */
    public function share(Request $request): array
    {
        $user = $request->user();

        $contentTypes = [];

        try {
            if (Schema::hasTable('content_types')) {
                $contentTypes = ContentType::query()
                    ->orderBy('name')
                    ->get(['id', 'handle', 'name'])
                    ->map(fn (ContentType $contentType): array => [
                        'id' => $contentType->id,
                        'handle' => $contentType->handle,
                        'name' => $contentType->name,
                    ])->values()->all();
            }
        } catch (\Throwable) {
            $contentTypes = [];
        }

        return [
            ...parent::share($request),
            'auth' => [
                'user' => $user ? [
                    'id' => $user->id,
                    'name' => $user->name,
                    'email' => $user->email,
                    'permissions' => $user->getAllPermissions()->pluck('name')->values(),
                    'roles' => $user->getRoleNames()->values(),
                ] : null,
            ],
            'flash' => [
                'success' => $request->session()->get('success'),
                'error' => $request->session()->get('error'),
                'status' => $request->session()->get('status'),
            ],
            'appName' => config('app.name'),
            'contentTypes' => $contentTypes,
        ];
    }
}
