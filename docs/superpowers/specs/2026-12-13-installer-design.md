# Installer Web ala WordPress — Design

Tanggal: 2026-12-13
Status: Disetujui user 2026-12-13 (database berisi instalasi → blokir, tanpa hapus data dari browser)
Ruang lingkup: installer web bertahap untuk instalasi lokal (Laragon), MySQL.

## Intent & why

Saat ini instalasi masih manual: `.env` harus benar sebelum `/install` dibuka, dan halaman install hanya menampilkan cek requirement + form admin dalam satu layar. Tujuannya membuat pengalaman seperti WordPress: buka situs di browser, ikuti wizard, isi database dan akun admin, selesai tanpa menyentuh CLI.

Target pemakai: developer/operator yang memasang salinan CMS ini di Laragon (lokal) dulu. Desain tetap aman untuk hosting lain, tetapi shared hosting tanpa CLI bukan target tahap ini.

## Goals

1. Wizard bertahap di `/install`: selamat datang + requirement → database → situs & admin → proses → selesai.
2. Database dikonfigurasi dari browser: tes koneksi, pesan error spesifik, opsi buat database, tulis `.env` sendiri (termasuk `APP_KEY`).
3. Deteksi kondisi berbahaya: database sudah berisi tabel, instalasi sudah pernah selesai, langkah dilompati.
4. Proses instalasi menjalankan migrasi, seeder peran/izin + tipe konten, membuat admin pertama, menyimpan pengaturan situs, lalu mengunci installer.
5. Dapat diuji dengan Pest tanpa menyentuh `.env`/database sungguhan.

## Non-goals

- Pilihan bahasa installer / multi-locale. Belum ada file terjemahan; UI installer berbahasa Indonesia, sama seperti aplikasi.
- Driver DB selain MySQL (SQLite/PostgreSQL) di wizard.
- Menjalankan `composer install` / `npm run build` dari browser. `vendor/` dan `public/build` harus sudah ada (dicek di requirement).
- Auto-login setelah instalasi. Halaman selesai menyediakan tombol masuk.
- Instalasi tema/plugin, update, atau fitur WP lain di luar setup.

## Anti-goals (dianggap gagal walau teknis jalan)

- Menimpa data pengguna pada database yang sudah berisi instalasi lain tanpa peringatan eksplisit.
- Menyimpan password admin di session/file.
- Installer tetap terbuka setelah selesai.
- Pesan error generik "koneksi gagal" tanpa membedakan kredensial salah, host mati, dan database tidak ada.

## Constraints & temuan

- `.env.example` memakai `SESSION_DRIVER=database`, `CACHE_STORE=database`, `QUEUE_CONNECTION=database`. Sebelum database ada, halaman install akan error. Solusi: middleware yang dipasang **sebelum** `StartSession` memaksa `file`/`sync` selama belum terpasang (`prepend` pada grup `web`).
- `EnsureCmsInstalled` + `CachePublicPages` sudah ada; `CachePublicPages` sudah mengecualikan `install*`.
- `@vite` membutuhkan `public/build/manifest.json`; sudah ada dan harus ikut saat distribusi.
- Login memakai email (Fortify `username => email`). Akun admin: nama, email, password.
- `Setting` menyimpan `site_name`, `tagline`, dan `timezone` (dipakai form admin). `config/app.php` masih hardcode `timezone => 'UTC'`; akan diubah membaca `APP_TIMEZONE`.
- Seeder demo (`SakinaIdamanSeeder`) mengisi konten rumah sakit; tidak dijalankan default.

## Approaches

1. **(Dipilih, disetujui user) Wizard Blade multi-halaman.** State langkah di session, POST per langkah. Paling dekat WordPress, tahan refresh/back, tanpa syarat JS. Trade-off: reload tiap langkah.
2. SPA React/Inertia dengan stepper. Lebih mulus, tetapi butuh aset ter-build dan state/validasi lebih rumit di kondisi tanpa DB. Ditolak.
3. Hybrid Blade + `fetch` per langkah. UX lebih halus, tetapi menambah ketergantungan JS di halaman paling rapuh. Ditolak.

## Flow & route

| Method | URI | Nama | Fungsi |
|---|---|---|---|
| GET | `/install` | `install.show` | Halaman selamat datang + requirement; siapkan `.env` + `APP_KEY` |
| POST | `/install/requirements` | `install.requirements` | Validasi semua requirement wajib lolos, tandai session |
| GET | `/install/database` | `install.database.show` | Form DB, prefill dari env saat ini |
| POST | `/install/database` | `install.database.store` | Tes koneksi, deteksi tabel lama, tulis `.env`, tandai session |
| POST | `/install/database/create` | `install.database.create` | Buat database yang belum ada (aksi eksplisit, regex nama DB) |
| GET | `/install/site` | `install.site` | Form situs + akun admin (butuh flag DB) |
| POST | `/install/run` | `install.run` | Jalankan migrasi/seeder/admin/lock (butuh flag DB) |
| GET | `/install/complete` | `install.complete` | Halaman selesai (hanya jika sudah terpasang) |

