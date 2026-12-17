<?php

declare(strict_types=1);

namespace App\Support\Install;

class InstallLock
{
    public function __construct(private readonly string $path) {}

    public function exists(): bool
    {
        return file_exists($this->path);
    }

    public function write(): void
    {
        $directory = dirname($this->path);

        if (! is_dir($directory)) {
            mkdir($directory, 0777, true);
        }

        file_put_contents($this->path, now()->toIso8601String());
    }

    public function path(): string
    {
        return $this->path;
    }
}
