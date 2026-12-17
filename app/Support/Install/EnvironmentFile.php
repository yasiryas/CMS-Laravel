<?php

declare(strict_types=1);

namespace App\Support\Install;

use Illuminate\Support\Facades\File;

class EnvironmentFile
{
    public function __construct(
        private readonly string $path,
        private readonly string $examplePath,
        private readonly string $backupDirectory,
    ) {}

    public function ensureExists(): void
    {
        if (file_exists($this->path)) {
            return;
        }

        $directory = dirname($this->path);

        if (! is_dir($directory)) {
            mkdir($directory, 0777, true);
        }

        if (file_exists($this->examplePath)) {
            File::copy($this->examplePath, $this->path);
        } else {
            file_put_contents($this->path, '');
        }
    }

    public function appKeyIsMissing(): bool
    {
        $key = $this->get('APP_KEY');

        return $key === null || trim($key) === '';
    }

    public function generateAppKey(): string
    {
        $key = 'base64:'.base64_encode(random_bytes(32));
        $this->set(['APP_KEY' => $key]);

        return $key;
    }

    /**
     * @param  array<string, string|null>  $values
     */
    public function set(array $values): void
    {
        $this->ensureExists();
        $this->backup();

        $content = (string) file_get_contents($this->path);

        foreach ($values as $key => $value) {
            $formatted = $this->format((string) ($value ?? ''));
            $pattern = '/^#?\s*'.preg_quote($key, '/').'\s*=.*$/m';
            $count = 0;

            $content = (string) preg_replace_callback(
                $pattern,
                static fn (): string => $key.'='.$formatted,
                $content,
                1,
                $count,
            );

            if ($count === 0) {
                $content = rtrim($content, "\r\n")."\n".$key.'='.$formatted."\n";
            }
        }

        file_put_contents($this->path, $content);

        if (DIRECTORY_SEPARATOR !== '\\') {
            @chmod($this->path, 0600);
        }
    }

    public function get(string $key): ?string
    {
        if (! file_exists($this->path)) {
            return null;
        }

        $content = (string) file_get_contents($this->path);

        if (preg_match('/^'.preg_quote($key, '/').'=(.*)$/m', $content, $matches) !== 1) {
            return null;
        }

        $value = trim($matches[1]);

        if (strlen($value) >= 2 && $value[0] === '"' && $value[-1] === '"') {
            $value = str_replace(['\\"', '\\\\'], ['"', '\\'], substr($value, 1, -1));
        }

        return $value;
    }

    public function path(): string
    {
        return $this->path;
    }

    private function format(string $value): string
    {
        if ($value === '') {
            return '';
        }

        if (preg_match('/^[A-Za-z0-9_\-.\/:\@]+$/', $value) === 1) {
            return $value;
        }

        return '"'.str_replace(['\\', '"'], ['\\\\', '\\"'], $value).'"';
    }

    private function backup(): void
    {
        if (! file_exists($this->path)) {
            return;
        }

        if (! is_dir($this->backupDirectory)) {
            mkdir($this->backupDirectory, 0777, true);
        }

        File::copy(
            $this->path,
            $this->backupDirectory.'/'.date('Ymd-His').'-'.uniqid().'.bak',
        );
    }
}
