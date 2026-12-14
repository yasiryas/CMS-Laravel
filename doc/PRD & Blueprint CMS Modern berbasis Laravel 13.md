# PRD & Blueprint: CMS Modern berbasis Laravel 13

Dokumen kerja untuk membangun CMS "mirip WordPress tapi lebih modern". Nama kerja proyek: **Hikangkasn** (ganti sesuka Anda). Versi dokumen 1.0.

## 1. Ringkasan Proyek

**Visi.** CMS open-source yang punya kemudahan WordPress (editor, tema, plugin, media, SEO) tetapi dibangun di atas stack modern: Laravel 13, PHP 8.3+, arsitektur modular, admin panel cepat, API-first, dan keamanan bawaan yang ketat.

**Masalah yang diselesaikan.**

- WordPress sulit dikustomisasi secara bersih (kode campur, global state, plugin berkualitas tidak merata).
- Developer Laravel tidak punya CMS yang idiomatik dan mudah diperluas dengan Eloquent, Queue, dan Policy.
- Kebutuhan headless (API) sering menjadi tambahan, bukan fondasi.

**Pembeda utama.**

1. Laravel-native: semua fitur dibuat dengan konvensi Laravel, bukan sistem sendiri.
2. API-first: setiap konten otomatis tersedia lewat REST (JSON:API) untuk frontend headless.
3. Content type dinamis (custom post type + custom field) tanpa coding.
4. Plugin & tema berbasis package Composer/Service Provider, bukan hook global.
5. Editor blok modern (TipTap) dengan penyimpanan JSON terstruktur.

**Catatan versi (diverifikasi Desember 2026).** Laravel 13 dirilis 17 Maret 2026, membutuhkan PHP minimal 8.3, dan mendapat bug fix sampai Q3 2027. Laravel 14 diperkirakan Q1 2027 dan akan membutuhkan PHP 8.4. Rencanakan kode agar mudah naik versi.

## 2. Target Pengguna dan Persona

| Persona | Kebutuhan utama |
| --- | --- |
| Admin situs | Kelola pengguna, pengaturan, tema, plugin, backup |
| Editor | Tulis, jadwalkan, dan publikasikan konten dengan cepat |
| Penulis/Kontributor | Menulis draft, diajukan untuk review |
| Developer | Membuat tema, plugin, content type, dan integrasi API |
| Pengunjung | Halaman cepat, SEO baik, bisa komentar/mencari |

## 3. Tujuan dan Non-Tujuan

**Tujuan MVP**

- Satu situs (single-tenant) dengan blog, halaman statis, kategori/tag, media, menu, dan pengguna berperan.
- Admin panel responsif dengan editor blok.
- Sistem tema (Blade + Tailwind) yang bisa diganti dari admin.
- SEO dasar: meta tag, sitemap.xml, robots, Open Graph, slug otomatis.
- API publik read-only untuk konten terpublikasi.

**Bukan tujuan MVP**

- Marketplace plugin/tema online.
- Multi-tenant/multisite.
- Page builder drag-and-drop visual penuh.
- E-commerce.

## 4. Kebutuhan Fungsional

Prioritas: **P0** wajib MVP, **P1** fase 2, **P2** fase 3.

### 4.1 Autentikasi dan Pengguna

- P0: login, logout, reset password, verifikasi email, remember me.
- P0: peran bawaan Admin, Editor, Author, Contributor; izin granular per aksi.
- P0: profil pengguna (avatar, bio).
- P1: 2FA (TOTP), manajemen sesi aktif, login sosial opsional.
- P1: log aktivitas pengguna.

### 4.2 Konten (Entries)

- P0: CRUD Post dan Page dengan status draft, pending review, scheduled, published, archived.
- P0: slug unik otomatis, dapat diedit; riwayat revisi dengan tombol restore.
- P0: kategori (hierarkis) dan tag.
- P0: gambar unggulan, excerpt, penulis, tanggal terbit terjadwal.
- P0: soft delete dan tempat sampah.
- P1: **Content Type kustom** (misal Produk, Portofolio) dengan custom field (teks, angka, tanggal, gambar, relasi, repeater, select).
- P1: taksonomi kustom, duplikasi konten, bulk action.
- P2: workflow persetujuan multi-tahap, terjemahan multi-bahasa.

### 4.3 Editor

- P0: editor blok berbasis TipTap: paragraf, heading, daftar, kutipan, gambar, tabel, embed video, kode, tombol, pemisah.
- P0: konten disimpan sebagai JSON (kolom `content`) dan dirender ke HTML di server, dengan sanitasi.
- P0: autosave draft dan pengingat perubahan belum tersimpan.
- P1: blok kustom yang didaftarkan oleh tema/plugin; reusable blocks.

### 4.4 Media Library

- P0: unggah drag-and-drop, folder, pencarian, metadata (alt text, caption).
- P0: konversi otomatis ke WebP/AVIF, thumbnail responsif lewat queue.
- P0: validasi tipe dan ukuran, penyimpanan lewat filesystem disk (lokal atau S3).
- P1: crop/fokus gambar, penggantian file tanpa mengubah URL.

### 4.5 Navigasi dan Tampilan

- P0: menu (header, footer) dengan drag-and-drop, item dari halaman/kategori/URL kustom.
- P0: tema aktif, pengaturan tema, halaman beranda statis atau daftar post.
- P1: widget area, pengaturan warna/font lewat "theme options".

### 4.6 SEO dan Performa

- P0: meta title/description, canonical, Open Graph, Twitter Card, JSON-LD Article.
- P0: sitemap.xml otomatis, robots.txt, redirect manager (301/302).
- P0: cache halaman publik (full-page atau fragment) dengan invalidasi saat konten berubah.
- P1: analisis SEO sederhana di editor, breadcrumb.

### 4.7 Komentar dan Interaksi

- P1: komentar bertingkat, moderasi, anti-spam (honeypot + throttle, opsional Akismet/Turnstile).
- P1: formulir kontak/builder form sederhana dengan penyimpanan submission.

### 4.8 Pencarian

- P0: pencarian dasar (database full-text).
- P1: Laravel Scout dengan Meilisearch; P2: pencarian semantik memakai fitur vector search Laravel 13.

### 4.9 Plugin dan Tema

