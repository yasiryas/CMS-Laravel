<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Http\Controllers\InstallController;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureCmsInstalled
{
    public function handle(Request $request, Closure $next): Response
    {
        if (app()->runningUnitTests() || InstallController::isInstalled() || $request->is('install', 'install/*', 'up')) {
            return $next($request);
        }

        return redirect()->route('install.show');
    }
}
