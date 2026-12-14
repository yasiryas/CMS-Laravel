# Installer Web ala WordPress — Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Mengganti installer satu halaman dengan wizard `/install` bertahap yang mengonfigurasi MySQL, menulis `.env`, membuat admin pertama, dan mengunci diri setelah selesai.

**Architecture:** Controller tipis + komponen kecil di `app/Support/Install/` (env file, requirement check, DB probe, lock, orkestrasi). Middleware yang dipasang sebelum `EncryptCookies`/`StartSession` menyiapkan `.env`, `APP_KEY`, dan driver file selama belum terpasang. Status terpasang ditentukan hanya oleh file lock.

**Tech Stack:** Laravel 13, PHP 8.5, Pest 5, Blade + Tailwind (tanpa perubahan React), MySQL.

**Spec:** `docs/superpowers/specs/2026-12-13-installer-design.md`

## Global Constraints

- MySQL saja; UI installer berbahasa Indonesia; tanpa langkah pilih bahasa.
- `declare(strict_types=1);` di semua file PHP baru; curly braces; return type eksplisit; PHPDoc bentuk array.
- Tanpa dependency baru. Tanpa perubahan frontend React; `npm run build` tidak diperlukan.
- Status terpasang = file `storage/app/cms_installed` saja (bukan isi tabel `users`).
- Password admin & DB tidak boleh tersimpan di session; field password memakai nama `password`/`password_confirmation` agar `dontFlash` default Laravel berlaku.
- `.env` ditulis lewat `EnvironmentFile` (backup dulu), bukan `file_put_contents` langsung di controller.
- Semua test memakai `EnvironmentFile`/`InstallLock`/`InstallationStatus`/`DatabaseConnectionTester`/`Installer` yang di-bind ke path temp atau mock; test tidak boleh menyentuh `.env` asli atau MySQL sungguhan.
- Setiap task diakhiri `vendor/bin/pint --dirty --format agent` bila ada file PHP berubah, lalu commit.

## Review Focus

- Salinan fresh tanpa `.env`/`APP_KEY`: request pertama ke `/` dan `/install` tidak boleh `MissingAppKeyException` (test: Task 5, `InstallerBootstrapper`).
- Nilai `.env` dengan spasi, `#`, `=`, atau kosong (nama situs, password) harus terbaca ulang persis sama (test: Task 1, `EnvironmentFileTest`).
- Error MySQL selain kredensial/host/database-hilang (mis. 1044) harus tampil sebagai pesan spesifik, bukan halaman error (test: Task 3, `DatabaseErrorMapperTest`).
- Double-submit/refresh pada langkah run tidak boleh menduplikasi admin, menghapus data dua kali, atau meninggalkan installer terbuka (test: Task 4 retry + Task 7 failure/no-lock).
- Database yang sudah berisi user tidak boleh dihapus lewat browser; instalasi setengah jadi dengan email admin sama harus memperbarui baris itu, bukan menambah (test: Task 6 blocked + Task 4 retry).

---

### Task 1: Primitif installer (env file, lock, status, exception)

**Files:**
- Create: `app/Support/Install/InstallerException.php`
- Create: `app/Support/Install/EnvironmentFile.php`
- Create: `app/Support/Install/InstallLock.php`
- Create: `app/Support/Install/InstallationStatus.php`
- Test: `tests/Unit/Install/EnvironmentFileTest.php`
- Test: `tests/Unit/Install/InstallLockTest.php`

**Interfaces:**
- Produces: `EnvironmentFile::__construct(string $path, string $examplePath, string $backupDirectory)`, `ensureExists(): void`, `appKeyIsMissing(): bool`, `generateAppKey(): string`, `set(array $values): void`, `get(string $key): ?string`.
- Produces: `InstallLock::__construct(string $path)`, `exists(): bool`, `write(): void`.
- Produces: `InstallationStatus::__construct(InstallLock $lock)`, `isInstalled(): bool`.
- Produces: `InstallerException extends RuntimeException` dengan static `forDatabase(string $message): self`.

- [ ] **Step 1: Tulis test `EnvironmentFile` yang gagal**

