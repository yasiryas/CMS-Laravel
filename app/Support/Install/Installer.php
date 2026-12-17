<?php

declare(strict_types=1);

namespace App\Support\Install;

use App\Models\Setting;
use App\Models\User;
use Database\Seeders\ContentTypeSeeder;
use Database\Seeders\RolePermissionSeeder;
use Database\Seeders\SakinaIdamanSeeder;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Hash;

class Installer
{
    public function __construct(
        private readonly EnvironmentFile $environment,
        private readonly InstallLock $lock,
        private readonly InstallationStatus $status,
    ) {}

    /**
     * @param  array{site_name: string, tagline?: string|null, site_url: string, timezone: string, admin_name: string, admin_email: string, admin_password: string, demo_content?: bool, drop_existing?: bool}  $data
     */
    public function install(array $data): User
    {
        try {
            if ((bool) ($data['drop_existing'] ?? false)) {
                $this->call('db:wipe', ['--force' => true]);
            }

            $this->call('migrate', ['--force' => true]);
            $this->call('db:seed', ['--class' => RolePermissionSeeder::class, '--force' => true]);
            $this->call('db:seed', ['--class' => ContentTypeSeeder::class, '--force' => true]);

            $user = User::query()->where('email', $data['admin_email'])->first();

            if ($user === null) {
                $user = new User;
                $user->email = $data['admin_email'];
            }

            $user->name = $data['admin_name'];
            $user->password = Hash::make($data['admin_password']);
            $user->email_verified_at = now();
            $user->save();
            $user->assignRole('Admin');

            if ((bool) ($data['demo_content'] ?? false)) {
                $this->call('db:seed', ['--class' => SakinaIdamanSeeder::class, '--force' => true]);
            }

            Setting::setValue('site_name', $data['site_name']);
            Setting::setValue('tagline', $data['tagline'] ?? '');
            Setting::setValue('timezone', $data['timezone']);
            Setting::setValue('installed_at', now()->toIso8601String(), 'system');

            $this->environment->set([
                'APP_NAME' => $data['site_name'],
                'APP_URL' => $data['site_url'],
                'APP_TIMEZONE' => $data['timezone'],
                'SESSION_DRIVER' => 'database',
                'CACHE_STORE' => 'database',
                'QUEUE_CONNECTION' => 'database',
            ]);

            config([
                'app.name' => $data['site_name'],
                'app.url' => $data['site_url'],
                'app.timezone' => $data['timezone'],
            ]);

            $this->call('config:clear');
            $this->call('cache:clear');
        } catch (InstallerException $exception) {
            throw $exception;
        } catch (\Throwable $exception) {
            throw new InstallerException('Instalasi gagal: '.$exception->getMessage(), 0, $exception);
        }

        $this->lock->write();

        return $user;
    }

    /**
     * @param  array<string, mixed>  $parameters
     */
    private function call(string $command, array $parameters = []): void
    {
        try {
            $exitCode = Artisan::call($command, $parameters);
        } catch (\Throwable $exception) {
            throw new InstallerException(sprintf('Perintah %s gagal: %s', $command, $exception->getMessage()), 0, $exception);
        }

        if ($exitCode !== 0) {
            throw new InstallerException(sprintf('Perintah %s gagal: %s', $command, trim(Artisan::output())));
        }
    }
}
