<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Support\Install\InstallationStatus;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureCmsInstalled
{
    public function __construct(private readonly InstallationStatus $status) {}

    public function handle(Request $request, Closure $next): Response
    {
        if (app()->runningUnitTests() || $this->status->isInstalled() || $request->is('install', 'install/*', 'up')) {
            return $next($request);
        }

        return redirect()->route('install.show');
    }
}