- P0: tema = folder/package dengan manifest `theme.json`, layout Blade, aset Vite.
- P1: plugin = package Composer dengan Service Provider, manifest `plugin.json`, migrasi sendiri, aktif/nonaktif dari admin.
- P1: sistem event dan filter (lewat Laravel Events) sebagai titik ekstensi resmi.

### 4.10 Sistem

- P0: halaman Settings (nama situs, logo, zona waktu, bahasa, email).
- P0: installer web (cek requirement, setup DB, buat admin pertama).
- P1: backup terjadwal, health check, import/export konten (termasuk impor dari WordPress WXR).
- P2: fitur AI opsional (ringkasan, saran judul, alt text otomatis) memakai Laravel AI SDK.

## 5. Kebutuhan Non-Fungsional

- **Performa:** TTFB halaman publik tercache < 200 ms; skor Lighthouse mobile â‰¥ 90 pada tema bawaan.
- **Keamanan:** mengikuti OWASP Top 10; CSRF, XSS (sanitasi HTML), rate limiting login, hash password Argon2/bcrypt, header keamanan (CSP, HSTS), audit log aksi admin.
- **Skalabilitas:** stateless, siap queue worker dan cache Redis, penyimpanan media di S3.
- **Aksesibilitas:** WCAG 2.1 AA untuk tema bawaan dan admin.
- **Kompatibilitas:** MySQL 8 / MariaDB 10.6+ / PostgreSQL 15+, PHP 8.3 sampai 8.5.
- **Kualitas kode:** coverage test â‰¥ 70% pada domain inti, PHPStan level 8, Pint.
- **I18n:** semua string lewat file lang; bahasa awal Indonesia dan Inggris.

## 6. Tech Stack yang Direkomendasikan

| Lapisan | Pilihan | Alasan |
| --- | --- | --- |
| Framework | Laravel 13, PHP 8.3+ | Versi terbaru, dukungan atribut PHP, AI SDK, JSON:API resources |
| Database | PostgreSQL atau MySQL 8 | JSON column untuk konten blok dan custom field |
| Admin panel | **Inertia 3 + React 19 + shadcn/ui** (starter kit React resmi Laravel) + Tailwind CSS v4 | Komponen siap pakai (sidebar, tabel, dialog, form) yang kodenya dimiliki proyek, gaya mirip shadcn/ui |
| Interaktivitas | React 19 + TypeScript | Ekosistem komponen terbesar untuk gaya shadcn/ui; satu bahasa di seluruh admin |
| Editor | TipTap (komponen React kustom) | Output JSON, extensible |
| Frontend tema | Blade + Tailwind CSS + Vite | Sederhana, SEO-friendly, cepat |
| Auth | Laravel built-in + Fortify/starter kit | Standar resmi |
| Peran/izin | spatie/laravel-permission | Matang dan teruji |
| Media | spatie/laravel-medialibrary atau modul sendiri | Konversi gambar dan koleksi siap pakai |
| Log aktivitas | spatie/laravel-activitylog | Audit dan revisi |
| Pencarian | Laravel Scout + Meilisearch | Cepat dan typo-tolerant |
| Queue/Cache | Redis + Horizon | Konversi media, email, invalidasi cache |
| Testing | Pest, Larastan, Pint | Standar modern |
| Deploy | Docker (Laravel Sail untuk dev), GitHub Actions | Konsisten |

**Penting:** sebelum memasang tiap package, periksa di Packagist/README bahwa sudah mendukung Laravel 13. Jika ada yang belum, tunda atau gunakan alternatif.

## 7. Arsitektur

**Pendekatan:** modular monolith. Setiap domain berada di modul sendiri dalam `app/Modules` (atau `modules/` sebagai package lokal), dengan Service Provider masing-masing.

```text
app/
  Core/                # kontrak, helper, trait bersama
  Modules/
    Auth/              # user, peran, 2FA
    Content/           # entry, revisi, taksonomi, content type
    Media/             # file, folder, konversi
    Navigation/        # menu
    Seo/               # meta, sitemap, redirect
    Settings/          # pengaturan situs (key-value)
    Themes/            # loader tema
    Plugins/           # loader plugin
    Comments/
    Search/
    Api/               # controller dan resource JSON:API
  Http/Admin/            # resource admin per modul
themes/
  default/
    theme.json
    resources/views/
    resources/css|js/
plugins/
  contoh-plugin/
    plugin.json
    src/
database/migrations/
tests/
docs/                  # PRD ini, ADR, panduan
```

**Struktur dalam satu modul**

```text
Content/
  Models/  Actions/  DTO/  Enums/  Events/  Listeners/
  Policies/  Http/Controllers/  Http/Resources/  Providers/
  routes.php  database/migrations/
```

**Prinsip desain**

1. **Action classes** untuk logika bisnis (`PublishEntry`, `CreateRevision`), controller dan halaman Inertia tetap tipis.
2. **Enum** untuk status (`EntryStatus`), **Policy** untuk otorisasi.
3. **Event** untuk titik ekstensi: `EntryPublished`, `MediaUploaded`, `ThemeActivated`.
4. **Observer** untuk revisi, cache invalidation, dan sitemap.
5. **Atribut PHP** Laravel 13 dipakai untuk konfigurasi model dan middleware bila nyaman.
6. Konten tampil lewat **ViewModel/Resource** sehingga tema tidak mengakses model mentah.

**Alur render halaman publik**

1. Request masuk ke route catch-all `/{path}` yang dicek ke tabel `entries` (slug) dan `redirects`.
2. Resolver memilih template tema (`single`, `page`, `archive`, atau template khusus content type).
3. Konten JSON dirender ke HTML oleh `BlockRenderer`, hasilnya dicache.
4. Respons dikirim dengan header cache dan meta SEO dari modul Seo.

## 8. Skema Database (Inti)

Gunakan ULID atau BIGINT auto-increment; rekomendasi: BIGINT untuk tabel internal, slug untuk URL publik.