```php
<?php

declare(strict_types=1);

use App\Support\Install\EnvironmentFile;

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
            Illuminate\Support\Facades\File::deleteDirectory($path);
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
```

- [ ] **Step 2: Tulis test `InstallLock`**

```php
<?php

declare(strict_types=1);

use App\Support\Install\InstallLock;

test('lock reports existence and writes a timestamp', function (): void {
    $path = storage_path('framework/testing/install-lock-'.uniqid().'.lock');
    $lock = new InstallLock($path);

    expect($lock->exists())->toBeFalse();

    $lock->write();

    expect($lock->exists())->toBeTrue()
        ->and(file_get_contents($path))->not->toBe('');

    unlink($path);
});
```

- [ ] **Step 3: Jalankan test, pastikan gagal**

Run: `vendor/bin/pest tests/Unit/Install --compact`
Expected: FAIL — class tidak ditemukan.

- [ ] **Step 4: Implementasikan keempat class**

`EnvironmentFile::set()`: backup file yang ada ke `$backupDirectory` (`Ymd-His-uniqid().bak`, `mkdir` bila perlu), untuk tiap key ganti baris `/^#?\s*KEY\s*=.*$/m` (hanya kemunculan pertama), atau append `\nKEY=value` bila belum ada. Format value: kosong → kosong; cocok `/^[A-Za-z0-9_\-.\/:\@]+$/` → apa adanya; selain itu bungkus `"` dan escape `\` lalu `"`. `get()`: regex `^KEY=(.*)$`, trim, buang kutip pembungkus. `generateAppKey()`: `'base64:'.base64_encode(random_bytes(32))`, panggil `set(['APP_KEY' => $key])`. `InstallLock::write()`: `mkdir(dirname($path), 0777, true)` bila perlu, tulis `now()->toIso8601String()`.

- [ ] **Step 5: Jalankan test, pastikan lulus**

Run: `vendor/bin/pest tests/Unit/Install --compact`
Expected: PASS.

- [ ] **Step 6: Pint + commit**

```bash
vendor/bin/pint --dirty --format agent
git add app/Support/Install tests/Unit/Install
git commit -m "feat(install): add env file, lock, and install status primitives"
```

---

### Task 2: Requirement checker

**Files:**
- Create: `app/Support/Install/RequirementChecker.php`
- Test: `tests/Unit/Install/RequirementCheckerTest.php`

**Interfaces:**
- Produces: `RequirementChecker::checks(): array<int, array{key: string, label: string, ok: bool, required: bool, hint: string}>`, `passes(): bool`.

- [ ] **Step 1: Tulis test**

```php
<?php

declare(strict_types=1);

use App\Support\Install\RequirementChecker;

test('checks expose required entries with unique keys', function (): void {
    $checks = (new RequirementChecker)->checks();

    $keys = array_column($checks, 'key');

    expect($keys)->toContain('php', 'pdo_mysql', 'mbstring', 'openssl', 'fileinfo', 'env_writable', 'build_manifest')
        ->and($keys)->toBe(array_unique($keys))
        ->and($checks[0])->toHaveKeys(['key', 'label', 'ok', 'required', 'hint']);
});

test('passes is true only when every required check is ok', function (): void {
    $checker = new RequirementChecker;
    $requiredOk = collect($checker->checks())
        ->where('required', true)
        ->every(fn (array $check): bool => $check['ok']);

    expect($checker->passes())->toBe($requiredOk);
});
```

- [ ] **Step 2: Jalankan, pastikan gagal**

Run: `vendor/bin/pest tests/Unit/Install/RequirementCheckerTest.php --compact`
Expected: FAIL — class tidak ditemukan.

- [ ] **Step 3: Implementasikan**

Label dan hint bahasa Indonesia. Entri wajib: `php` (>= 8.3.0), `pdo_mysql`, `mbstring`, `openssl`, `fileinfo`, `ctype`, `curl`, `tokenizer`, `xml`, `json`, `env_writable` (`is_writable(base_path())`), `bootstrap_cache_writable`, `storage_writable`, `storage_framework_writable`, `storage_logs_writable`, `build_manifest` (`is_file(public_path('build/manifest.json'))`). Opsional (`required=false`): `intl`. `passes()` = semua `required && !ok` kosong.