Guard per langkah: jika flag prasyarat belum ada → redirect ke langkah paling awal yang belum selesai, dengan pesan. Jika sudah terpasang → semua route install redirect `home` (kecuali `complete` yang redirect `home` juga bila belum terpasang).

## Data & session

Key session (tanpa data sensitif):
- `install.requirements_ok` (bool)
- `install.database_ok` (bool)
- `install.drop_existing` (bool, diset saat konfirmasi tabel lama)

Password admin **tidak** masuk session: form situs+admin di-POST sekali ke `install.run`. Password DB hidup hanya di request → ditulis ke `.env`.

`.env` ditulis dua tahap:
1. Langkah database: `DB_CONNECTION=mysql`, `DB_HOST`, `DB_PORT`, `DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD`, `APP_URL`, `APP_KEY` (jika belum ada). Driver session/cache/queue sengaja tetap `file`/`file`/`sync`.
2. Setelah instalasi sukses: `APP_NAME`, `APP_TIMEZONE`, `SESSION_DRIVER=database`, `CACHE_STORE=database`, `QUEUE_CONNECTION=database`.

Penulisan memakai penggantian baris per key (bukan menimpa seluruh file), mempertahankan komentar/urutan, backup ke `storage/app/install/env-<timestamp>.bak`, lalu `config:clear` + update config runtime + `DB::purge()`. File `.env` di-`chmod 0600` bila OS mendukung.

## Komponen

`app/Support/Install/`:
- `InstallationStatus` — `isInstalled()`: **hanya** file lock `storage/app/cms_installed` (sumber kebenaran). `hasExistingUsers()` dan `tableCount()` dipakai langkah database untuk mendeteksi instalasi/isi lama pada database target; tidak dibuat fallback "users ada = terpasang" agar instalasi setengah jadi bisa dilanjutkan. Menggantikan static `InstallController::isInstalled()`; middleware memakai class ini.
- `RequirementChecker` — daftar requirement berkategori (wajib/opsional), dipakai controller dan halaman.
- `EnvironmentFile` — `ensureExists()`, `generateAppKey()`, `set(array $values)`, path bisa di-inject untuk test.
- `DatabaseConnectionTester` — PDO langsung dengan form values; hasil/exception terklasifikasi (`ConnectionFailed`, `UnknownDatabase`, `ExistingTables`), `createDatabase()`, `tableCount()`.
- `InstallLock` — path bisa di-inject; `write()`, `exists()`.
- `Installer` — orkestrasi `db:wipe` (bila dikonfirmasi) → `migrate --force` → seed `RolePermissionSeeder` + `ContentTypeSeeder` → buat admin + role Admin + `email_verified_at` → `SakinaIdamanSeeder` (bila dicentang, butuh user) → simpan Setting → tulis `.env` final → tulis lock → bersihkan cache. Idempotent dan bisa diulang bila gagal di tengah. Jika email admin sudah ada **dan** lock belum ada **dan** session `database_ok` aktif, baris itu dianggap admin sisa percobaan sebelumnya: nama/password diperbarui dan role Admin dipastikan; selain itu tidak pernah menimpa user yang ada.
- `InstallerException` — pesan siap tampil.

Middleware baru `App\Http\Middleware\PrepareInstallerEnvironment`, di-`prepend` ke grup `web` sehingga berjalan **sebelum `EncryptCookies` dan `StartSession`**. Untuk setiap request non-install dan bukan unit test, middleware ini:
1. menyalin `.env.example` → `.env` bila `.env` belum ada;
2. membuat `APP_KEY` bila kosong dan menulisnya segera (juga `config(['app.key' => ...])` agar encrypter bisa resolve di request yang sama);
3. set `session.driver=file`, `cache.default=file`, `queue.default=sync`;
4. lanjut.

Tanpa langkah 1–2, request pertama ke `/` maupun `/install` akan gagal `MissingAppKeyException` sebelum controller sempat membuat key. Test middleware menutup kasus `.env` tidak ada dan `APP_KEY` kosong.

Controller `InstallController` menjadi tipis: validasi request, panggil komponen, atur session/redirect. View di `resources/views/install/`: `layout.blade.php`, `welcome.blade.php`, `database.blade.php`, `site.blade.php`, `complete.blade.php`; `install.blade.php` lama dihapus.

## Requirement yang dicek

Wajib: PHP ≥ 8.3; ekstensi `pdo_mysql`, `mbstring`, `openssl`, `fileinfo`, `ctype`, `curl`, `tokenizer`, `xml`, `json`; folder writable: root (untuk `.env`), `bootstrap/cache`, `storage`, `storage/app`, `storage/framework`, `storage/logs`; `public/build/manifest.json` ada. Opsional: `intl`. DB **tidak** dicek di sini (pindah ke langkah database).

## Langkah DB

Field: host, port, nama database, username, password, checkbox "Hapus tabel lama" (muncul hanya bila ada tabel dan belum terpasang). Prefill dari env aktif, password tidak di-prefill.