| Tabel | Kolom penting |
| --- | --- |
| `users` | id, name, email, password, avatar\_path, two\_factor\_\*, last\_login\_at |
| `roles`, `permissions`, pivot | dari spatie/laravel-permission |
| `content_types` | id, handle (post, page, produk), name, fields (json), has\_archive, route\_pattern, icon |
| `entries` | id, content\_type\_id, author\_id, parent\_id, title, slug, excerpt, content (json), fields (json), status, featured\_media\_id, published\_at, scheduled\_at, template, deleted\_at, timestamps |
| `entry_revisions` | id, entry\_id, user\_id, snapshot (json), note, created\_at |
| `taxonomies` | id, handle (category, tag), name, hierarchical |
| `terms` | id, taxonomy\_id, parent\_id, name, slug, description |
| `entry_term` | entry\_id, term\_id |
| `media` | id, folder\_id, disk, path, filename, mime, size, width, height, alt, caption, conversions (json), uploader\_id |
| `media_folders` | id, parent\_id, name |
| `menus`, `menu_items` | menu: id, handle, name; item: menu\_id, parent\_id, label, type, target\_id/url, sort |
| `settings` | key, value (json), group |
| `seo_meta` | morphs (seoable), title, description, canonical, og\_image\_id, robots, schema (json) |
| `redirects` | id, from\_path, to\_path, status\_code, hits |
| `comments` | id, entry\_id, parent\_id, user\_id nullable, author\_name, author\_email, body, status, ip\_hash |
| `plugins`, `themes` | handle, version, active, options (json) |
| `activity_log` | dari spatie/laravel-activitylog |

**Indeks penting:** unik `(content_type_id, slug)`, indeks `(status, published_at)`, full-text pada `title, excerpt`.

## 9. Peran dan Izin

| Aksi | Admin | Editor | Author | Contributor |
| --- | :-: | :-: | :-: | :-: |
| Kelola pengguna/pengaturan/plugin/tema | âœ“ |  |  |  |
| Kelola semua konten | âœ“ | âœ“ |  |  |
| Terbitkan konten sendiri | âœ“ | âœ“ | âœ“ |  |
| Tulis draft/ajukan review | âœ“ | âœ“ | âœ“ | âœ“ |
| Kelola media | âœ“ | âœ“ | milik sendiri |  |
| Moderasi komentar | âœ“ | âœ“ |  |  |

Nama izin memakai pola `entry.create`, `entry.publish`, `entry.publish.others`, `media.delete`, `settings.manage`, dan seterusnya.

## 10. API

Prefiks `/api/v1`, format JSON:API (Laravel 13 menyediakan JSON:API resources bawaan).

| Endpoint | Fungsi | Akses |
| --- | --- | --- |
| `GET /entries?filter[type]=post&include=author,terms` | Daftar konten terbit, paginasi | Publik |
| `GET /entries/{slug}` | Detail konten | Publik |
| `GET /taxonomies/{handle}/terms` | Daftar term | Publik |
| `GET /menus/{handle}` | Struktur menu | Publik |
| `GET /search?q=` | Pencarian | Publik |
| `POST /comments` | Kirim komentar | Publik + throttle |
| `POST/PATCH/DELETE /admin/entries` | Kelola konten | Token (Sanctum) |

Aturan: versi API di URL, rate limit per IP/token, cache respons publik, dokumentasi otomatis (Scramble atau Scribe).

## 11. Sistem Tema dan Plugin

**Tema (`theme.json`)**

```json
{
  "handle": "default",
  "name": "Default",
  "version": "1.0.0",
  "supports": ["menus", "widgets", "dark-mode"],
  "templates": ["home", "single", "page", "archive", "search", "404"],
  "blocks": []
}
```

- Resolusi view: `themes/{aktif}/resources/views` lalu fallback ke view inti.
- Aset dibangun dengan Vite per tema (`npm run build`).
- Tema anak (child theme) lewat kunci `parent` di manifest.

**Plugin (`plugin.json`)**

```json
{
  "handle": "contoh-plugin",
  "name": "Contoh Plugin",
  "version": "1.0.0",
  "provider": "Plugins\\Contoh\\ContohServiceProvider",
  "requires": { "core": "^1.0" }
}
```

- Plugin didaftarkan lewat Service Provider; migrasi dan route dimuat hanya saat aktif.
- Titik ekstensi: Event Laravel, registry blok, registry menu admin, registry field type.
- Plugin wajib lolos pengecekan kompatibilitas versi inti sebelum diaktifkan.

## 12. Keamanan

- Sanitasi HTML hasil editor dengan allowlist (mis. HTMLPurifier) sebelum disimpan atau dirender.
- Unggah file: validasi MIME sebenarnya, ubah nama file, larang eksekusi di folder upload.
- Rate limit login dan komentar; lockout bertahap.
- Semua aksi admin tercatat di activity log.
- Secret hanya lewat `.env`; `APP_DEBUG=false` di produksi.
- Dependabot/Renovate dan `composer audit` di CI.
- Backup database dan media terenkripsi.

## 13. Roadmap dan Milestone

Estimasi untuk 1 sampai 2 developer. Sesuaikan dengan kapasitas Anda.

### Milestone 0: Fondasi (minggu 1)

- [ ] Repo, `laravel new`, PHP 8.3+, Docker/Sail, Pint, Larastan, Pest, GitHub Actions
- [ ] Struktur modul, base class Action, konvensi penamaan, ADR pertama
- [ ] Pasang starter kit React (Inertia 3, shadcn/ui, Tailwind v4) dan atur layout admin

### Milestone 1: Auth dan Pengguna (minggu 2)

- [ ] Login/reset/verifikasi, roles dan permissions, seeder Admin
- [ ] Halaman admin Users dan Roles (Inertia + shadcn/ui), policy dasar

### Milestone 2: Konten Inti (minggu 3 sampai 5)

- [ ] Migrasi `content_types`, `entries`, `taxonomies`, `terms`
- [ ] Resource Post dan Page, status, jadwal terbit (scheduler), soft delete
- [ ] Revisi dan restore, slug otomatis
- [ ] Editor blok dan `BlockRenderer`

### Milestone 3: Media (minggu 6)

- [ ] Library media, folder, konversi gambar via queue, picker di editor

### Milestone 4: Frontend dan Tema (minggu 7 sampai 8)

- [ ] Theme loader, tema default Tailwind, route catch-all, resolver template
- [ ] Menu builder, halaman beranda, arsip, pencarian dasar, halaman 404

### Milestone 5: SEO dan Performa (minggu 9)

- [ ] Meta/OG/JSON-LD, sitemap, robots, redirect manager, page cache + invalidasi

### Milestone 6: API dan Settings (minggu 10)

- [ ] Endpoint publik JSON:API, Sanctum untuk admin API, halaman Settings, installer

