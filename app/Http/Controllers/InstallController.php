<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\Setting;
use App\Models\User;
use Database\Seeders\ContentTypeSeeder;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\View\View;

class InstallController extends Controller
{
    public function show(): View|RedirectResponse
    {
        if (self::isInstalled()) {
            return redirect()->route('home');
        }

        return view('install', [
            'checks' => $this->checks(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        if (self::isInstalled()) {
            return redirect()->route('home')->with('error', 'CMS sudah terinstal. Tidak dapat menginstal ulang.');
        }

        $validated = $request->validate([
            'site_name' => ['required', 'string', 'max:120'],
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ]);

        Artisan::call('migrate', ['--force' => true]);
        Artisan::call('db:seed', ['--class' => RolePermissionSeeder::class, '--force' => true]);
        Artisan::call('db:seed', ['--class' => ContentTypeSeeder::class, '--force' => true]);

        $user = User::query()->firstOrCreate(
            ['email' => $validated['email']],
            ['name' => $validated['name'], 'password' => Hash::make($validated['password']), 'email_verified_at' => now()],
        );
        $user->assignRole('Admin');

        Setting::setValue('site_name', $validated['site_name']);
        Setting::setValue('installed_at', now()->toIso8601String(), 'system');
        file_put_contents(storage_path('app/cms_installed'), now()->toIso8601String());

        return redirect()->route('login')->with('status', 'Instalasi selesai. Silakan masuk.');
    }

    /**
     * @return array<string, bool>
     */
    private function checks(): array
    {
        $dbOk = false;
        try {
            DB::connection()->getPdo();
            $dbOk = true;
        } catch (\Throwable) {
            $dbOk = false;
        }

        return [
            'php' => version_compare(PHP_VERSION, '8.3.0', '>='),
            'mbstring' => extension_loaded('mbstring'),
            'openssl' => extension_loaded('openssl'),
            'pdo' => extension_loaded('pdo_mysql') || extension_loaded('pdo_sqlite'),
            'fileinfo' => extension_loaded('fileinfo'),
            'json' => extension_loaded('json'),
            'storage_writable' => is_writable(storage_path()),
            'cache_writable' => is_writable(base_path('bootstrap/cache')),
            'db_connection' => $dbOk,
        ];
    }

    public static function isInstalled(): bool
    {
        if (file_exists(storage_path('app/cms_installed'))) {
            return true;
        }

        try {
            return Schema::hasTable('users') && User::query()->exists();
        } catch (\Throwable) {
            return false;
        }
    }
}
