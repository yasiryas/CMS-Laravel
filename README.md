# CMS Laravel

CMS berbasis Laravel untuk mengelola halaman, artikel, layanan, dokter, menu, media, dan informasi rumah sakit. Proyek ini memakai tema publik RSU Sakina Idaman dan menyediakan panel admin serta API konten.

## Fitur

- Editor halaman dan artikel dengan section builder, revisi, jadwal publikasi, dan preview.
- Pengelolaan pengguna, peran, hak akses, menu, taksonomi, media, dan redirect.
- Metadata SEO, sitemap XML, robots.txt, serta cache halaman publik dengan versioning.
- Halaman publik untuk layanan, dokter, informasi, pendaftaran, dan kontak.
- API v1 untuk membaca dan mengelola entri.
- Catatan aktivitas admin dan perlindungan keamanan pada respons HTTP.

## Teknologi

- PHP 8.3 atau lebih baru
- Laravel 13
- MySQL 8+ atau SQLite
- Node.js 22+ dan npm
- React, Inertia, TypeScript, Tailwind CSS 4, dan Vite

## Instalasi lokal

Pastikan PHP memiliki ekstensi `ctype`, `curl`, `dom`, `fileinfo`, `filter`, `hash`, `mbstring`, `openssl`, `pdo`, `session`, `tokenizer`, dan `xml`. Untuk MySQL, aktifkan `pdo_mysql`; untuk SQLite, aktifkan `pdo_sqlite`.

```bash
git clone https://github.com/yasiryas/CMS-Laravel.git
cd CMS-Laravel
composer install
npm ci
cp .env.example .env
```

Di Windows PowerShell, ganti perintah penyalinan `.env` dengan:

```powershell
Copy-Item .env.example .env
```

Atur koneksi database di `.env` sebelum melanjutkan. Contoh MySQL:

```dotenv
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=cms_laravel
DB_USERNAME=root
DB_PASSWORD=
```

Buat database `cms_laravel`, lalu jalankan:

```bash
php artisan key:generate
npm run build
php artisan serve
```

Buka `http://127.0.0.1:8000/install` untuk migrasi database dan membuat akun administrator pertama. Setelah instalasi, masuk melalui `/login`. Pastikan `.env` tidak diunggah ke Git.

### Menjalankan mode pengembangan

Jalankan server Laravel dan Vite di terminal terpisah:

```bash
php artisan serve
npm run dev
```

### SQLite (opsional)

Buat file database, lalu atur `.env`:

```bash
touch database/database.sqlite
```

```dotenv
DB_CONNECTION=sqlite
DB_DATABASE=/path/absolut/ke/proyek/database/database.sqlite
```

Di PowerShell, buat file dengan `New-Item database/database.sqlite -ItemType File`. Isi `DB_DATABASE` dengan path absolut Windows yang sesuai.

## Akun dan data demo

Instalasi melalui `/install` adalah cara yang disarankan untuk membuat administrator. Seeder demo bersifat opsional. Jika menjalankannya, tentukan `ADMIN_SEED_PASSWORD` di `.env` terlebih dahulu, lalu gunakan:

```bash
php artisan db:seed
```

Seeder membuat akun `admin@cms.test`; gunakan sandi dari `ADMIN_SEED_PASSWORD`. Jangan gunakan akun atau sandi demo di lingkungan produksi.

## API

Semua endpoint API menggunakan prefix `/api/v1`.

| Metode | Endpoint | Akses | Fungsi |
| --- | --- | --- | --- |
| `GET` | `/api/v1/health` | Publik | Pemeriksaan status API |
| `GET` | `/api/v1/entries` | Publik | Daftar entri terbit |
| `GET` | `/api/v1/entries/{slug}` | Publik | Detail entri berdasarkan slug |
| `POST` | `/api/v1/admin/entries` | Sanctum | Membuat entri |
| `PATCH` | `/api/v1/admin/entries/{entry}` | Sanctum | Memperbarui entri |
| `DELETE` | `/api/v1/admin/entries/{entry}` | Sanctum | Menghapus entri |

## Pengujian

Jalankan test suite Pest:

```bash
php artisan test
```

Format kode PHP dengan Laravel Pint:

```bash
vendor/bin/pint
```

## Konfigurasi penting

- `APP_ENV=production` dan `APP_DEBUG=false` untuk server produksi.
- Gunakan `APP_KEY` yang unik dan jaga rahasianya.
- Atur koneksi database, session, cache, dan queue sesuai infrastruktur.
- Mail lokal memakai driver `log`. Untuk SMTP, atur `MAIL_MAILER`, `MAIL_SCHEME`, `MAIL_HOST`, `MAIL_PORT`, `MAIL_USERNAME`, `MAIL_PASSWORD`, dan `MAIL_FROM_ADDRESS` di `.env`.
- Pastikan direktori `storage` dan `bootstrap/cache` dapat ditulis oleh proses PHP.
- Untuk build produksi, jalankan `npm ci` dan `npm run build`; deploy isi `public/build` bersama aplikasi.

## Struktur proyek

- `app/Http/Controllers` — controller publik, admin, installer, dan API.
- `app/Models` — model Eloquent.
- `app/Modules/Themes` — data dan konfigurasi tema.
- `database/migrations` dan `database/seeders` — skema dan data awal.
- `resources/views/themes/default` — halaman publik Blade.
- `resources/js` — antarmuka admin React/Inertia.
- `routes/web.php` dan `routes/api.php` — rute web dan API.