### Milestone 7: Hardening dan Rilis MVP (minggu 11 sampai 12)

- [ ] Audit keamanan, test E2E (Pest + Dusk/Playwright), dokumentasi, rilis v0.1

### Fase 2 (setelah MVP)

Content type dan custom field dinamis, sistem plugin, komentar, 2FA, Scout/Meilisearch, import WordPress, backup, blok kustom.

### Fase 3

Multi-bahasa, workflow persetujuan, fitur AI opsional (alt text, ringkasan), pencarian semantik, marketplace.

## 14. Definition of Done per Fitur

1. Migrasi, model, policy, dan factory/seeder selesai.
2. Logika di Action class dengan test unit/feature (Pest).
3. UI admin dengan validasi dan pesan error dalam bahasa Indonesia dan Inggris.
4. Otorisasi diuji untuk setiap peran.
5. Lolos Pint, Larastan, dan CI.
6. Dokumentasi singkat di `docs/` dan catatan di CHANGELOG.

## 15. Konvensi Kode

- PSR-12 via Laravel Pint; `declare(strict_types=1);` di semua file baru.
- Nama tabel jamak snake\_case, model tunggal PascalCase, enum di `Enums/`.
- Controller maksimal memanggil satu Action per method; tidak ada query di Blade.
- Commit mengikuti Conventional Commits (`feat:`, `fix:`, `docs:`).
- Branch: `main` (stabil), `develop`, `feature/*`; PR wajib lolos CI.
- Environment: `.env.example` selalu diperbarui.

## 16. Perintah Awal Proyek

```bash
# Pastikan PHP >= 8.3, Composer, Node 20+
composer global require laravel/installer
laravel new Hikangkasn   # pilih starter kit React
cd Hikangkasn

composer require spatie/laravel-permission spatie/laravel-activitylog
composer require --dev pestphp/pest larastan/larastan laravel/pint

npm install
php artisan vendor:publish --provider="Spatie\Permission\PermissionServiceProvider"
php artisan migrate
```

Cek ketersediaan dukungan Laravel 13 untuk setiap package sebelum menjalankan `composer require`.

## 17. Template Prompt untuk AI Coding Assistant

Salin ke Claude Code, Cursor, atau sejenisnya agar hasilnya konsisten:

> Kamu membantu membangun Hikangkasn: CMS modular berbasis Laravel 13 (PHP 8.3+) dengan admin Inertia 3 + React 19 + shadcn/ui + Tailwind CSS v4. Ikuti dokumen PRD di `docs/PRD.md`. Gunakan struktur modul `app/Modules/*`, Action class untuk logika bisnis, Enum untuk status, Policy untuk otorisasi, dan Pest untuk test. Kerjakan **satu milestone/fitur per sesi**. Untuk setiap tugas: (1) rencanakan file yang akan dibuat, (2) buat migrasi, model, action, policy, resource, test, (3) jalankan test dan Pint, (4) ringkas perubahan. Jangan menambah dependency tanpa konfirmasi.

## 18. Risiko dan Mitigasi

| Risiko | Dampak | Mitigasi |
| --- | --- | --- |
| Package belum mendukung Laravel 13 | Terhambat | Cek kompatibilitas di awal; siapkan alternatif atau fork |
| Scope terlalu besar | Tidak selesai | Patuhi prioritas P0; fase 2 setelah MVP rilis |
| Ketergantungan pada starter kit frontend | Sulit lepas | Jaga logika di Action/Model, React/Inertia hanya lapisan UI |
| Keamanan editor/plugin | XSS, RCE | Sanitasi ketat, plugin hanya dari sumber tepercaya |
| Performa halaman publik | SEO turun | Page cache, antrean untuk tugas berat, indeks DB |

## 19. Langkah Selanjutnya

1. Tentukan nama final dan database (MySQL atau PostgreSQL).
2. Admin panel memakai Inertia 3 + React + shadcn/ui + Tailwind CSS v4 (keputusan; Filament tidak dipakai). Lihat bagian 27.
3. Jalankan Milestone 0 dan simpan dokumen ini sebagai `docs/PRD.md` di repo.

## 20. Stakeholder, Asumsi, dan Dependensi

Bagian 20 sampai 26 melengkapi PRD di atas dengan hal yang biasa dituntut PRD formal: pemangku kepentingan, kompetitor, metrik, user story, kepatuhan, dan strategi rilis.

**Stakeholder**

| Peran | Tanggung jawab | Keputusan yang dipegang |
| --- | --- | --- |
| Product owner | Prioritas fitur, cakupan MVP | Apa yang masuk P0, P1, P2 |
| Tech lead | Arsitektur, kualitas kode, review PR | Pilihan package, ADR |
| Developer | Implementasi per task di TASKS.md | Detail implementasi |
| Desainer UI/UX | Tema bawaan, pola admin | Visual dan aksesibilitas |
| QA / tester | Skenario uji, regresi | Kriteria lolos rilis |
| Pengguna awal (beta) | Umpan balik nyata | Prioritas perbaikan pasca-MVP |

Untuk proyek solo, satu orang memegang semua peran. Tetap tulis keputusan penting sebagai ADR agar bisa ditinjau ulang.

**Asumsi**

- Satu situs per instalasi (single-tenant) pada MVP.
- Hosting berupa VPS atau PaaS dengan PHP 8.3+, database MySQL/PostgreSQL, dan akses queue worker.
- Pengguna admin memakai browser modern (dua versi mayor terakhir Chrome, Edge, Firefox, Safari).
- Bahasa antarmuka awal adalah Indonesia dan Inggris.
- Pengembangan dibantu agen AI, dengan review manusia pada setiap PR.

**Dependensi**

| Dependensi | Risiko jika bermasalah | Rencana cadangan |
| --- | --- | --- |
| Laravel 13 | Perubahan besar saat naik ke 14 | Ikuti panduan upgrade, kunci versi di composer.json |
| Starter kit React (Inertia 3, shadcn/ui) | Belum mendukung versi Laravel tertentu | Jaga logika di Action, UI mudah diganti |
| spatie/laravel-permission | Kompatibilitas | Cek di Packagist, fork bila perlu |
| Meilisearch (fase 2) | Biaya hosting tambahan | Fallback ke full-text database |
| Penyimpanan S3 (opsional) | Biaya egress | Default disk lokal |

