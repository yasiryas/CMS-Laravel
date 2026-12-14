# M0 Fondasi Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Menyiapkan fondasi `hikangkasn` (Hikangkasn) â€” Inertia+React+TS+Tailwind v4+shadcn-ready admin scaffold, MySQL env, struktur modul `app/Modules/*`, konvensi dasar â€” sesuai PRD Milestone 0.

**Architecture:** Timpa skeleton Laravel default dengan stack frontend Inertia 3 + React 19 + TypeScript + Tailwind v4 (manual install setara starter kit React, karena installer interaktif tidak diandalkan) di atas instalasi Laravel 13 yang ada; pertahankan artefak proyek (`.git`, `doc/`, `docs/`, dotfile agen). Struktur domain modular monolith di `app/Modules/*` dengan base `Action` contract; logika bisnis nanti lewat Action/Policy/Enum (dipakai mulai M1).

**Tech Stack:** PHP 8.3+ (8.5 terpasang), Laravel 13, MySQL, Inertia Laravel adapter, React 19, TypeScript, Vite 8, Tailwind CSS v4, Pest, Pint.

**Spec:** `docs/superpowers/specs/2026-12-08-m0-foundation-design.md`

## Global Constraints

- Satu milestone saja (M0). Jangan bangun fitur M1â€“M7.
- DB: MySQL, `DB_CONNECTION=mysql`, `DB_DATABASE=hikangkasn`, `APP_NAME="Hikangkasn"`.
- Nama proyek tetap `hikangkasn`; jangan ubah `doc/` PRD.
- Pertahankan saat timpa: `.git/`, `doc/`, `docs/superpowers/`, `.agents/`, `.claude/`, `.cursor/`, `.pi/`, `AGENTS.md`, `CLAUDE.md`, `opencode.json`, `boost.json`.
- File PHP baru: `declare(strict_types=1);`. Ikuti konvensi Laravel/sibling.
- Jangan tambah dependency tanpa kebutuhan M0; cek kompatibilitas Laravel 13 sebelum tambah.
- Verifikasi dengan perintah nyata; jangan klaim lolos tanpa output.

## Review Focus

- File yang harus dipertahankan (`doc/`, `.agents/`, `AGENTS.md`, dll.) tidak hilang/tertimp a setelah perubahan frontend.
- Build frontend (`npm run build`) lolos dengan setup Inertia+React+TS+Tailwind v4 (bukan sisa `welcome` default yang rusak).
- `php artisan migrate` benar-benar jalan ke MySQL (bukan sqlite default) dan `.env.example` selaras.
- Route `/` dan `/dashboard` (auth) merender halaman Inertia tanpa error runtime PHP; middleware auth tetap berlaku untuk dashboard.
- Semua file PHP baru punya `declare(strict_types=1);` dan lolos Pint.

---

### Task 1: Amankan artefak & baseline

**Files:**
- Read/verify: `doc/`, `.agents/`, `AGENTS.md`, `CLAUDE.md`, `opencode.json`, `boost.json`
- Modify: none (baseline)

- [ ] **Step 1: Catat baseline**
  Run: `cd D:\laragon\www\hikangkasn; git status --short; php artisan --version; php -v | Select-Object -First 1`
  Expected: versi Laravel 13.x dan PHP 8.x tampil; git status diketahui.

- [ ] **Step 2: Pastikan artefak wajib ada**
  Run: `cd D:\laragon\www\hikangkasn; Test-Path doc; Test-Path .agents; Test-Path AGENTS.md; Test-Path opencode.json`
  Expected: semua `True`.

- [ ] **Step 3: Commit (checkpoint docs/spec saja, jika ada perubahan baru)**
  Run only if spec/plan files new and user wants commits later; otherwise skip. (No code change.)

### Task 2: Install stack Inertia + React + TypeScript (timpa skeleton frontend)

