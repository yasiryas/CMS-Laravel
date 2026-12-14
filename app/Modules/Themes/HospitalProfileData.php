<?php

declare(strict_types=1);

namespace App\Modules\Themes;

use App\Models\Entry;
use App\Models\Setting;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

class HospitalProfileData
{
    /**
     * @return array<int, string>
     */
    private const DAY_NAMES = [
        1 => 'Senin',
        2 => 'Selasa',
        3 => 'Rabu',
        4 => 'Kamis',
        5 => 'Jumat',
        6 => 'Sabtu',
        7 => 'Minggu',
    ];

    public function timezone(): string
    {
        $tz = Setting::getValue('timezone');

        return is_string($tz) && $tz !== '' ? $tz : (string) config('app.timezone', 'Asia/Jakarta');
    }

    public function todayName(): string
    {
        $dayIndex = Carbon::now($this->timezone())->isoWeekday();

        return self::DAY_NAMES[$dayIndex] ?? 'Senin';
    }

    /**
     * @return array<string, string>
     */
    public function organization(): array
    {
        $defaults = SakinaIdamanContent::organization();
        $siteName = (string) (Setting::getValue('site_name') ?: $defaults['name']);
        $tagline = (string) (Setting::getValue('tagline') ?: $defaults['tagline']);

        return [
            'name' => $siteName,
            'tagline' => $tagline,
            'emergency_phone' => (string) (Setting::getValue('emergency_phone') ?? $defaults['emergency_phone']),
            'phone' => (string) (Setting::getValue('phone') ?: $defaults['phone']),
            'phone_secondary' => (string) (Setting::getValue('phone_secondary') ?: $defaults['phone_secondary']),
            'whatsapp' => (string) (Setting::getValue('whatsapp') ?: $defaults['whatsapp']),
            'whatsapp_display' => (string) (Setting::getValue('whatsapp_display') ?: $defaults['whatsapp_display']),
            'email' => (string) (Setting::getValue('contact_email') ?? $defaults['email']),
            'address' => (string) (Setting::getValue('address') ?: $defaults['address']),
            'hours' => (string) (Setting::getValue('service_hours') ?: $defaults['hours']),
            'accreditation' => (string) (Setting::getValue('accreditation') ?: $defaults['accreditation']),
            'timezone' => $this->timezone(),
            'today' => $this->todayName(),
        ];
    }

    /**
     * @return array{history: array<int, string>, vision: string, mission: array<int, string>, motto: string}
     */
    public function profile(): array
    {
        return SakinaIdamanContent::profile();
    }

    /**
     * @return array<int, array<string, string>>
     */
    public function stats(): array
    {
        return SakinaIdamanContent::stats();
    }

    /**
     * @return Collection<int, array<string, mixed>>
     */
    public function services(): Collection
    {
        $entries = Entry::query()
            ->with(['contentType:id,handle'])
            ->whereHas('contentType', fn ($q) => $q->where('handle', 'service'))
            ->published()
            ->latest('published_at')
            ->get();

        if ($entries->isNotEmpty()) {
            return $entries->map(fn (Entry $entry): array => $this->mapServiceEntry($entry));
        }

        return collect($this->fallbackServices());
    }

    /**
     * @return array<string, mixed>|null
     */
    public function findService(string $slug): ?array
    {
        $entry = Entry::query()
            ->with(['contentType:id,handle', 'author:id,name'])
            ->whereHas('contentType', fn ($q) => $q->where('handle', 'service'))
            ->where('slug', $slug)
            ->published()
            ->first();

        if ($entry) {
            return $this->mapServiceEntry($entry);
        }

        return collect($this->fallbackServices())->firstWhere('slug', $slug);
    }

    /**
     * @return Collection<int, array<string, mixed>>
     */
    public function doctors(): Collection
    {
        $entries = Entry::query()
            ->with(['contentType:id,handle'])
            ->whereHas('contentType', fn ($q) => $q->where('handle', 'doctor'))
            ->published()
            ->orderBy('title')
            ->get();

        if ($entries->isNotEmpty()) {
            return $entries->map(fn (Entry $entry): array => $this->mapDoctorEntry($entry));
        }

        return collect($this->fallbackDoctors())->sortBy('name')->values();
    }

    /**
     * @return array<string, mixed>|null
     */
    public function findDoctor(string $slug): ?array
    {
        $entry = Entry::query()
            ->with(['contentType:id,handle'])
            ->whereHas('contentType', fn ($q) => $q->where('handle', 'doctor'))
            ->where('slug', $slug)
            ->published()
            ->first();

        if ($entry) {
            return $this->mapDoctorEntry($entry);
        }

        return collect($this->fallbackDoctors())->firstWhere('slug', $slug);
    }

