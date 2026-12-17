<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Support\Install\InstallationStatus;
use App\Support\Install\InstallerBootstrapper;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class PrepareInstallerEnvironment
{
    public function __construct(
        private readonly InstallerBootstrapper $bootstrapper,
        private readonly InstallationStatus $status,
    ) {}

    public function handle(Request $request, Closure $next): Response
    {
        if (app()->runningUnitTests() || $this->status->isInstalled()) {
            return $next($request);
        }

        $this->bootstrapper->prepare();

        return $next($request);
    }
}