**Files:**
- Modify: `composer.json` (require `inertiajs/inertia-laravel`), `package.json`, `vite.config.js`
- Create: `tsconfig.json`, `resources/js/app.tsx`, `resources/js/pages/welcome.tsx`, `resources/js/pages/dashboard.tsx`, `resources/js/lib/utils.ts`, `resources/js/types/index.d.ts`
- Modify: `resources/views/app.blade.php` (root Inertia, ganti `welcome.blade.php`), `resources/css/app.css`
- Delete: `resources/views/welcome.blade.php`, `resources/js/app.js`
- Modify: `app/Http/Middleware/HandleInertiaRequests.php` (create via artisan), `bootstrap/app.php` (register middleware)

- [ ] **Step 1: Tambah dependency PHP Inertia**
  Run: `cd D:\laragon\www\hikangkasn; composer require inertiajs/inertia-laravel -W --no-interaction`
  Expected: `inertiajs/inertia-laravel` masuk `composer.json` require.

- [ ] **Step 2: Publish middleware Inertia**
  Run: `cd D:\laragon\www\hikangkasn; php artisan inertia:middleware --no-interaction`
  Expected: `app/Http/Middleware/HandleInertiaRequests.php` dibuat (tambahkan `declare(strict_types=1);`).

- [ ] **Step 3: Daftarkan middleware Inertia di `bootstrap/app.php`**
  Edit `bootstrap/app.php` web middleware append `\App\Http\Middleware\HandleInertiaRequests::class` (ikuti pola Laravel 13 yang ada). Simpan `declare(strict_types=1);` jika file baru/diubah konsisten.

- [ ] **Step 4: Pasang dependency frontend**
  Run: `cd D:\laragon\www\hikangkasn; npm install --save-dev @types/react @types/react-dom @vitejs/plugin-react typescript`
  Run: `cd D:\laragon\www\hikangkasn; npm install react react-dom @inertiajs/react clsx tailwind-merge class-variance-authority lucide-react`
  Expected: `package.json` berisi react, @inertiajs/react, typescript, @vitejs/plugin-react.

- [ ] **Step 5: Tulis config frontend**
  - `vite.config.js`: import `react()` plugin, input `resources/css/app.css` dan `resources/js/app.tsx`, keep `@tailwindcss/vite` + `laravel-vite-plugin`.
  - `tsconfig.json`: `jsx: react-jsx`, `moduleResolution: bundler`, `strict: true`, paths `@/*` -> `resources/js/*`, include `resources/js`.
  - `package.json` scripts tetap `build: vite build`, `dev: vite`.

- [ ] **Step 6: Buat root Inertia & entry React**
  - `resources/views/app.blade.php`: HTML shell dengan `@viteReactRefresh`, `@vite(['resources/css/app.css','resources/js/app.tsx'])`, `@inertiaHead`, `@inertia`.
  - `resources/js/app.tsx`: `createInertiaApp` dengan `resolvePageComponent` dari `./pages/**/*.tsx`, hydrate/render React 19.
  - `resources/js/lib/utils.ts`: export `cn(...inputs)` pakai `clsx` + `tailwind-merge`.
  - `resources/js/types/index.d.ts`: tipe minimal `User`/`PageProps`.
  - Hapus `resources/views/welcome.blade.php` dan `resources/js/app.js` (diganti).

- [ ] **Step 7: Buat halaman minimal**
  - `resources/js/pages/welcome.tsx`: halaman publik sederhana (nama app, link login/dashboard) bergaya bersih Tailwind.
  - `resources/js/pages/dashboard.tsx`: halaman admin sederhana (judul Dashboard, user name dari props) memakai layout wrapper sederhana.
  Pastikan tidak ada teks marketing/buzzword; UI fungsional.

- [ ] **Step 8: Build frontend**
  Run: `cd D:\laragon\www\hikangkasn; npm run build`
  Expected: build sukses, manifest terbit.

### Task 3: Routes, auth wiring minimal, dan render Inertia