- [ ] **Step 4: Jalankan, pastikan lulus**

Run: `vendor/bin/pest tests/Unit/Install/RequirementCheckerTest.php --compact`
Expected: PASS.

- [ ] **Step 5: Pint + commit**

```bash
vendor/bin/pint --dirty --format agent
git add app/Support/Install/RequirementChecker.php tests/Unit/Install/RequirementCheckerTest.php
git commit -m "feat(install): add requirement checker"
```

---

### Task 3: Probe database + pemetaan error

**Files:**
- Create: `app/Support/Install/DatabaseProbe.php`
- Create: `app/Support/Install/DatabaseErrorMapper.php`
- Create: `app/Support/Install/DatabaseConnectionTester.php`
- Test: `tests/Unit/Install/DatabaseErrorMapperTest.php`

**Interfaces:**
- Produces: `DatabaseProbe::__construct(bool $connected, bool $databaseMissing, bool $hasUsers, int $tableCount, ?string $error = null)` beserta static `success(int $tableCount, bool $hasUsers)`, `missingDatabase()`, `failure(string $error)`.
- Produces: `DatabaseErrorMapper::messageFor(PDOException $exception): string`.
- Produces: `DatabaseConnectionTester` (non-final) `::__construct(DatabaseErrorMapper $mapper)`, `probe(array $connection): DatabaseProbe`, `createDatabase(array $connection): void`; `$connection` = `['host','port','database','username','password']`.

- [ ] **Step 1: Tulis test mapper**

```php
<?php

declare(strict_types=1);

use App\Support\Install\DatabaseErrorMapper;

it('maps mysql error codes to specific indonesian messages', function (int $code, string $expected): void {
    $exception = new PDOException('SQLSTATE[HY000] ['.$code.'] test', $code);

    expect((new DatabaseErrorMapper)->messageFor($exception))->toContain($expected);
})->with([
    [1045, 'Kredensial database salah'],
    [1049, 'Database tidak ditemukan'],
    [1044, 'tidak punya akses'],
    [2002, 'Tidak bisa terhubung ke server database'],
    [2003, 'Tidak bisa terhubung ke server database'],
]);

it('falls back to a generic message for unknown errors', function (): void {
    $exception = new PDOException('SQLSTATE[HY000] [9999] unknown', 9999);

    expect((new DatabaseErrorMapper)->messageFor($exception))->toContain('Koneksi database gagal');
});
```

- [ ] **Step 2: Jalankan, pastikan gagal**

Run: `vendor/bin/pest tests/Unit/Install/DatabaseErrorMapperTest.php --compact`
Expected: FAIL.

- [ ] **Step 3: Implementasikan DTO, mapper, dan tester**

Mapper membaca kode dari `getCode()` atau `preg_match('/\[(\d+)\]/', getMessage())`. Pesan: 1045 `'Kredensial database salah. Periksa username dan password.'`; 1049 `'Database tidak ditemukan. Buat dulu database tersebut.'`; 1044 `'User database tidak punya akses ke database ini.'`; 2002/2003 `'Tidak bisa terhubung ke server database. Periksa host dan port.'`; lainnya `'Koneksi database gagal: '` + pesan asli.

Tester `probe()`: PDO `mysql:host=...;port=...;dbname=...;charset=utf8mb4`, `PDO::ATTR_TIMEOUT => 3`. Sukses → `SELECT COUNT(*) FROM information_schema.tables WHERE table_schema = ?` dan bila tabel `users` ada `SELECT EXISTS(SELECT 1 FROM users)`; kembalikan `DatabaseProbe::success($count, $hasUsers)`. `PDOException` 1049 → coba koneksi tanpa `dbname`; bila berhasil `missingDatabase()`, bila gagal `failure($mapper->messageFor($e))`. `createDatabase()`: koneksi tanpa `dbname`, `CREATE DATABASE IF NOT EXISTS \`{database}\` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci`, bungkus kegagalan sebagai `InstallerException::forDatabase(...)`.

