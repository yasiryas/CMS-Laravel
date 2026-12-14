<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\File;
use Symfony\Component\HttpFoundation\Response;

class CachePublicPages
{
    public function handle(Request $request, Closure $next): Response
    {
        if (! $this->shouldCache($request)) {
            return $next($request);
        }

        $version = (int) Cache::get('cms.page_cache_version', 1);
        $key = 'cms.page.'.$version.'.'.$this->viewVersion().'.'.sha1($request->fullUrl());

        $cached = Cache::get($key);
        if (is_array($cached) && isset($cached['body'])) {
            return response($cached['body'], 200, $cached['headers'] ?? []);
        }

        $response = $next($request);

        if ($response->isSuccessful() && ! $response->headers->has('Set-Cookie')) {
            $contentType = (string) $response->headers->get('Content-Type', 'text/html; charset=UTF-8');

            if (str_contains($contentType, 'text/html')) {
                $body = $response->getContent();

                if (is_string($body) && mb_check_encoding($body, 'UTF-8')) {
                    Cache::put($key, [
                        'body' => $body,
                        'headers' => ['Content-Type' => $contentType],
                    ], now()->addMinutes(10));
                }
            }
        }

        return $response;
    }

    private function shouldCache(Request $request): bool
    {
        return $request->isMethod('GET')
            && ! $request->user()
            && ! $request->is('admin*', 'dashboard', 'login', 'logout', 'up', 'api/*', 'install*');
    }

    private function viewVersion(): string
    {
        $files = File::allFiles(resource_path('views'));
        $signature = collect($files)
            ->sortBy(fn ($file): string => $file->getRelativePathname())
            ->map(fn ($file): string => $file->getRelativePathname().':'.hash_file('sha256', $file->getPathname()))
            ->implode('|');

        $manifest = public_path('build/manifest.json');
        if (File::exists($manifest)) {
            $signature .= '|'.hash_file('sha256', $manifest);
        }

        return substr(hash('sha256', $signature), 0, 16);
    }
}