## 21. Analisis Kompetitor dan Posisi Produk

Hikangkasn menargetkan celah antara WordPress (ekosistem luas, kode lama) dan CMS headless (fleksibel, tetapi tanpa tema siap pakai): CMS full-stack yang idiomatik Laravel dan tetap API-first. Penilaian di bawah bersifat kualitatif dari pengetahuan umum penulis dan perlu diverifikasi ulang sebelum dipakai untuk materi publik.

| Produk | Kekuatan | Kelemahan relatif | Pelajaran untuk Hikangkasn |
| --- | --- | --- | --- |
| WordPress | Ekosistem plugin dan tema sangat besar, mudah dipakai non-teknis | Arsitektur lama, risiko keamanan lewat plugin, kustomisasi sulit dirapikan | Pertahankan kemudahan editor, media, dan SEO; hindari hook global |
| Statamic | Berbasis Laravel, konten berbasis file atau database, editor nyaman | Lisensi komersial untuk versi penuh | Sistem content type dan field yang fleksibel |
| Ghost | Fokus menulis dan newsletter, cepat | Fitur umum terbatas, berbasis Node.js | Pengalaman menulis yang bersih |
| Strapi / Payload | API-first dan content modeling kuat | Tidak ada tema frontend bawaan | Output API yang rapi |
| Filament + paket CMS komunitas | Admin cepat dibangun di Laravel | Belum satu paket CMS utuh dengan tema dan plugin | Bangun admin sendiri dengan Inertia + shadcn/ui untuk kontrol penuh |

**Posisi produk.** Untuk developer dan agensi Laravel yang ingin CMS yang bisa diperluas dengan Eloquent, Policy, Event, dan Queue, Hikangkasn memberi editor blok modern, tema Blade, dan API publik tanpa meninggalkan ekosistem Laravel.

**Pembeda yang harus terlihat di demo pertama**

1. Pasang lewat installer web dalam kurang dari 10 menit.
2. Tulis, jadwalkan, dan terbitkan artikel dengan editor blok dan SEO otomatis.
3. Ganti tema dari admin tanpa menyentuh kode.
4. Ambil konten yang sama lewat API JSON.

## 22. Metrik Keberhasilan (KPI)

MVP dianggap berhasil bila target di bawah tercapai dalam 90 hari setelah rilis v0.1. Angka adalah usulan awal dan boleh disesuaikan oleh product owner.

| Kategori | Metrik | Target MVP | Cara mengukur |
| --- | --- | --- | --- |
| Adopsi | Instalasi aktif | 50 | Telemetri opsional (opt-in) atau unduhan rilis |
| Aktivasi | Waktu dari instal sampai artikel pertama terbit | < 10 menit | Uji pengguna dengan 5 orang baru |
| Performa | TTFB halaman publik tercache | < 200 ms | Monitoring sintetis |
| Performa | Lighthouse mobile tema default | â‰¥ 90 | Lighthouse CI di pipeline |
| Kualitas | Cakupan test domain inti | â‰¥ 70% | Laporan coverage Pest |
| Kualitas | Bug kritis terbuka saat rilis | 0 | Issue tracker |
| Keamanan | Kerentanan tinggi/kritis pada dependensi | 0 | `composer audit` di CI |
| Kepuasan | Skor kemudahan editor (skala 1 sampai 5) | â‰¥ 4 | Survei pengguna beta |
| Komunitas | Kontributor luar | 5 | Statistik repositori |

**Metrik panduan (tidak jadi syarat rilis):** jumlah plugin dan tema pihak ketiga, waktu respons isu, dan jumlah konten per situs rata-rata.

## 23. User Stories dan Kriteria Penerimaan

Setiap story P0 harus memenuhi kriteria penerimaan (acceptance criteria) berikut sebelum task dicentang di TASKS.md.

| ID | Sebagai | Saya ingin | Kriteria penerimaan |
| --- | --- | --- | --- |
| US-01 | Admin | login dengan email dan password | Kredensial benar masuk ke dashboard; salah lima kali dalam semenit diblokir sementara dan tercatat di log |
| US-02 | Admin | membuat pengguna dan menetapkan peran | Pengguna baru menerima email undangan; izin sesuai tabel peran bagian 9; peran Author tidak bisa membuka menu Pengaturan |
| US-03 | Penulis | menulis artikel dengan editor blok | Blok paragraf, heading, gambar, daftar, kutipan, dan kode tersedia; konten tersimpan sebagai JSON; draft tersimpan otomatis tiap 30 detik |
| US-04 | Penulis | menyimpan draft dan mengajukan review | Status berubah Draft ke Pending; Editor mendapat notifikasi; Contributor tidak bisa menerbitkan |
| US-05 | Editor | menerbitkan atau menjadwalkan artikel | Terbit langsung mengubah status ke Published; jadwal masa depan berstatus Scheduled dan terbit otomatis dalam 1 menit dari waktunya |
| US-06 | Editor | melihat riwayat revisi dan memulihkan | Tiap simpan membuat revisi; restore mengembalikan judul dan konten tanpa menghapus revisi lain |
| US-07 | Editor | mengatur kategori dan tag | Kategori bisa bersarang; slug unik per taksonomi; menghapus kategori tidak menghapus artikel |
| US-08 | Editor | mengunggah gambar ke media library | Tipe dan ukuran divalidasi; versi WebP dan thumbnail dibuat di background; alt text bisa diisi |
| US-09 | Admin | mengatur menu navigasi | Item bisa diseret; menu tampil di tema pada lokasi header dan footer; link ke halaman terhapus ditandai |
| US-10 | Admin | mengganti tema aktif | Halaman publik memakai tema baru tanpa error; pengaturan tema lama tidak hilang |
| US-11 | Editor | mengisi meta SEO per artikel | Title, description, dan gambar OG muncul di HTML; kosong memakai nilai bawaan dari judul dan excerpt |
| US-12 | Pengunjung | membuka artikel yang cepat dan mudah dibaca | Halaman tercache memberi TTFB < 200 ms; layout responsif di lebar 360 px; kontras warna memenuhi WCAG AA |
| US-13 | Pengunjung | mencari artikel | Pencarian menampilkan hasil terbit saja, diurutkan relevansi, dengan paginasi |
| US-14 | Developer | mengambil konten lewat API | `GET /api/v1/entries` mengembalikan JSON:API hanya untuk konten terbit; konten draft tidak pernah bocor |
| US-15 | Admin | memasang situs lewat installer | Installer memeriksa versi PHP dan ekstensi, menguji koneksi DB, membuat admin pertama, lalu mengunci diri setelah selesai |
| US-16 | Admin | membuat redirect | Redirect 301 aktif segera; pengulangan (loop) ditolak dengan pesan jelas |

