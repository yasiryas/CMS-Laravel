<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\Setting;
use App\Support\Install\DatabaseConnectionTester;
use App\Support\Install\DatabaseProbe;
use App\Support\Install\EnvironmentFile;
use App\Support\Install\InstallationStatus;
use App\Support\Install\Installer;
use App\Support\Install\InstallerException;
use App\Support\Install\RequirementChecker;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class InstallController extends Controller
{
    public function __construct(
        private readonly InstallationStatus $status,
        private readonly EnvironmentFile $environment,
    ) {}

    public function welcome(RequirementChecker $checker): View|RedirectResponse
    {
        if ($redirect = $this->redirectIfInstalled()) {
            return $redirect;
        }

        return view('install.welcome', [
            'checks' => $checker->checks(),
            'passes' => $checker->passes(),
        ]);
    }

    public function requirements(Request $request, RequirementChecker $checker): RedirectResponse
    {
        if ($redirect = $this->redirectIfInstalled()) {
            return $redirect;
        }

        if (! $checker->passes()) {
            return back()
                ->withErrors(['requirements' => 'Persyaratan minimum belum terpenuhi. Perbaiki item yang gagal lalu coba lagi.'])
                ->withInput();
        }

        $request->session()->put('install.requirements_ok', true);

        return redirect()->route('install.database.show');
    }

    public function databaseForm(): View|RedirectResponse
    {
        if ($redirect = $this->redirectIfInstalled()) {
            return $redirect;
        }

        if (! session('install.requirements_ok', false)) {
            return redirect()->route('install.show');
        }

        return view('install.database', $this->databaseViewData($this->currentDatabaseValues()));
    }

    public function databaseStore(Request $request, DatabaseConnectionTester $tester): View|RedirectResponse
    {
        if ($redirect = $this->redirectIfInstalled()) {
            return $redirect;
        }

        if (! session('install.requirements_ok', false)) {
            return redirect()->route('install.show');
        }

        $validated = $request->validate([
            'host' => ['required', 'string', 'max:255'],
            'port' => ['required', 'integer', 'between:1,65535'],
            'database' => ['required', 'string', 'max:64', 'regex:/^[A-Za-z0-9_]+$/'],
            'username' => ['required', 'string', 'max:255'],
            'password' => ['nullable', 'string', 'max:255'],
            'drop_existing' => ['sometimes', 'boolean'],
        ]);

        $connection = $this->connectionFrom($validated);
        $probe = $tester->probe($connection);

        if (! $probe->connected) {
            if ($probe->databaseMissing) {
                return view('install.database', $this->databaseViewData($validated, $probe));
            }

            return back()
                ->withErrors(['database' => $probe->error ?? 'Koneksi database gagal.'])
                ->withInput($request->except('password'));
        }

        if ($probe->hasUsers) {
            return back()
                ->withErrors(['database' => 'Instalasi sudah terdeteksi di database ini. Hapus tabel secara manual (php artisan db:wipe) sebelum memasang ulang.'])
                ->withInput($request->except('password'));
        }

        if ($probe->tableCount > 0 && ! $request->boolean('drop_existing')) {
            return view('install.database', $this->databaseViewData($validated, $probe, true));
        }

        $appUrl = $this->environment->get('APP_URL') ?: $request->root();

        $this->environment->set([
            'DB_CONNECTION' => 'mysql',
            'DB_HOST' => $connection['host'],
            'DB_PORT' => (string) $connection['port'],
            'DB_DATABASE' => $connection['database'],
            'DB_USERNAME' => $connection['username'],
            'DB_PASSWORD' => $connection['password'],
            'APP_URL' => $appUrl,
        ]);

        $runtimeConfig = [
            'database.connections.mysql.host' => $connection['host'],
            'database.connections.mysql.port' => $connection['port'],
            'database.connections.mysql.database' => $connection['database'],
            'database.connections.mysql.username' => $connection['username'],
            'database.connections.mysql.password' => $connection['password'],
            'app.url' => $appUrl,
        ];

        if (! app()->runningUnitTests()) {
            $runtimeConfig['database.default'] = 'mysql';
        }

        config($runtimeConfig);
        DB::purge('mysql');

        $request->session()->put('install.database_ok', true);
        $request->session()->put('install.drop_existing', $request->boolean('drop_existing'));

        return redirect()->route('install.site');
    }

    public function createDatabase(Request $request, DatabaseConnectionTester $tester): RedirectResponse
    {
        if ($redirect = $this->redirectIfInstalled()) {
            return $redirect;
        }

        if (! session('install.requirements_ok', false)) {
            return redirect()->route('install.show');
        }

        $validated = $request->validate([
            'host' => ['required', 'string', 'max:255'],
            'port' => ['required', 'integer', 'between:1,65535'],
            'database' => ['required', 'string', 'max:64', 'regex:/^[A-Za-z0-9_]+$/'],
            'username' => ['required', 'string', 'max:255'],
            'password' => ['nullable', 'string', 'max:255'],
        ]);

        try {
            $tester->createDatabase($this->connectionFrom($validated));
        } catch (InstallerException $exception) {
            return back()
                ->withErrors(['database' => $exception->getMessage()])
                ->withInput($request->except('password'));
        }

        return back()->with('status', 'Database dibuat.');
    }

    public function site(): View|RedirectResponse
    {
        if ($redirect = $this->redirectIfInstalled()) {
            return $redirect;
        }

        if (! session('install.requirements_ok', false)) {
            return redirect()->route('install.show');
        }

        if (! session('install.database_ok', false)) {
            return redirect()->route('install.database.show');
        }

        return view('install.site', [
            'timezones' => timezone_identifiers_list(),
            'values' => [
                'site_name' => (string) config('app.name', 'CMS Laravel'),
                'tagline' => '',
                'site_url' => request()->root(),
                'timezone' => 'Asia/Jakarta',
                'admin_name' => '',
                'admin_email' => '',
            ],
        ]);
    }

    public function run(Request $request, Installer $installer): RedirectResponse
    {
        if ($redirect = $this->redirectIfInstalled()) {
            return $redirect;
        }

        if (! session('install.requirements_ok', false)) {
            return redirect()->route('install.show');
        }

        if (! session('install.database_ok', false)) {
            return redirect()->route('install.database.show');
        }

        $data = $request->validate([
            'site_name' => ['required', 'string', 'max:120'],
            'tagline' => ['nullable', 'string', 'max:255'],
            'site_url' => ['required', 'url:http,https', 'max:255', 'not_regex:/\/$/'],
            'timezone' => ['required', Rule::in(timezone_identifiers_list())],
            'admin_name' => ['required', 'string', 'max:255'],
            'admin_email' => ['required', 'email', 'max:255'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
            'demo_content' => ['sometimes', 'boolean'],
        ]);

        $lock = Cache::lock('cms.install', 120);

        if (! $lock->get()) {
            return back()
                ->withErrors(['install' => 'Proses instalasi lain sedang berjalan. Coba lagi sebentar.'])
                ->withInput($request->except(['password', 'password_confirmation']));
        }

        try {
            $installer->install([
                'site_name' => $data['site_name'],
                'tagline' => $data['tagline'] ?? '',
                'site_url' => $data['site_url'],
                'timezone' => $data['timezone'],
                'admin_name' => $data['admin_name'],
                'admin_email' => $data['admin_email'],
                'admin_password' => $data['password'],
                'demo_content' => $request->boolean('demo_content'),
                'drop_existing' => (bool) $request->session()->get('install.drop_existing', false),
            ]);
        } catch (InstallerException $exception) {
            return back()
                ->withErrors(['install' => $exception->getMessage()])
                ->withInput($request->except(['password', 'password_confirmation']));
        } finally {
            $lock->release();
        }

        $request->session()->regenerate();
        $request->session()->forget([
            'install.requirements_ok',
            'install.database_ok',
            'install.drop_existing',
        ]);

        return redirect()->route('install.complete');
    }

    public function complete(): View|RedirectResponse
    {
        if (! $this->status->isInstalled()) {
            return redirect()->route('install.show');
        }

        return view('install.complete', [
            'siteName' => (string) Setting::getValue('site_name', config('app.name', 'CMS Laravel')),
        ]);
    }

    private function redirectIfInstalled(): ?RedirectResponse
    {
        return $this->status->isInstalled() ? redirect()->route('home') : null;
    }

    /**
     * @param  array<string, mixed>  $values
     * @return array<string, mixed>
     */
    private function databaseViewData(array $values, ?DatabaseProbe $probe = null, bool $showDropConfirmation = false): array
    {
        return [
            'values' => [
                'host' => (string) ($values['host'] ?? '127.0.0.1'),
                'port' => (string) ($values['port'] ?? '3306'),
                'database' => (string) ($values['database'] ?? ''),
                'username' => (string) ($values['username'] ?? 'root'),
                'password' => '',
            ],
            'probe' => $probe,
            'showDropConfirmation' => $showDropConfirmation,
        ];
    }

    /**
     * @return array{host: string, port: string, database: string, username: string, password: string}
     */
    private function currentDatabaseValues(): array
    {
        return [
            'host' => (string) config('database.connections.mysql.host', '127.0.0.1'),
            'port' => (string) config('database.connections.mysql.port', '3306'),
            'database' => (string) config('database.connections.mysql.database', ''),
            'username' => (string) config('database.connections.mysql.username', 'root'),
            'password' => '',
        ];
    }

    /**
     * @param  array<string, mixed>  $validated
     * @return array{host: string, port: int, database: string, username: string, password: string}
     */
    private function connectionFrom(array $validated): array
    {
        return [
            'host' => (string) $validated['host'],
            'port' => (int) $validated['port'],
            'database' => (string) $validated['database'],
            'username' => (string) $validated['username'],
            'password' => (string) ($validated['password'] ?? ''),
        ];
    }
}
