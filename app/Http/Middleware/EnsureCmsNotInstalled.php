<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Http\Controllers\InstallController;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureCmsNotInstalled
{
    public function handle(Request $request, Closure $next): Response
    {
        if (app()->runningUnitTests() || ! InstallController::isInstalled()) {
            return $next($request);
        }

        return abort(403, 'CMS sudah terinstal. Instalasi tidak dapat dijalankan ulang.');
    }
}
