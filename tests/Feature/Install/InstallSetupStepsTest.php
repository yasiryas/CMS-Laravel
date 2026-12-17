<?php

declare(strict_types=1);

use App\Support\Install\DatabaseConnectionTester;
use App\Support\Install\DatabaseProbe;
use App\Support\Install\EnvironmentFile;
use App\Support\Install\InstallationStatus;
use App\Support\Install\InstallLock;
use App\Support\Install\RequirementChecker;

beforeEach(function (): void {
    $directory = storage_path('framework/testing/install-'.uniqid());
    mkdir($directory, 0777, true);
    file_put_contents($directory.'/.env.example', "APP_NAME=\"CMS Laravel\"\nAPP_KEY=\nDB_DATABASE=old\n");
    $environment = new EnvironmentFile($directory.'/.env', $directory.'/.env.example', $directory.'/backups');
    $lock = new InstallLock($directory.'/cms_installed');

    app()->instance(EnvironmentFile::class, $environment);
    app()->instance(InstallLock::class, $lock);
    app()->instance(InstallationStatus::class, new InstallationStatus($lock));
});

function validDatabaseInput(): array
{
    return [
        'host' => '127.0.0.1',
        'port' => '3306',
        'database' => 'cms_uji',
        'username' => 'root',
        'password' => 'rahasia-db',
    ];
}

test('welcome page lists requirements and stepper', function (): void {
    $this->get('/install')->assertOk()->assertSee('Instalasi')->assertSee('Persyaratan');
});

test('database step cannot be opened before requirements pass', function (): void {
    $this->get('/install/database')->assertRedirect(route('install.show'));
});

test('passing requirements opens the database step', function (): void {
    $this->post('/install/requirements')->assertRedirect(route('install.database.show'));
    $this->get('/install/database')->assertOk()->assertSee('Database');
});

test('failed connection keeps env untouched and reports a specific error', function (): void {
    $this->withSession(['install.requirements_ok' => true]);
    $this->mock(DatabaseConnectionTester::class)
        ->shouldReceive('probe')
        ->once()
        ->andReturn(DatabaseProbe::failure('Kredensial database salah. Periksa username dan password.'));

    $this->from('/install/database')
        ->post('/install/database', validDatabaseInput())
        ->assertRedirect('/install/database')
        ->assertSessionHasErrors('database');

    expect(app(EnvironmentFile::class)->get('DB_DATABASE'))->not->toBe('cms_uji')
        ->and(session('_old_input.password'))->toBeNull();
});

test('valid connection writes env and continues to the site step', function (): void {
    $this->withSession(['install.requirements_ok' => true]);
    $this->mock(DatabaseConnectionTester::class)
        ->shouldReceive('probe')
        ->once()
        ->andReturn(DatabaseProbe::success(0, false));

    $this->post('/install/database', validDatabaseInput())
        ->assertRedirect(route('install.site'))
        ->assertSessionHas('install.database_ok', true);

    $environment = app(EnvironmentFile::class);

    expect($environment->get('DB_DATABASE'))->toBe('cms_uji')
        ->and($environment->get('DB_PASSWORD'))->toBe('rahasia-db');
});

test('target database with users is blocked and never written', function (): void {
    $this->withSession(['install.requirements_ok' => true]);
    $this->mock(DatabaseConnectionTester::class)
        ->shouldReceive('probe')
        ->once()
        ->andReturn(DatabaseProbe::success(4, true));

    $this->from('/install/database')
        ->post('/install/database', validDatabaseInput())
        ->assertRedirect('/install/database')
        ->assertSessionHasErrors('database');

    expect(app(EnvironmentFile::class)->get('DB_DATABASE'))->not->toBe('cms_uji');
});

test('tables without users require explicit drop confirmation', function (): void {
    $this->withSession(['install.requirements_ok' => true]);
    $this->mock(DatabaseConnectionTester::class)
        ->shouldReceive('probe')
        ->once()
        ->andReturn(DatabaseProbe::success(3, false));

    $this->post('/install/database', validDatabaseInput())
        ->assertOk()
        ->assertSee('Hapus');

    expect(session('install.database_ok'))->toBeNull();
});

test('dropping tables is recorded only when checked', function (): void {
    $this->withSession(['install.requirements_ok' => true]);
    $this->mock(DatabaseConnectionTester::class)
        ->shouldReceive('probe')
        ->once()
        ->andReturn(DatabaseProbe::success(3, false));

    $this->post('/install/database', [...validDatabaseInput(), 'drop_existing' => '1'])
        ->assertRedirect(route('install.site'))
        ->assertSessionHas('install.drop_existing', true);
});

test('requirements failure stays on welcome without setting the flag', function (): void {
    $this->mock(RequirementChecker::class)->shouldReceive('passes')->once()->andReturnFalse();

    $this->from('/install')
        ->post('/install/requirements')
        ->assertRedirect('/install')
        ->assertSessionHasErrors('requirements');

    expect(session('install.requirements_ok'))->toBeNull();
});

test('create database action calls the tester and reports success', function (): void {
    $this->withSession(['install.requirements_ok' => true]);
    $this->mock(DatabaseConnectionTester::class)->shouldReceive('createDatabase')->once();

    $this->from('/install/database')
        ->post('/install/database/create', validDatabaseInput())
        ->assertRedirect('/install/database')
        ->assertSessionHas('status');
});
