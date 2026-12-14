# M0 Fondasi Hikangkasn â€” Design

Tanggal: 2026-12-08  
Status: Disetujui user  
Ruang lingkup: **Milestone 0 (Fondasi)** saja. Di luar lingkup: fitur konten/media/tema/SEO/API (M1â€“M7).

## Intent & why

Menyiapkan fondasi `hikangkasn` (Hikangkasn) sesuai `doc/PRD & Blueprint CMS Modern berbasis Laravel 13.md` agar milestone berikutnya (Auth/Users, Konten, dst.) bisa dibangun di atas struktur yang konsisten (Laravel 13, Inertia+React admin, modular monolith).

## Constraints

- Stack PRD: Laravel 13, PHP 8.3+ (proyek saat ini: Laravel 13.45, PHP 8.5), MySQL.
- Admin: Inertia 3 + React 19 + TypeScript + Tailwind CSS v4 + shadcn/ui (starter kit React resmi Laravel). Tema publik Blade (belum dibangun di M0).
- Nama proyek tetap `hikangkasn`; DB MySQL (`hikangkasn`).
- Arsitektur modular monolith `app/Modules/*`; logika bisnis via Action class; Enum status; Policy otorisasi (konvensi, dipakai mulai M1).
- Jangan tambah dependency tanpa konfirmasi. Ikuti konvensi Laravel/Boost project.

## Approaches (dipilih)

1. **(Dipilih) Re-scaffold starter kit React resmi, lalu timpa skeleton ini.** Buat proyek baru via installer Laravel (starter kit React) di lokasi sementara, salin hasilnya ke `hikangkasn` dengan mempertahankan artefak proyek yang sudah ada. *Alasan:* paling dekat starter kit resmi (Inertia/shadcn/Tailwind/TS/auth scaffold) dengan risiko selisih minimal.
2. Pasang Inertia+React+shadcn manual di atas skeleton. *Ditolak:* lebih rawan selisih config vs starter kit resmi.
3. Lompat ke domain/modul tanpa frontend. *Ditolak:* melawan PRD M0 dan menyulitkan UI M1+.

Keputusan user: opsi 1 (timpa), DB MySQL.

## Design

### Yang dipertahankan saat timpa
`.git/`, `doc/` (PRD), `docs/superpowers/` (spec ini), `.agents/`, `.claude/`, `.cursor/`, `.pi/`, `AGENTS.md`, `CLAUDE.md`, `opencode.json`, `boost.json`.

### Yang dihasilkan M0
1. **Starter kit React** terpasang (Inertia 3, React 19, TS, Tailwind v4, shadcn/ui, auth scaffold). Build frontend sukses.
2. **Env/DB MySQL**: `.env` & `.env.example` diset `DB_CONNECTION=mysql`, `DB_DATABASE=hikangkasn` (host/user/pass lokal standar Laragon), `APP_NAME="Hikangkasn"`. Migrasi awal berjalan.
3. **Struktur modul** (kerangka, kosong tapi siap isi) sesuai PRD:
   - `app/Modules/Core` (+ base `Action` contract/abstract), `Auth`, `Content`, `Media`, `Navigation`, `Seo`, `Settings`, `Themes`, `Plugins`, `Comments`, `Search`, `Api`.
   - Tiap modul minimal punya folder `Actions/` (dan `Providers/` bila perlu); mengikuti konvensi PRD (Models/Actions/DTO/Enums/Events/Listeners/Policies/Http/Providers).
4. **Konvensi**: `declare(strict_types=1);` pada file PHP baru; Pint & Pest sudah ada (diverifikasi); Larastan ditambahkan bila belum ada di starter kit (konfirmasi sebelum tambah dependency).
5. **Layout admin dasar** dari starter kit terverifikasi (route dashboard auth berjalan).

### Risiko & mitigasi
- Timpa menghapus file penting â†’ salin daftar â€œdipertahankanâ€ ke temp, scaffold di temp, gabungkan kembali.
- Installer starter kit non-interaktif/berbeda versi â†’ fallback: pasang stack React/Inertia/shadcn manual setara (hasil tetap memenuhi M0).
- Ketidakcocokan versi package Laravel 13 â†’ cek kompatibilitas sebelum `composer require`.

### Verifikasi (Definition of Done M0)
- `php artisan migrate` sukses (MySQL).
- `php artisan test` hijau.
- `npm run build` sukses.
- `vendor/bin/pint --test` bersih (atau dijalankan & lolos).
- Struktur `app/Modules/*` dan base Action ada.

## Out of scope / next
M1 (Auth & Pengguna/roles-permissions) dan seterusnya mengikuti PRD; dikerjakan per milestone/sesi terpisah.
