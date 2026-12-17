<?php

declare(strict_types=1);

use App\Support\Install\EnvironmentFile;
use Illuminate\Support\Facades\File;

function makeEnvironmentFile(): array
{
    $directory = storage_path('framework/testing/install-'.uniqid());
    mkdir($directory, 0777, true);
    file_put_contents($directory.'/.env.example', "APP_NAME=\"CMS Laravel\"\nAPP_KEY=\nDB_PASSWORD=\n");
    $file = new EnvironmentFile($directory.'/.env', $directory.'/.env.example', $directory.'/backups');

    return [$file, $directory];
}

afterEach(function (): void {
    foreach (glob(storage_path('framework/testing'), GLOB_ONLYDIR) ?: [] as $path) {
        if (str_starts_with(basename($path), 'install-')) {
            File::deleteDirectory($path);
        }
    }
});

test('ensure exists copies env example', function (): void {
    [$file, $directory] = makeEnvironmentFile();

    $file->ensureExists();

    expect(file_get_contents($directory.'/.env'))->toBe(file_get_contents($directory.'/.env.example'));
});

test('set replaces existing keys, appends new keys, and preserves comments', function (): void {
    [$file, $directory] = makeEnvironmentFile();
    $file->ensureExists();
    file_put_contents($directory.'/.env', "# komentar\nAPP_NAME=\"CMS Laravel\"\nAPP_KEY=\n");

    $file->set(['APP_NAME' => 'Situs Saya', 'APP_KEY' => 'base64:abc', 'DB_PASSWORD' => 'p@ss #1']);

    $content = file_get_contents($directory.'/.env');

    expect($content)->toContain("# komentar\n")
        ->toContain('APP_NAME="Situs Saya"')
        ->toContain('APP_KEY=base64:abc')
        ->toContain('DB_PASSWORD="p@ss #1"')
        ->not->toContain('APP_PASSWORD');
});

test('set writes empty values without quotes', function (): void {
    [$file, $directory] = makeEnvironmentFile();
    $file->ensureExists();

    $file->set(['DB_PASSWORD' => '']);

    expect(file_get_contents($directory.'/.env'))->toContain("DB_PASSWORD=\n");
});

test('set creates a backup and get reads the stored value', function (): void {
    [$file, $directory] = makeEnvironmentFile();
    $file->ensureExists();

    $file->set(['APP_NAME' => 'Situs Saya']);

    expect(glob($directory.'/backups/*.bak'))->toHaveCount(1)
        ->and($file->get('APP_NAME'))->toBe('Situs Saya');
});

test('generate app key writes a valid base64 key', function (): void {
    [$file] = makeEnvironmentFile();
    $file->ensureExists();

    $key = $file->generateAppKey();

    expect($key)->toStartWith('base64:')
        ->and(strlen((string) base64_decode(substr($key, 7), true)))->toBe(32)
        ->and($file->get('APP_KEY'))->toBe($key)
        ->and($file->appKeyIsMissing())->toBeFalse();
});