**Format penulisan kriteria.** Untuk fitur kompleks, tulis ulang kriteria sebagai skenario Given/When/Then di test Pest, misalnya: *Given* artikel berstatus Scheduled dengan waktu lampau, *When* scheduler berjalan, *Then* status menjadi Published dan cache halaman dihapus.

## 24. Alur Pengguna dan Arsitektur Informasi Admin

**Alur 1: Instalasi pertama**

1. Admin membuka situs; sistem mendeteksi belum terpasang dan membuka installer.
2. Installer memeriksa PHP 8.3+, ekstensi (mbstring, intl, gd atau imagick, pdo), dan izin tulis folder.
3. Admin mengisi koneksi database; sistem menguji dan menjalankan migrasi.
4. Admin mengisi nama situs, bahasa, zona waktu, serta akun admin pertama.
5. Installer menulis penanda terpasang, menonaktifkan dirinya, lalu mengarahkan ke dashboard.

**Alur 2: Menulis dan menerbitkan artikel**

1. Penulis memilih Konten, Post, Tambah baru.
2. Menulis judul; slug dibuat otomatis dan bisa diubah.
3. Menyusun isi dengan editor blok, menyisipkan gambar dari media library.
4. Mengisi kategori, tag, gambar unggulan, dan panel SEO.
5. Menyimpan draft, atau mengajukan review bila perannya Contributor.
6. Editor meninjau, lalu memilih Terbit sekarang atau Jadwalkan.
7. Sistem membersihkan cache halaman terkait dan memperbarui sitemap.

**Alur 3: Mengganti tema**

1. Admin membuka Tampilan, Tema.
2. Memilih tema terpasang dan melihat pratinjau.
3. Mengaktifkan; sistem memvalidasi `theme.json` dan kompatibilitas versi.
4. Cache dihapus, halaman publik memakai tema baru.

**Struktur menu admin**

- Dashboard (ringkasan konten, draft menunggu review, aktivitas terbaru)
- Konten
  - Post
  - Page
  - Kategori dan Tag
  - Tipe konten kustom (fase 2)
- Media
- Komentar (fase 2)
- Tampilan
  - Tema
  - Menu
  - Pengaturan tema
- Plugin (fase 2)
- Pengguna
  - Semua pengguna
  - Peran dan izin
- SEO
  - Redirect
  - Sitemap dan robots
- Pengaturan
  - Umum
  - Penulisan dan pembacaan
  - Email
  - Keamanan
  - Sistem (cache, antrean, backup)

**Prinsip UX**

- Aksi utama (Simpan, Terbit) selalu terlihat dan konsisten.
- Perubahan yang belum tersimpan memberi peringatan sebelum pengguna meninggalkan halaman.
- Pesan error menjelaskan masalah dan langkah perbaikan, bukan kode teknis.
- Admin dapat dipakai dengan keyboard dan pembaca layar; tampilan memakai tema terang saja.
- Status kosong (belum ada konten) menampilkan ajakan bertindak yang jelas.

## 25. Privasi, Kepatuhan, dan Lisensi

Bagian ini adalah panduan perancangan, bukan nasihat hukum. Konsultasikan dengan penasihat hukum sebelum rilis komersial.

**Data pribadi yang disimpan**

| Data | Tujuan | Retensi | Perlindungan |
| --- | --- | --- | --- |
| Nama, email, password pengguna | Autentikasi dan atribusi penulis | Selama akun aktif | Password di-hash; email tidak ditampilkan publik |
| Nama dan email komentator | Moderasi komentar | Sesuai kebijakan situs | Opsional, dapat dihapus atas permintaan |
| Alamat IP komentar | Anti-spam | 90 hari lalu dianonimkan | Disimpan sebagai hash |
| Log aktivitas admin | Audit keamanan | 12 bulan | Akses hanya Admin |
| Data submission formulir | Operasional pemilik situs | Atur per formulir | Akses berdasarkan izin |

**Prinsip kepatuhan**

1. **Minimisasi data:** kumpulkan hanya yang dibutuhkan fitur.
2. **Hak subjek data:** sediakan ekspor dan penghapusan data pengguna dari admin, selaras dengan prinsip UU Pelindungan Data Pribadi (UU PDP) Indonesia dan, bila relevan bagi pengguna Anda, GDPR.
3. **Persetujuan:** formulir dan komentar menampilkan keterangan penggunaan data; cookie non-esensial hanya aktif setelah persetujuan.
4. **Tanpa pelacak bawaan:** tema default tidak memuat analitik pihak ketiga; analitik ditambahkan pemilik situs lewat plugin atau pengaturan.
5. **Insiden:** sediakan panduan penanganan kebocoran data (siapa dihubungi, tenggat pemberitahuan sesuai peraturan yang berlaku).

**Hak cipta dan konten**

- Pengguna bertanggung jawab atas konten yang diunggah; tampilkan pengingat di media library.
- Sanitasi HTML dan validasi unggahan menjadi lapisan wajib sebelum konten dirender.

**Lisensi proyek**

- Rekomendasi: lisensi permisif open-source seperti MIT agar mudah diadopsi; pilih sebelum repositori dibuat publik.
- Periksa lisensi setiap dependensi (shadcn/ui, Tailwind CSS, paket Spatie, TipTap) agar kompatibel dengan lisensi yang Anda pilih, dan simpan daftarnya di `docs/LICENSES.md`.
- Plugin dan tema pihak ketiga menentukan lisensinya sendiri.

## 26. Pengujian, Rilis, Operasi, dan Pertanyaan Terbuka

**Strategi pengujian**