Alur POST:
1. Validasi format.
2. Tes koneksi ke **nilai yang disubmit** (bukan env aktif dulu) ke server + database. Error dipetakan: host/port (2002/2003), kredensial (1045), database tidak ada (1049 → tampilkan tombol buat database), akses ditolak (1044).
3. Jika database target berisi user: perilaku mengikuti keputusan "database sudah terpasang" di bawah (halaman blokir atau konfirmasi hapus). Jika berisi tabel tanpa user: wajib centang konfirmasi hapus; selain itu blokir dengan jumlah tabel. Pengecekan dilakukan sebelum `.env` ditulis.
4. Tulis `.env`, update config runtime, tandai session `database_ok`, redirect ke langkah situs. Mulai titik ini sampai lock ditulis, guard instalasi memakai lock (bukan isi tabel), sehingga alur lanjut/ulang tetap bisa jalan.
5. POST pembuatan database hanya untuk nama `^[A-Za-z0-9_]+$` dan kredensial yang bisa terhubung ke server.

### Keputusan: database sudah berisi instalasi

Jika tabel `users` target sudah berisi baris, installer **memblokir** (dipilih user, opsi paling aman). Halaman menampilkan "Instalasi sudah terdeteksi di database ini", tautan ke situs, dan instruksi menghapus tabel secara manual (mis. `php artisan db:wipe`). Checkbox hapus tabel hanya muncul untuk database berisi tabel **tanpa** user (sisa percobaan gagal). Tidak ada jalur destruktif dari browser untuk instalasi yang sudah punya user. `db:wipe` hanya mungkin dipanggil lewat konfirmasi untuk kasus tabel tanpa user.

## Langkah situs & admin

Field: nama situs, tagline (opsional), URL situs (prefill `request()->root()`, validasi http/https tanpa slash akhir), timezone (default `Asia/Jakarta`), impor konten contoh (checkbox, default mati), nama admin, email admin, password + konfirmasi (min 8). URL disimpan ke `APP_URL`; situs/tagline/timezone ke `Setting`.

## Proses & keamanan

- `Cache::lock('cms.install', 120)` mencegah dua proses paralel.
- Jika `isInstalled()` true saat run → tolak.
- Setelah sukses: `session()->regenerate()`, tulis lock, redirect `install.complete`.
- Rate limit POST install (`throttle:20,1`).
- Password admin di-hash oleh cast `hashed` model User.
- Jika run gagal: lock tidak ditulis, error ditampilkan di halaman situs dengan data form dipertahankan (kecuali password), bisa diulang.
- `.env` hasil akhir tidak memuat password DB di halaman; tidak pernah di-log.

## UI

Layout tunggal dengan stepper 3 langkah + layar selesai, memakai token Tailwind yang sudah ada (`rounded-lg border bg-background`, `text-muted-foreground`, `bg-primary`). Tabel requirement dua kolom dengan status OK/Gagal dan alasan. Tombol "Lanjut" nonaktif jika requirement wajib gagal. Halaman selesai: ringkasan nama situs, tautan "Masuk ke dashboard" (`login`), "Buka situs" (`home`), dan keterangan bahwa installer terkunci.

## Verifikasi

- `php artisan test --compact tests/Feature/Install/` hijau; `php artisan test --compact` tetap hijau.
- Test menutup: middleware membuat `.env` + `APP_KEY` saat keduanya tidak ada dan request pertama tidak gagal; requirement gagal memblokir; akses langkah tanpa prasyarat redirect; error koneksi terpetakan; `.env` ditulis lewat fake (`EnvironmentFile`/`DatabaseConnectionTester`/`InstallLock` di-bind sebagai instance temp); password tidak ada di session; run sukses membuat admin+Admin role+setting+lock dan admin dibuat **sebelum** demo seed; run gagal setelah admin dibuat tidak menulis lock dan bisa diulang (admin sisa diperbarui, bukan diduplikasi); database target berisi user diblokir sesuai keputusan; `db:wipe` hanya dipanggil saat konfirmasi valid; installer terkunci setelah selesai.
- `vendor/bin/pint --dirty --format agent` bersih.
- `npm run build` tidak wajib (tidak ada perubahan frontend React), tetapi `public/build` tetap requirement.

## Risiko & mitigasi

- **Menimpa database salah saat wipe:** deteksi memakai koneksi target sebelum `.env` ditulis; hapus tabel hanya setelah konfirmasi eksplisit; database yang sudah berisi user diblokir (lihat keputusan terbuka).
- **`.env` hilang/rusak:** backup otomatis sebelum setiap penulisan; `.env.example` disalin bila belum ada.
- **Config ter-cache membuat `.env` baru diabaikan:** `config:clear` sebelum/sesudah penulisan.
- **Instalasi setengah jadi** (mis. mati setelah migrasi): flag `database_ok` tetap ada, lock belum ditulis, `migrate`/`firstOrCreate`/`updateOrCreate` aman diulang.
- **Test mengubah `.env` asli:** semua akses file/lock/DB dibungkus komponen yang bisa di-fake; test memakai path temp.