**Files:**
- Modify: `routes/web.php`
- Modify/Create: `app/Http/Controllers/DashboardController.php` (atau closure sederhana) â€” pilih yang konsisten; minimal controller kecil dengan `declare(strict_types=1);`
- Modify: `bootstrap/app.php` (jika perlu alias middleware)

- [ ] **Step 1: Route web**
  - `GET /` -> `Inertia::render('welcome')`.
  - `GET /dashboard` -> `Inertia::render('dashboard')` dilindungi `auth` + `verified` (atau `auth` saja jika verifikasi belum diset; pilih aman: `auth`). Nama route `dashboard`.

- [ ] **Step 2: Pastikan redirect auth konsisten**
  Jika starter kit auth belum ada penuh, jangan bangun auth kustom; cukup pastikan `/dashboard` butuh auth (mengarah ke `/login` jika route ada, atau definisikan route login placeholder yang merender halaman Inertia login sederhana HANYA jika diperlukan agar redirect tidak error). Prefer: gunakan struktur route yang sudah disediakan paket auth bila ada; jika tidak ada, buat halaman Inertia `auth/login.tsx` statis placeholder dan route `GET /login` bernama `login` (tanpa logika auth penuh â€” catat sebagai batas M0, M1 yang melengkapi).

- [ ] **Step 3: Verifikasi route**
  Run: `cd D:\laragon\www\hikangkasn; php artisan route:list --path=dashboard --no-ansi`
  Expected: route dashboard ada dengan middleware auth.

### Task 4: Konfigurasi MySQL & migrasi

**Files:**
- Modify: `.env`, `.env.example`
- (No code change) DB `hikangkasn`

- [ ] **Step 1: Set env MySQL**
  Edit `.env` dan `.env.example`:
  - `APP_NAME="Hikangkasn"`
  - `DB_CONNECTION=mysql`
  - `DB_HOST=127.0.0.1`
  - `DB_PORT=3306`
  - `DB_DATABASE=hikangkasn`
  - `DB_USERNAME=root`
  - `DB_PASSWORD=` (kosong default Laragon; jangan isi secret nyata)
  Pertahankan key/setting lain.

- [ ] **Step 2: Pastikan database ada**
  Run: `cd D:\laragon\www\hikangkasn; php artisan db:show --no-ansi` (jika gagal karena DB belum ada, buat DB: `php -r`/mysql tidak diasumsikan; gunakan `php artisan tinker --execute` tidak tepat. Gunakan query create DB via PDO one-liner:)
  Run: `php -r "$pdo=new PDO('mysql:host=127.0.0.1;port=3306','root',''); $pdo->exec('CREATE DATABASE IF NOT EXISTS hikangkasn CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci'); echo 'ok';"`
  Expected: `ok`.

- [ ] **Step 3: Migrasi**
  Run: `cd D:\laragon\www\hikangkasn; php artisan migrate --force --no-interaction`
  Expected: migrasi default Laravel sukses.

- [ ] **Step 4: Smoke test DB**
  Run: `cd D:\laragon\www\hikangkasn; php artisan db:table users --no-ansi`
  Expected: tabel users tampil.

### Task 5: Struktur modul & base Action

**Files:**
- Create dirs: `app/Modules/{Core,Auth,Content,Media,Navigation,Seo,Settings,Themes,Plugins,Comments,Search,Api}`
- Create: `app/Modules/Core/Actions/Action.php`
- Create: `app/Modules/Core/CoreServiceProvider.php` (kosong, siap daftar binding)
- Modify: `bootstrap/providers.php` (daftarkan `App\Modules\Core\CoreServiceProvider::class`) bila dipakai

- [ ] **Step 1: Buat struktur folder modul**
  Buat folder per modul sesuai PRD (`Actions/` minimal; `Providers/` untuk Core). Gunakan `New-Item -ItemType Directory -Force`.