- [ ] **Step 4: Jalankan, pastikan lulus**

Run: `vendor/bin/pest tests/Unit/Install/DatabaseErrorMapperTest.php --compact`
Expected: PASS.

- [ ] **Step 5: Pint + commit**

```bash
vendor/bin/pint --dirty --format agent
git add app/Support/Install tests/Unit/Install/DatabaseErrorMapperTest.php
git commit -m "feat(install): add mysql probe and error mapping"
```

---

### Task 4: Orkestrasi instalasi

**Files:**
- Create: `app/Support/Install/Installer.php`
- Test: `tests/Feature/Install/InstallerTest.php`

**Interfaces:**
- Consumes: `EnvironmentFile`, `InstallLock`, `InstallationStatus`, `InstallerException`.
- Produces: `Installer` (non-final) `::__construct(EnvironmentFile $environment, InstallLock $lock, InstallationStatus $status)`, `install(array $data): User`; `$data` = `['site_name','tagline','site_url','timezone','admin_name','admin_email','admin_password','demo_content','drop_existing']`.

- [ ] **Step 1: Tulis test fitur**

```php
<?php

declare(strict_types=1);

use App\Models\Setting;
use App\Models\User;
use App\Support\Install\EnvironmentFile;
use App\Support\Install\InstallationStatus;
use App\Support\Install\InstallLock;
use App\Support\Install\Installer;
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
```

- [ ] **Step 2: Jalankan, pastikan gagal**

Run: `vendor/bin/pest tests/Feature/Install/InstallerTest.php --compact`
Expected: FAIL — class tidak ditemukan.

- [ ] **Step 3: Implementasikan `Installer::install()`**

Urutan: `db:wipe --force` bila `drop_existing` → `migrate --force` → `db:seed RolePermissionSeeder --force` → `db:seed ContentTypeSeeder --force` → admin (`User::where('email')->first()` diperbarui, selain itu dibuat; `assignRole('Admin')`; `email_verified_at = now()`) → `db:seed SakinaIdamanSeeder --force` bila `demo_content` → `Setting::setValue` untuk `site_name`, `tagline`, `timezone`, `installed_at` (group `system`) → `EnvironmentFile::set(['APP_NAME','APP_URL','APP_TIMEZONE','SESSION_DRIVER'=>'database','CACHE_STORE'=>'database','QUEUE_CONNECTION'=>'database'])` → `config:clear` + `cache:clear` → `InstallLock::write()` **terakhir** → kembalikan user. Bungkus kegagalan Artisan/DB sebagai `InstallerException` dengan pesan Indonesia; jangan menulis lock bila ada langkah gagal.

- [ ] **Step 4: Jalankan, pastikan lulus**

Run: `vendor/bin/pest tests/Feature/Install/InstallerTest.php --compact`
Expected: PASS.

- [ ] **Step 5: Pint + commit**

```bash
vendor/bin/pint --dirty --format agent
git add app/Support/Install/Installer.php tests/Feature/Install/InstallerTest.php
git commit -m "feat(install): orchestrate migration, admin, settings, and lock"
```

---

### Task 5: Bootstrap sebelum session + guard lock

**Files:**
- Create: `app/Support/Install/InstallerBootstrapper.php`
- Create: `app/Http/Middleware/PrepareInstallerEnvironment.php`
- Modify: `app/Http/Middleware/EnsureCmsInstalled.php`
- Modify: `app/Providers/AppServiceProvider.php` (register bindings)
- Modify: `bootstrap/app.php` (prepend middleware ke grup `web`)
- Modify: `config/app.php` (`timezone => env('APP_TIMEZONE', 'UTC')`)
- Test: `tests/Unit/Install/InstallerBootstrapperTest.php`

