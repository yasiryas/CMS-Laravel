<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Support\Install\InstallationStatus;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureCmsNotInstalled
{
    public function __construct(private readonly InstallationStatus $status) {}

    public function handle(Request $request, Closure $next): Response
    {
        if ($this->status->isInstalled()) {
            return redirect()->route('home');
        }

        return $next($request);
    }
}