| Jenis | Alat | Cakupan | Kapan dijalankan |
| --- | --- | --- | --- |
| Unit | Pest | Action, Enum, BlockRenderer, TemplateResolver | Setiap commit |
| Feature | Pest + database uji | Route, Policy per peran, API | Setiap PR |
| Analisis statis | Larastan level 8, Pint | Seluruh kode | Setiap PR |
| End-to-end | Playwright atau Dusk | Instalasi, menulis dan terbit artikel, ganti tema | Sebelum rilis |
| Keamanan | `composer audit`, tinjauan OWASP manual | Dependensi, XSS, unggahan, otorisasi | Mingguan dan sebelum rilis |
| Performa | Lighthouse CI, uji beban sederhana | Halaman publik dan API | Sebelum rilis |
| Aksesibilitas | axe, uji keyboard manual | Tema default dan admin | Sebelum rilis |

**Lingkungan**

| Lingkungan | Fungsi | Data |
| --- | --- | --- |
| Lokal | Pengembangan (Sail/Docker) | Seeder dan factory |
| Staging | Uji penerimaan, demo ke pengguna beta | Salinan anonim atau data contoh |
| Produksi | Situs nyata | Data asli, backup harian |

**Pipeline CI/CD (GitHub Actions)**

1. Pasang dependensi, cache Composer dan npm.
2. Jalankan Pint, Larastan, dan Pest dengan database uji.
3. Bangun aset (`npm run build`).
4. Pada tag rilis: buat arsip paket dan catatan rilis; deploy ke staging otomatis, produksi dengan persetujuan manual.

**Strategi rilis**

- Versi semantik (`0.x` sampai MVP stabil, lalu `1.0`).
- Alpha untuk internal, beta tertutup untuk 5 sampai 10 pengguna, lalu rilis publik v0.1.
- Tiap rilis disertai CHANGELOG dan panduan upgrade; migrasi harus bisa dijalankan di atas data yang ada.
- Rollback: backup database sebelum migrasi produksi; migrasi destruktif dipisah dan diumumkan.

**Operasi dan dukungan**

- Pemantauan error (misalnya Sentry atau log terpusat) dan health check bawaan.
- Backup harian database dan media, uji pemulihan tiap kuartal.
- Kebijakan dukungan: perbaikan keamanan untuk versi stabil terbaru dan satu sebelumnya.
- Saluran dukungan: issue tracker, diskusi komunitas, dan dokumentasi di `docs/`.

**Kriteria siap rilis MVP**

- [ ] Semua story P0 (US-01 sampai US-16) lolos kriteria penerimaan.
- [ ] Tidak ada bug kritis atau tinggi yang terbuka.
- [ ] Metrik performa dan kualitas bagian 22 terpenuhi.
- [ ] Panduan instalasi, upgrade, dan kontribusi tersedia.
- [ ] Tinjauan keamanan dan aksesibilitas selesai.

**Pertanyaan terbuka (perlu keputusan product owner)**

| # | Pertanyaan | Opsi | Batas keputusan |
| --- | --- | --- | --- |
| 1 | Database utama | MySQL atau PostgreSQL | Sebelum M0 |
| 2 | Admin panel | Diputuskan: Inertia 3 + React + shadcn/ui | Sebelum M0 |
| 3 | Lisensi proyek | MIT atau lisensi lain | Sebelum repositori publik |
| 4 | Bahasa tema default | Indonesia saja atau dwibahasa | Sebelum M4 |
| 5 | Telemetri instalasi | Tanpa telemetri atau opt-in | Sebelum rilis beta |
| 6 | Konten disimpan | Database saja atau tambah opsi file Markdown | Sebelum M2 |

**Glosarium**

| Istilah | Arti |
| --- | --- |
| Entry | Satu item konten (post, halaman, atau tipe kustom) |
| Content type | Jenis konten beserta field-nya |
| Taksonomi dan term | Pengelompokan konten, misalnya kategori dan tag |
| Blok | Unit konten di editor (paragraf, gambar, dan sebagainya) |
| Action | Kelas yang membungkus satu logika bisnis |
| ADR | Catatan keputusan arsitektur |
| Headless | Konten dikonsumsi lewat API oleh frontend terpisah |
| P0, P1, P2 | Prioritas: MVP, fase 2, fase 3 |
| TTFB | Waktu hingga byte pertama respons diterima |

## 27. Keputusan: Dashboard Admin dengan Tailwind CSS dan shadcn/ui

Dashboard admin dibangun dengan **Inertia 3 + React 19 + TypeScript + Tailwind CSS v4 + shadcn/ui**, memakai starter kit React resmi Laravel sebagai titik awal. Keputusan ini menggantikan Filament di bagian-bagian sebelumnya.

**Alasan**

1. Tampilan mirip shadcn/ui sejak awal: komponen disalin ke proyek (`resources/js/components/ui`) sehingga bisa diubah bebas.
2. Tailwind CSS v4 dengan design token berbasis CSS variable menjaga tema terang tetap konsisten.
3. Starter kit React resmi Laravel sudah menyertakan autentikasi, pengaturan profil, dan layout sidebar.
4. Logika bisnis tetap di PHP (Action, Policy, Form Request); React hanya lapisan tampilan, jadi tidak perlu membangun API terpisah untuk admin.

**Konsekuensi**

- Setiap layar admin (tabel, form, filter) dibuat sendiri, tidak digenerate seperti resource Filament. MVP memakan waktu lebih lama, tetapi hasilnya lebih fleksibel.
- Tim butuh kemampuan React dan TypeScript.
- Tema publik (Blade + Tailwind) dan admin (React) adalah dua build frontend terpisah; keduanya boleh berbagi token warna lewat file CSS yang sama.

**Alternatif yang dipertimbangkan**

| Opsi | Kelebihan | Kekurangan |
| --- | --- | --- |
| Filament (pakai tema kustom) | Tercepat untuk CRUD, memakai Tailwind | Tampilan bawaan bukan shadcn/ui; kustomisasi mendalam lebih sulit |
| Starter kit Vue (shadcn-vue) | Gaya sama, kurva belajar Vue | Ekosistem komponen editor dan tabel lebih kecil daripada React |
| Starter kit Livewire (Flux UI) | Tanpa JavaScript framework | Bukan shadcn/ui; komponen tertentu berbayar |

**Stack frontend admin**