**Interfaces:**
- Consumes: `EnvironmentFile`, `InstallationStatus`, `InstallLock`.
- Produces: `InstallerBootstrapper::__construct(EnvironmentFile $environment)`, `prepare(): void` — ensure `.env`, buat `APP_KEY` bila kosong + set runtime `app.key`, paksa `session.driver=file`, `cache.default=file`, `queue.default=sync`.
- Produces: `PrepareInstallerEnvironment::handle(Request $request, Closure $next): Response` — lewati bila `app()->runningUnitTests()` atau `InstallationStatus::isInstalled()`, selain itu panggil `prepare()`.
- Container binding: `EnvironmentFile` = `base_path('.env')`, `base_path('.env.example')`, `storage_path('app/install/backups')`; `InstallLock` = `storage_path('app/cms_installed')`; `InstallationStatus` dari `InstallLock`.

- [ ] **Step 1: Tulis test bootstrapper**

```php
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
```

- [ ] **Step 2: Jalankan, pastikan gagal**

Run: `vendor/bin/pest tests/Unit/Install/InstallerBootstrapperTest.php --compact`
Expected: FAIL.

- [ ] **Step 3: Implementasikan bootstrapper + middleware + wiring**

Bootstrapper: panggil `ensureExists()`; bila `appKeyIsMissing()` → `$key = generateAppKey(); config(['app.key' => $key]);`; set tiga config driver. Bungkus penulisan file yang gagal (`Throwable`) agar request tetap lanjut dengan key runtime; requirement page akan menandai folder tidak writable.

Middleware baru + daftarkan `$middleware->web(prepend: [PrepareInstallerEnvironment::class]);` di `bootstrap/app.php`. Ubah `EnsureCmsInstalled` memakai constructor injection `InstallationStatus` dan `isInstalled()` (tetap lewati `runningUnitTests` dan `install*`/`up`). Daftarkan binding di `AppServiceProvider::register()`.

- [ ] **Step 4: Jalankan semua test install + test lama**

Run: `vendor/bin/pest tests/Unit/Install tests/Feature/Install --compact` lalu `vendor/bin/pest --compact`
Expected: PASS.

- [ ] **Step 5: Pint + commit**

```bash
vendor/bin/pint --dirty --format agent
git add app/Support/Install/InstallerBootstrapper.php app/Http/Middleware/PrepareInstallerEnvironment.php app/Http/Middleware/EnsureCmsInstalled.php app/Providers/AppServiceProvider.php bootstrap/app.php config/app.php tests/Unit/Install/InstallerBootstrapperTest.php
git commit -m "feat(install): bootstrap env and drivers before session starts"
```

---

### Task 6: Wizard bagian 1 — welcome, requirement, database

**Files:**
- Modify: `app/Http/Controllers/InstallController.php`
- Modify: `routes/web.php` (blok install)
- Create: `resources/views/install/layout.blade.php`
- Create: `resources/views/install/welcome.blade.php`
- Create: `resources/views/install/database.blade.php`
- Test: `tests/Feature/Install/InstallSetupStepsTest.php`

**Interfaces:**
- Consumes: `RequirementChecker`, `DatabaseConnectionTester`, `EnvironmentFile`, `InstallationStatus`, `DatabaseProbe`.
- Produces: controller action `welcome()`, `requirements(Request)`, `databaseForm(EnvironmentFile)`, `databaseStore(Request, DatabaseConnectionTester, EnvironmentFile)`, `createDatabase(Request, DatabaseConnectionTester)`; session keys `install.requirements_ok`, `install.database_ok`, `install.drop_existing`.
- Produces: route names `install.show`, `install.requirements`, `install.database.show`, `install.database.store`, `install.database.create` (POST throttle `20,1`).

- [ ] **Step 1: Tulis test fitur**

```php
<?php

declare(strict_types=1);

use App\Support\Install\DatabaseConnectionTester;
use App\Support\Install\DatabaseProbe;
use App\Support\Install\EnvironmentFile;
use App\Support\Install\InstallLock;
use App\Support\Install\InstallationStatus;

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
```

Tambahkan import `App\Support\Install\RequirementChecker` di test.

- [ ] **Step 2: Jalankan, pastikan gagal**

Run: `vendor/bin/pest tests/Feature/Install/InstallSetupStepsTest.php --compact`
Expected: FAIL — route/action belum ada.

