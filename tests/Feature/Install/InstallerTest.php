<?php

declare(strict_types=1);

use App\Models\Setting;
use App\Models\User;
use App\Support\Install\EnvironmentFile;
use App\Support\Install\InstallationStatus;
use App\Support\Install\Installer;
use App\Support\Install\InstallLock;
use Illuminate\Support\Facades\Schema;

function bindInstallerDependencies(): array
{
    $directory = storage_path('framework/testing/install-'.uniqid());
    mkdir($directory, 0777, true);
    file_put_contents($directory.'/.env.example', "APP_NAME=\"CMS Laravel\"\nAPP_KEY=\n");
    $environment = new EnvironmentFile($directory.'/.env', $directory.'/.env.example', $directory.'/backups');
    $lock = new InstallLock($directory.'/cms_installed');

    app()->instance(EnvironmentFile::class, $environment);
    app()->instance(InstallLock::class, $lock);
    app()->instance(InstallationStatus::class, new InstallationStatus($lock));

    return [$environment, $lock];
}

function installerPayload(array $overrides = []): array
{
    return array_merge([
        'site_name' => 'Situs Uji',
        'tagline' => 'Tagline uji',
        'site_url' => 'http://localhost',
        'timezone' => 'Asia/Jakarta',
        'admin_name' => 'Admin Uji',
        'admin_email' => 'admin@example.test',
        'admin_password' => 'rahasia123',
        'demo_content' => false,
        'drop_existing' => false,
    ], $overrides);
}

test('install creates admin, settings, final env, and lock', function (): void {
    [$environment, $lock] = bindInstallerDependencies();

    $user = app(Installer::class)->install(installerPayload());

    expect($user->email)->toBe('admin@example.test')
        ->and($user->hasRole('Admin'))->toBeTrue()
        ->and($user->email_verified_at)->not->toBeNull()
        ->and(Setting::getValue('site_name'))->toBe('Situs Uji')
        ->and(Setting::getValue('timezone'))->toBe('Asia/Jakarta')
        ->and($lock->exists())->toBeTrue()
        ->and($environment->get('SESSION_DRIVER'))->toBe('database')
        ->and($environment->get('APP_NAME'))->toBe('Situs Uji');
});

test('re-running with the same email updates the admin instead of duplicating it', function (): void {
    bindInstallerDependencies();

    app(Installer::class)->install(installerPayload(['admin_password' => 'pertama123']));
    app(Installer::class)->install(installerPayload(['admin_password' => 'kedua456']));

    expect(User::query()->where('email', 'admin@example.test')->count())->toBe(1);
});

test('drop existing wipes old tables before migrating', function (): void {
    bindInstallerDependencies();
    Schema::create('installer_sentinel', fn ($table) => $table->id());

    app(Installer::class)->install(installerPayload(['drop_existing' => true]));

    expect(Schema::hasTable('installer_sentinel'))->toBeFalse()
        ->and(User::query()->where('email', 'admin@example.test')->exists())->toBeTrue();
});

test('demo content runs only when requested and after the admin exists', function (): void {
    bindInstallerDependencies();

    app(Installer::class)->install(installerPayload(['demo_content' => true]));

    expect(User::query()->count())->toBe(1)
        ->and(Setting::getValue('site_name'))->toBe('Situs Uji');
});