    /**
     * @return Collection<int, array<string, mixed>>
     */
    public function testimonials(): Collection
    {
        $entries = Entry::query()
            ->whereHas('contentType', fn ($q) => $q->where('handle', 'testimonial'))
            ->published()
            ->latest('published_at')
            ->limit(6)
            ->get();

        if ($entries->isNotEmpty()) {
            return $entries
                ->filter(fn (Entry $entry): bool => (bool) data_get($entry->fields, 'consent_granted', true))
                ->map(fn (Entry $entry): array => [
                    'quote' => (string) ($entry->excerpt ?: $this->extractPlainText($entry->content)),
                    'patient_label' => (string) data_get($entry->fields, 'patient_label', $entry->title),
                    'service_name' => (string) data_get($entry->fields, 'service_name', 'Pasien Rawat Jalan'),
                    'consent_note' => 'Dipublikasikan atas persetujuan pasien',
                ])
                ->values();
        }

        return collect();
    }

    /**
     * @return Collection<int, array<string, mixed>>
     */
    public function jobs(): Collection
    {
        $entries = Entry::query()
            ->whereHas('contentType', fn ($q) => $q->where('handle', 'job'))
            ->published()
            ->latest('published_at')
            ->get();

        if ($entries->isNotEmpty()) {
            return $entries->map(fn (Entry $entry): array => [
                'slug' => $entry->slug,
                'title' => $entry->title,
                'excerpt' => (string) $entry->excerpt,
                'department' => (string) data_get($entry->fields, 'department', 'Pelayanan Klinis'),
                'employment_type' => (string) data_get($entry->fields, 'employment_type', 'Penuh waktu'),
                'deadline' => (string) data_get($entry->fields, 'deadline', 'Terbuka'),
                'content' => $entry->content,
            ]);
        }

        return collect([
            [
                'slug' => 'perawat-instalasi-gawat-darurat',
                'title' => 'Perawat Instalasi Gawat Darurat (IGD)',
                'excerpt' => 'Memiliki STR aktif, sertifikat BTCLS berlaku, dan siap bekerja dalam sistem shift.',
                'department' => 'Keperawatan Gawat Darurat',
                'employment_type' => 'Penuh waktu · Shift',
                'deadline' => '31 Januari 2027',
                'content' => null,
            ],
            [
                'slug' => 'apoteker-klinis-rawat-inap',
                'title' => 'Apoteker Klinis Rawat Inap',
                'excerpt' => 'Bertanggung jawab atas rekonsiliasi obat pasien rawat inap dan edukasi farmasi klinis.',
                'department' => 'Instalasi Farmasi',
                'employment_type' => 'Penuh waktu',
                'deadline' => '15 Februari 2027',
                'content' => null,
            ],
            [
                'slug' => 'analis-rekam-medis-elektronik',
                'title' => 'Perekam Medis & Informasi Kesehatan',
                'excerpt' => 'Mengelola pengkodean ICD-10/ICD-9-CM dan verifikasi kelengkapan dokumen rekam medis digital.',
                'department' => 'Rekam Medis',
                'employment_type' => 'Penuh waktu',
                'deadline' => '28 Februari 2027',
                'content' => null,
            ],
        ]);
    }

