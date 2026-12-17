<?php

declare(strict_types=1);

use App\Support\Install\EnvironmentFile;
use App\Support\Install\InstallerBootstrapper;

test('bootstrap creates env, app key, and forces install-safe drivers', function (): void {
    config(['app.key' => '']);

    $directory = storage_path('framework/testing/install-'.uniqid());
    mkdir($directory, 0777, true);
    file_put_contents($directory.'/.env.example', "APP_NAME=\"CMS Laravel\"\nAPP_KEY=\n");
    $environment = new EnvironmentFile($directory.'/.env', $directory.'/.env.example', $directory.'/backups');

    (new InstallerBootstrapper($environment))->prepare();

    expect(file_exists($directory.'/.env'))->toBeTrue()
        ->and($environment->appKeyIsMissing())->toBeFalse()
        ->and(config('app.key'))->toStartWith('base64:')
        ->and(config('session.driver'))->toBe('file')
        ->and(config('cache.default'))->toBe('file')
        ->and(config('queue.default'))->toBe('sync');
});