| Kebutuhan | Pilihan |
| --- | --- |
| Komponen UI | shadcn/ui (dipasang lewat CLI shadcn) |
| Styling | Tailwind CSS v4, token warna di `resources/css/app.css` |
| Ikon | Lucide React |
| Tabel data | TanStack Table (pola data table dari shadcn/ui) |
| Form | Komponen Form Inertia + komponen field shadcn/ui; validasi tetap di Form Request Laravel |
| Editor konten | TipTap dengan toolbar dari komponen shadcn/ui |
| Drag-and-drop (menu, blok) | dnd-kit |
| Notifikasi | Toast (sonner) |
| Grafik dashboard | Komponen chart shadcn/ui |
| Routing bertipe | Wayfinder (bila ikut starter kit) |

Periksa setiap paket di dokumentasinya sebelum dipasang; versi yang dibawa starter kit lebih diutamakan daripada versi manual.

**Peta halaman admin ke komponen shadcn/ui**

| Halaman | Komponen utama |
| --- | --- |
| Layout admin | Sidebar, Breadcrumb, Avatar, Dropdown Menu |
| Dashboard | Card, Chart, Table, Skeleton |
| Daftar konten, pengguna, komentar | Data Table, Input pencarian, Select filter, Badge status, Pagination, Checkbox bulk action |
| Form konten | Tabs, Field/Label, Input, Textarea, Select, Popover + Calendar (jadwal), Sheet panel SEO |
| Editor blok | TipTap + Toggle, Toggle Group, Popover, Command (menu `/`) |
| Media library | Grid kartu, Dialog preview, Progress unggahan, Context Menu |
| Menu builder | Daftar dnd-kit + Collapsible |
| Pengaturan | Tabs, Switch, Form, Alert |
| Konfirmasi hapus | Alert Dialog |
| Pencarian global | Command (Ctrl+K) |

**Struktur folder frontend admin**

```text
resources/
  js/
    app.tsx
    components/
      ui/              # komponen shadcn/ui (dimiliki proyek)
      admin/           # DataTable, PageHeader, StatusBadge, ConfirmDialog
      editor/          # TipTap: toolbar, blok kustom
    layouts/           # AdminLayout, AuthLayout
    pages/
      dashboard.tsx
      entries/         # index, create, edit
      media/
      menus/
      settings/
      users/
    hooks/
    lib/               # utils (cn), format tanggal
    types/             # tipe TypeScript
  css/
    app.css            # token Tailwind (warna, radius) tema terang
```

**Pola satu halaman admin**

1. Route memanggil Controller tipis.
2. Controller memanggil Action, lalu `Inertia::render('entries/index', [...])` dengan data lewat Resource.
3. Validasi memakai Form Request; otorisasi memakai Policy.
4. Halaman React menampilkan data dengan komponen shadcn/ui dan mengirim form lewat Inertia.
5. Test: feature test Pest untuk otorisasi dan respons Inertia; test browser untuk alur utama.

**Design token (gaya shadcn)**

- Warna disusun sebagai CSS variable (`--background`, `--foreground`, `--primary`, `--muted`, `--border`, `--ring`, dan sebagainya) dengan nilai untuk tema terang (satu-satunya tema pada MVP; mode gelap tidak dibuat).
- Radius sudut, jarak, dan ukuran font dibuat konsisten lewat satu sumber di `app.css`.
- Komponen memakai kelas Tailwind dan fungsi `cn()` untuk menggabungkan kelas; jangan menulis warna heksadesimal langsung di komponen.
- Fokus keyboard (`ring`) dan kontras WCAG AA harus tetap terpenuhi saat tema diubah.

**Perubahan pada rencana kerja**

- Milestone 0: `laravel new Hikangkasn`, pilih starter kit React, lalu pasang komponen shadcn/ui yang dibutuhkan.
- Milestone 1 sampai 6: setiap "resource" dibaca sebagai "halaman admin Inertia" (controller, Form Request, halaman React).
- Tambahan task M0: buat `DataTable`, `PageHeader`, `ConfirmDialog`, dan `StatusBadge` yang dipakai ulang di semua halaman.
- Estimasi MVP bertambah sekitar 2 sampai 3 minggu dibanding Filament karena layar dibuat manual.
- Risiko baru: gaya komponen tidak konsisten. Mitigasi: semua UI lewat `components/ui` dan `components/admin`, tidak ada komponen ad-hoc di halaman.

## 28. Tema Publik Default: Profil Organisasi / Rumah Sakit

Tema publik pertama berbentuk situs profil layanan (rumah sakit, klinik, atau organisasi jasa) dengan tampilan modern. Struktur halamannya terinspirasi situs profil rumah sakit pada umumnya; teks, logo, foto, dan ulasan situs lain tidak boleh disalin. Prototipe beranda: [Prototipe Tema Hikangkasn](https://claude.ai/artifact/Bo1EAVLTTpQfjGHizJrZFF). Spesifikasi lengkap ada di `docs/THEME-SPEC.md` pada paket starter.

**Dampak pada cakupan**

- Content type kustom dengan field dan relasi naik dari P1 ke **P0** untuk tema ini, karena Dokter, Layanan, Testimoni, Lowongan, dan Mitra membutuhkannya.
- Jadwal dokter disimpan sebagai field repeater (hari, jam mulai, jam selesai); penanda "praktik hari ini" dihitung dari zona waktu situs.
- Formulir kontak dan tombol WhatsApp/telepon masuk MVP.

**Halaman dan fitur utama**

| Halaman | Isi |
| --- | --- |
| Beranda | Hero dengan pencarian dokter, aksi cepat, statistik, layanan, dokter, berita, testimoni, CTA kontak |
| Layanan | Daftar dan detail per layanan |
| Dokter | Pencarian nama dan spesialisasi, profil, jadwal harian |
| Alur pendaftaran | Langkah rawat jalan dan rawat inap |
| Informasi | Berita dan artikel edukasi |
| Karir dan Mitra | Lowongan dan daftar mitra |
| Tentang dan Hubungi | Sejarah, visi misi, mutu, alamat, formulir |

**Kriteria penerimaan tema**

1. Lighthouse mobile â‰¥ 90, LCP < 2,5 detik, CLS < 0,1.
2. Memakai tema terang saja, dengan token warna yang sama seperti admin.
3. JSON-LD `Hospital` di beranda dan `Physician` di profil dokter.
4. Kontras WCAG AA dan semua kontrol dapat dioperasikan dengan keyboard.
5. Informasi kesehatan menampilkan disclaimer edukasi; foto pasien dan testimoni hanya dengan persetujuan.