    /**
     * @return Collection<int, array<string, mixed>>
     */
    public function partners(): Collection
    {
        $entries = Entry::query()
            ->whereHas('contentType', fn ($q) => $q->where('handle', 'partner'))
            ->published()
            ->orderBy('title')
            ->get();

        if ($entries->isNotEmpty()) {
            return $entries->map(fn (Entry $entry): array => [
                'name' => $entry->title,
                'partner_type' => (string) data_get($entry->fields, 'partner_type', 'Penjaminan & Rujukan'),
                'coverage' => (string) (data_get($entry->fields, 'coverage') ?: $entry->excerpt),
            ]);
        }

        return collect(SakinaIdamanContent::partners());
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function registrationFlows(): array
    {
        return [
            [
                'type' => 'Rawat Jalan',
                'code' => 'RJ-01',
                'summary' => 'Untuk kunjungan poliklinik spesialis, kontrol pasca rawat, dan pemeriksaan penunjang terencana.',
                'steps' => [
                    ['title' => 'Cek jadwal dokter', 'detail' => 'Pastikan poli dan jam praktik dokter aktif pada hari kunjungan melalui halaman Dokter.'],
                    ['title' => 'Daftar daring atau di loket', 'detail' => 'Kirim data KTP/kartu pasien melalui WhatsApp pendaftaran atau ambil nomor antrean di lobi utama 30 menit sebelum poli buka.'],
                    ['title' => 'Verifikasi berkas penjamin', 'detail' => 'Siapkan surat rujukan aktif (untuk pasien BPJS Kesehatan) atau kartu peserta asuransi di meja registrasi.'],
                    ['title' => 'Pemeriksaan & tindak lanjut', 'detail' => 'Menuju ruang tunggu poliklinik, lanjutkan ke laboratorium/radiologi atau instalasi farmasi sesuai instruksi dokter.'],
                ],
            ],
            [
                'type' => 'Rawat Inap',
                'code' => 'RI-02',
                'summary' => 'Untuk pasien dengan surat pengantar rawat inap dari poliklinik atau rujukan langsung dari Instalasi Gawat Darurat.',
                'steps' => [
                    ['title' => 'Surat pengantar rawat inap', 'detail' => 'Dokter IGD atau poliklinik menerbitkan indikasi medis beserta kebutuhan kelas ruang atau ruang intensif.'],
                    ['title' => 'Konfirmasi ketersediaan kamar', 'detail' => 'Petugas admisi menginformasikan ketersediaan tempat tidur, estimasi biaya, dan ketentuan hak kelas penjamin.'],
                    ['title' => 'Persetujuan tindakan & identitas', 'detail' => 'Pasien atau penanggung jawab menandatangani formulir persetujuan umum (general consent) di loket admisi 24 jam.'],
                    ['title' => 'Serah terima ke ruang perawatan', 'detail' => 'Perawat mengantar pasien ke kamar rawat dan menjelaskan tata tertib jam besuk serta rencana visit dokter.'],
                ],
            ],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function mapServiceEntry(Entry $entry): array
    {
        $fields = is_array($entry->fields) ? $entry->fields : [];

        return [
            'id' => $entry->id,
            'slug' => $entry->slug,
            'title' => $entry->title,
            'excerpt' => (string) $entry->excerpt,
            'category' => (string) ($fields['category'] ?? 'Layanan Medis'),
            'schedule_summary' => (string) ($fields['schedule_summary'] ?? 'Senin–Sabtu, 08:00–17:00'),
            'location' => (string) ($fields['location'] ?? 'Gedung Utama Lantai 2'),
            'image' => $fields['image'] ?? null,
            'gallery' => is_array($fields['gallery'] ?? null) ? $fields['gallery'] : [],
            'highlights' => is_array($fields['highlights'] ?? null) ? $fields['highlights'] : [],
            'content' => $entry->content,
            'meta_title' => $entry->meta_title,
            'meta_description' => $entry->meta_description,
            'is_fallback' => false,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function mapDoctorEntry(Entry $entry): array
    {
        $fields = is_array($entry->fields) ? $entry->fields : [];
        $schedules = is_array($fields['schedules'] ?? null) ? $fields['schedules'] : [];
        $today = $this->todayName();
        $todaySlots = collect($schedules)
            ->filter(fn (array $slot): bool => mb_strtolower((string) ($slot['day'] ?? '')) === mb_strtolower($today))
            ->values();

        return [
            'id' => $entry->id,
            'slug' => $entry->slug,
            'name' => $entry->title,
            'excerpt' => (string) $entry->excerpt,
            'specialty' => (string) ($fields['specialty'] ?? 'Dokter Spesialis'),
            'image' => $fields['image'] ?? null,
            'str_number' => (string) ($fields['str_number'] ?? ''),
            'education' => (string) ($fields['education'] ?? ''),
            'experience_years' => (int) ($fields['experience_years'] ?? 0),
            'schedules' => $schedules,
            'practicing_today' => $todaySlots->isNotEmpty(),
            'today_slots' => $todaySlots->all(),
            'content' => $entry->content,
            'meta_title' => $entry->meta_title,
            'meta_description' => $entry->meta_description,
            'is_fallback' => false,
        ];
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function fallbackServices(): array
    {
        return collect(SakinaIdamanContent::services())
            ->map(fn (array $service): array => array_merge([
                'id' => null,
                'meta_title' => null,
                'meta_description' => null,
                'is_fallback' => true,
            ], $service))
            ->all();
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function fallbackDoctors(): array
    {
        return collect(SakinaIdamanContent::doctors())
            ->map(fn (array $doctor): array => array_merge([
                'id' => null,
                'str_number' => '',
                'education' => '',
                'experience_years' => 0,
                'schedules' => [],
                'practicing_today' => false,
                'today_slots' => [],
                'content' => null,
                'meta_title' => null,
                'meta_description' => null,
                'is_fallback' => true,
            ], $doctor))
            ->all();
    }

    /**
     * @param  array<string, mixed>|null  $content
     */
    private function extractPlainText(?array $content): string
    {
        $blocks = data_get($content, 'content', []);

        return collect($blocks)
            ->map(fn (array $block): string => collect($block['content'] ?? [])->pluck('text')->implode(''))
            ->filter()
            ->implode(' ');
    }
}
