<?php

declare(strict_types=1);

namespace App\Providers;

use App\Models\Entry;
use App\Models\Media;
use App\Models\ShortLink;
use App\Models\User;
use App\Policies\EntryPolicy;
use App\Policies\MediaPolicy;
use App\Policies\RolePolicy;
use App\Policies\ShortLinkPolicy;
use App\Policies\UserPolicy;
use App\Support\ActivityLogger;
use App\Support\Install\EnvironmentFile;
use App\Support\Install\InstallationStatus;
use App\Support\Install\InstallLock;
use Illuminate\Auth\Events\Failed;
use Illuminate\Auth\Events\Login;
use Illuminate\Auth\Events\Logout;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Auth\Events\Verified;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Spatie\Permission\Models\Role;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(EnvironmentFile::class, fn (): EnvironmentFile => new EnvironmentFile(
            base_path('.env'),
            base_path('.env.example'),
            storage_path('app/install/backups'),
        ));

        $this->app->singleton(InstallLock::class, fn (): InstallLock => new InstallLock(
            storage_path('app/cms_installed'),
        ));

        $this->app->singleton(InstallationStatus::class, fn ($app): InstallationStatus => new InstallationStatus(
            $app->make(InstallLock::class),
        ));
    }

    public function boot(): void
    {
        Gate::policy(User::class, UserPolicy::class);
        Gate::policy(Role::class, RolePolicy::class);
        Gate::policy(Entry::class, EntryPolicy::class);
        Gate::policy(Media::class, MediaPolicy::class);
        Gate::policy(ShortLink::class, ShortLinkPolicy::class);

        RateLimiter::for('api', function (Request $request) {
            return Limit::perMinute(60)->by($request->user()?->id ?: $request->ip());
        });

        Event::listen(Login::class, function (Login $event): void {
            ActivityLogger::log('login', 'Login berhasil.', $event->user instanceof User ? $event->user : null, [], $event->user);
        });

        Event::listen(Logout::class, function (Logout $event): void {
            ActivityLogger::log('logout', 'Logout.', $event->user instanceof User ? $event->user : null, [], $event->user);
        });

        Event::listen(Failed::class, function (Failed $event): void {
            ActivityLogger::log('login_failed', 'Login gagal.', null, ['email' => $event->credentials['email'] ?? null]);
        });

        Event::listen(PasswordReset::class, function (PasswordReset $event): void {
            ActivityLogger::log('password_reset', 'Password direset.', $event->user instanceof User ? $event->user : null, [], $event->user);
        });

        Event::listen(Verified::class, function (Verified $event): void {
            ActivityLogger::log('email_verified', 'Email diverifikasi.', $event->user instanceof User ? $event->user : null, [], $event->user);
        });
    }
}
