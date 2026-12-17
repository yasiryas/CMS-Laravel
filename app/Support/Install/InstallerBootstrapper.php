<?php

declare(strict_types=1);

namespace App\Support\Install;

class InstallerBootstrapper
{
    public function __construct(private readonly EnvironmentFile $environment) {}

    public function prepare(): void
    {
        try {
            $this->environment->ensureExists();
        } catch (\Throwable) {
            // Folder tidak writable akan ditampilkan di halaman requirement.
        }

        if ($this->environment->appKeyIsMissing()) {
            try {
                $key = $this->environment->generateAppKey();
            } catch (\Throwable) {
                $key = 'base64:'.base64_encode(random_bytes(32));
            }

            config(['app.key' => $key]);
        }

        config([
            'session.driver' => 'file',
            'cache.default' => 'file',
            'queue.default' => 'sync',
        ]);
    }
}