- [ ] **Step 2: Buat base Action contract**
  `app/Modules/Core/Actions/Action.php`:
  ```php
  <?php

  declare(strict_types=1);

  namespace App\Modules\Core\Actions;

  interface Action
  {
      // Marker contract for business actions. Concrete actions expose handle(...).
  }
  ```
  (Interface marker; signature `handle` bervariasi per action sehingga tidak dipaksakan di M0.)

- [ ] **Step 3: Buat CoreServiceProvider**
  `app/Modules/Core/CoreServiceProvider.php` extends `Illuminate\Support\ServiceProvider`, `declare(strict_types=1);`, method kosong `register/boot`. Daftarkan di `bootstrap/providers.php` jika pola project mendaftarkan provider di sana.

- [ ] **Step 4: Autoload check**
  Run: `cd D:\laragon\www\hikangkasn; composer dump-autoload -o --no-interaction; php artisan about --json --no-ansi | Select-Object -First 1`
  Expected: autoload sukses, artisan jalan.

### Task 6: Komponen admin dasar (shadcn-ready) & layout

**Files:**
- Create: `resources/js/components/admin/app-layout.tsx` (sidebar/header sederhana)
- Create: `resources/js/components/admin/page-header.tsx`
- Modify: `resources/js/pages/dashboard.tsx` pakai layout

- [ ] **Step 1: Layout admin minimal**
  Buat `AppLayout` dengan sidebar link (Dashboard) dan area konten; Tailwind util, tanpa warna hardcode aneh, gunakan token/kelas netral (`bg-background`, `text-foreground`, `border-border`) yang dipetakan di `app.css`.

- [ ] **Step 2: Token CSS dasar (shadcn-style variables)**
  Update `resources/css/app.css`: definisikan CSS variable tema terang (`--background`, `--foreground`, `--primary`, `--muted`, `--border`, `--ring`, `--radius`) dan mapping `@theme` Tailwind v4 minimal agar kelas `bg-background`/`text-foreground`/`border-border` berfungsi. Tanpa dark mode.

- [ ] **Step 3: Pakai layout di dashboard**
  `dashboard.tsx` memakai `AppLayout` + `PageHeader` (judul "Dashboard").

- [ ] **Step 4: Build**
  Run: `cd D:\laragon\www\hikangkasn; npm run build`
  Expected: sukses.

### Task 7: Pint, tests, verifikasi akhir

**Files:**
- Modify: file PHP yang tersentuh Pint
- Create/Modify: `tests/Feature/DashboardTest.php` (kecil)

- [ ] **Step 1: Test feature minimal**
  Buat `tests/Feature/DashboardTest.php`:
  - guest GET `/dashboard` redirect ke `/login` (atau 302).
  - GET `/` returns 200.
  Gunakan Pest style sesuai project.

- [ ] **Step 2: Jalankan test**
  Run: `cd D:\laragon\www\hikangkasn; php artisan test --compact`
  Expected: PASS.

- [ ] **Step 3: Pint**
  Run: `cd D:\laragon\www\hikangkasn; vendor/bin/pint --dirty --format agent`
  Lalu jika perlu: `vendor/bin/pint --test --format agent`
  Expected: bersih.

- [ ] **Step 4: Verifikasi akhir M0**
  Run: `cd D:\laragon\www\hikangkasn; php artisan migrate:status --no-ansi | Select-Object -First 5; npm run build`
  Expected: migrasi ran, build sukses.

- [ ] **Step 5: Cek artefak dipertahankan**
  Run: `cd D:\laragon\www\hikangkasn; Test-Path doc; Test-Path .agents; Test-Path docs\superpowers\specs\2026-12-08-m0-foundation-design.md`
  Expected: semua `True`.

## Notes / handoff

- M1 akan melengkapi auth nyata (Fortify/starter kit auth flow), roles/permissions (spatie), halaman Users/Roles. M0 hanya menyiapkan fondasi.
- Jika butuh komponen shadcn/ui lebih banyak, pasang via CLI shadcn pada M1 sesuai kebutuhan (YAGNI).
- Jangan jalankan commit kecuali diminta user.
