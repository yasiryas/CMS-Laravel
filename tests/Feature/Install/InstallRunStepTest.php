<?php

declare(strict_types=1);

use App\Models\User;
use App\Support\Install\InstallationStatus;
use App\Support\Install\Installer;
use App\Support\Install\InstallerException;
use App\Support\Install\InstallLock;

beforeEach(function (): void {
    $directory = storage_path('framework/testing/install-'.uniqid());
    mkdir($directory, 0777, true);
    $lock = new InstallLock($directory.'/cms_installed');
    app()->instance(InstallLock::class, $lock);
    app()->instance(InstallationStatus::class, new InstallationStatus($lock));
});

function validSiteInput(): array
{
    return [
        'site_name' => 'Situs Uji',
        'tagline' => 'Tagline',
        'site_url' => 'http://localhost',
        'timezone' => 'Asia/Jakarta',
        'admin_name' => 'Admin Uji',
        'admin_email' => 'admin@example.test',
        'password' => 'rahasia123',
        'password_confirmation' => 'rahasia123',
        'demo_content' => '1',
    ];
}

test('site step requires a configured database', function (): void {
    $this->get('/install/site')->assertRedirect(route('install.show'));
});

test('run step cannot be reached without the database flag', function (): void {
    $this->post('/install/run', validSiteInput())->assertRedirect(route('install.show'));
});

test('site step renders after database is configured', function (): void {
    $this->withSession(['install.requirements_ok' => true, 'install.database_ok' => true])
        ->get('/install/site')
        ->assertOk()
        ->assertSee('Akun admin');
});

test('run validates password confirmation without flashing the password', function (): void {
    $this->withSession(['install.requirements_ok' => true, 'install.database_ok' => true]);

    $this->from('/install/site')
        ->post('/install/run', [...validSiteInput(), 'password_confirmation' => 'beda'])
        ->assertRedirect('/install/site')
        ->assertSessionHasErrors('password');

    expect(session('_old_input.password'))->toBeNull();
});

test('successful run redirects to complete and clears wizard flags', function (): void {
    $user = User::factory()->create();
    $this->mock(Installer::class)
        ->shouldReceive('install')
        ->once()
        ->andReturn($user);

    $this->withSession([
        'install.requirements_ok' => true,
        'install.database_ok' => true,
        'install.drop_existing' => false,
    ])->post('/install/run', validSiteInput())
        ->assertRedirect(route('install.complete'));

    expect(session('install.database_ok'))->toBeNull();
});

test('failed run reports the error and leaves the installer unlocked', function (): void {
    $this->mock(Installer::class)
        ->shouldReceive('install')
        ->once()
        ->andThrow(InstallerException::forDatabase('Migrasi gagal.'));

    $this->withSession(['install.requirements_ok' => true, 'install.database_ok' => true])
        ->from('/install/site')
        ->post('/install/run', validSiteInput())
        ->assertRedirect('/install/site')
        ->assertSessionHasErrors('install');

    expect(app(InstallationStatus::class)->isInstalled())->toBeFalse();
});

test('complete page only exists after installation', function (): void {
    $this->get('/install/complete')->assertRedirect(route('install.show'));
});

test('installer locks itself after completion', function (): void {
    app(InstallLock::class)->write();

    $this->get('/install')->assertRedirect(route('home'));
    $this->get('/install/complete')->assertOk()->assertSee('Masuk ke dashboard');
});