- [ ] **Step 3: Implementasikan controller bagian 1, route, dan view**

Controller: cek `InstallationStatus::isInstalled()` di setiap aksi → redirect `home`. Guard urutan: welcome ← requirements ← database ← site. `requirements()`: tolak dengan error bila `RequirementChecker::passes()` false, simpan flag, redirect database. `databaseForm()`: kirim `values` dari config DB aktif (host, port, database, username; password selalu kosong). `databaseStore()`: validasi `host|required|max:255`, `port|required|integer|between:1,65535`, `database|required|max:64|regex:/^[A-Za-z0-9_]+$/`, `username|required|max:255`, `password|nullable|string|max:255`, `drop_existing|sometimes|boolean`. Panggil `probe()`; bila `hasUsers` → `back()->withErrors(['database' => 'Instalasi sudah terdeteksi di database ini. Hapus tabel secara manual (php artisan db:wipe) sebelum memasang ulang.'])->withInput($request->except('password'))`. Bila koneksi gagal → `back()->withErrors(['database' => $probe->error])->withInput($request->except('password'))`. Bila `tableCount > 0 && ! $request->boolean('drop_existing')` → render `install.database` dengan `values` (tanpa password), `probe`, `showDropConfirmation = true`. Sukses: tulis `DB_CONNECTION=mysql`, `DB_HOST`, `DB_PORT`, `DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD`, `APP_URL` (dari `get('APP_URL') ?: $request->root()`); update `config(['database.default' => 'mysql', 'database.connections.mysql.*' => ...])` lalu `DB::purge('mysql')`; simpan flag database + drop; redirect `install.site`. `createDatabase()`: guard sama, panggil `createDatabase($connection)`, `back()->with('status', 'Database dibuat.')`; bungkus `InstallerException` jadi error.

Route: ganti dua route install lama dengan tabel route di spec, semua POST `->middleware('throttle:20,1')`; pertahankan route fallback page regex yang sudah mengecualikan `install`.

View: `layout.blade.php` (HTML + `@vite('resources/css/app.css')`, stepper berdasarkan `$step`, slot `@yield('content')`, tampilkan error/session status). `welcome.blade.php`: tabel requirement dengan status OK/Gagal dan hint, tombol "Lanjut" (`disabled` bila gagal), form POST `install.requirements`. `database.blade.php`: field host/port/database/username/password (prefill dari `$values`, password kosong), checkbox `drop_existing` hanya bila `$showDropConfirmation`, pesan bantuan, tombol "Tes koneksi & lanjut", form terpisah POST `install.database.create`.

- [ ] **Step 4: Jalankan, pastikan lulus**

Run: `vendor/bin/pest tests/Feature/Install/InstallSetupStepsTest.php --compact`
Expected: PASS.

- [ ] **Step 5: Pint + commit**

```bash
vendor/bin/pint --dirty --format agent
git add app/Http/Controllers/InstallController.php routes/web.php resources/views/install tests/Feature/Install/InstallSetupStepsTest.php
git commit -m "feat(install): add welcome, requirements, and database wizard steps"
```

---

### Task 7: Wizard bagian 2 — situs, run, selesai

**Files:**
- Modify: `app/Http/Controllers/InstallController.php`
- Modify: `routes/web.php` (tambah `install.site`, `install.run`, `install.complete`)
- Create: `resources/views/install/site.blade.php`
- Create: `resources/views/install/complete.blade.php`
- Delete: `resources/views/install.blade.php`
- Test: `tests/Feature/Install/InstallRunStepTest.php`

**Interfaces:**
- Consumes: `Installer`, `InstallerException`, `InstallationStatus`.
- Produces: `site()`, `run(Request, Installer)`, `complete()`; route names `install.site`, `install.run`, `install.complete`.

- [ ] **Step 1: Tulis test fitur**

```php
<?php

declare(strict_types=1);

use App\Models\User;
use App\Support\Install\InstallationStatus;
use App\Support\Install\InstallLock;
use App\Support\Install\Installer;
use App\Support\Install\InstallerException;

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
```

- [ ] **Step 2: Jalankan, pastikan gagal**

Run: `vendor/bin/pest tests/Feature/Install/InstallRunStepTest.php --compact`
Expected: FAIL — route/action belum ada.

- [ ] **Step 3: Implementasikan aksi, route, dan view**

`site()`: guard database flag. `run()`: guard flag; validasi `site_name|required|max:120`, `tagline|nullable|max:255`, `site_url|required|url:http,https|max:255`, `timezone|required|Rule::in(timezone_identifiers_list())`, `admin_name|required|max:255`, `admin_email|required|email|max:255`, `password|required|min:8|confirmed`, `demo_content|sometimes|boolean`. Bungkus `Installer::install([... 'admin_password' => $data['password'], 'demo_content' => $request->boolean('demo_content'), 'drop_existing' => (bool) $request->session()->get('install.drop_existing', false)])` dengan `try/catch (InstallerException $e)` → `back()->withErrors(['install' => $e->getMessage()])->withInput($request->except(['password', 'password_confirmation']))`. Sukses: `session()->regenerate()`, lupakan tiga flag, redirect `install.complete`. `complete()`: bila `! isInstalled()` redirect `install.show`; kirim `siteName = config('app.name')`. Route `GET /install/site` name `install.site`; `POST /install/run` name `install.run` throttle `20,1`; `GET /install/complete` name `install.complete`. Hapus `resources/views/install.blade.php` dan route lama bila masih ada.

View `site.blade.php`: form field nama situs, tagline, URL, timezone (`select` dari `timezone_identifiers_list()`), checkbox konten contoh, dan bagian akun admin (nama, email, password, konfirmasi). `complete.blade.php`: judul "Instalasi selesai", nama situs, tombol "Masuk ke dashboard" (`route('login')`) dan "Buka situs" (`route('home')`).

- [ ] **Step 4: Jalankan, pastikan lulus**

Run: `vendor/bin/pest tests/Feature/Install/InstallRunStepTest.php --compact`
Expected: PASS.

- [ ] **Step 5: Pint + commit**

```bash
vendor/bin/pint --dirty --format agent
git add app/Http/Controllers/InstallController.php routes/web.php resources/views/install tests/Feature/Install/InstallRunStepTest.php
git commit -m "feat(install): add site, run, and completion wizard steps"
```

---

### Task 8: Verifikasi menyeluruh + bersih-bersih

**Files:**
- Modify: `routes/web.php` bila masih ada sisa route lama
- Verify: seluruh `tests/`

**Interfaces:**
- Consumes: semua task sebelumnya.

- [ ] **Step 1: Cari sisa referensi installer lama**

Run: `rg -n "install\.store|install\.blade|isInstalled\(\)" app routes resources tests`
Expected: hanya referensi ke `InstallationStatus`/route baru yang tersisa; tidak ada `InstallController::isInstalled`.

- [ ] **Step 2: Jalankan seluruh test**

Run: `vendor/bin/pest --compact`
Expected: PASS, tidak ada test lama yang rusak.

- [ ] **Step 3: Cek daftar route**

Run: `php artisan route:list --path=install`
Expected: 8 route (`install.show`, `install.requirements`, `install.database.show`, `install.database.store`, `install.database.create`, `install.site`, `install.run`, `install.complete`).

- [ ] **Step 4: Pint penuh untuk file yang berubah**

Run: `vendor/bin/pint --dirty --format agent`
Expected: tidak ada perubahan tersisa (atau format diterapkan).

- [ ] **Step 5: Commit akhir**

```bash
git add app routes resources/views/install tests config bootstrap docs
git commit -m "feat(install): wordpress-style web installer"
```

- [ ] **Step 6: Catatan smoke test manual (tidak dijalankan otomatis)**

Instalasi lokal saat ini sudah punya lock sehingga `/install` redirect. Untuk mencoba wizard: salin proyek ke database baru (mis. `cms_install_uji`) dengan `.env` kosong/`APP_KEY` kosong, jalankan `php artisan serve`, buka `/install`, ikuti 3 langkah, pastikan redirect ke login dan `/install` terkunci.
