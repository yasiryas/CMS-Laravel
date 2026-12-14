<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\ContentType;
use App\Models\Taxonomy;
use Illuminate\Database\Seeder;

class ContentTypeSeeder extends Seeder
{
    public function run(): void
    {
        ContentType::query()->firstOrCreate(
            ['handle' => 'post'],
            ['name' => 'Post', 'has_archive' => true, 'route_pattern' => '/blog/{slug}', 'icon' => 'file-text']
        );

        ContentType::query()->firstOrCreate(
            ['handle' => 'page'],
            ['name' => 'Page', 'has_archive' => false, 'route_pattern' => '/{slug}', 'icon' => 'file']
        );

        ContentType::query()->firstOrCreate(
            ['handle' => 'service'],
            [
                'name' => 'Layanan',
                'has_archive' => true,
                'route_pattern' => '/layanan/{slug}',
                'icon' => 'stethoscope',
                'fields' => [
                    ['key' => 'category', 'label' => 'Kategori Layanan', 'type' => 'text'],
                    ['key' => 'schedule_summary', 'label' => 'Jam Layanan', 'type' => 'text'],
                    ['key' => 'location', 'label' => 'Lokasi Poliklinik / Unit', 'type' => 'text'],
                    ['key' => 'highlights', 'label' => 'Cakupan Tindakan', 'type' => 'repeater'],
                ],
            ]
        );

        ContentType::query()->firstOrCreate(
            ['handle' => 'doctor'],
            [
                'name' => 'Dokter',
                'has_archive' => true,
                'route_pattern' => '/dokter/{slug}',
                'icon' => 'user-round',
                'fields' => [
                    ['key' => 'specialty', 'label' => 'Spesialisasi', 'type' => 'text'],
                    ['key' => 'str_number', 'label' => 'Nomor STR / SIP', 'type' => 'text'],
                    ['key' => 'education', 'label' => 'Pendidikan', 'type' => 'text'],
                    ['key' => 'experience_years', 'label' => 'Pengalaman (Tahun)', 'type' => 'number'],
                    ['key' => 'schedules', 'label' => 'Jadwal Praktik', 'type' => 'repeater'],
                ],
            ]
        );

        ContentType::query()->firstOrCreate(
            ['handle' => 'testimonial'],
            [
                'name' => 'Testimoni',
                'has_archive' => false,
                'route_pattern' => null,
                'icon' => 'message-square-quote',
                'fields' => [
                    ['key' => 'patient_label', 'label' => 'Nama / Inisial Pasien', 'type' => 'text'],
                    ['key' => 'service_name', 'label' => 'Layanan Terkait', 'type' => 'text'],
                    ['key' => 'consent_granted', 'label' => 'Persetujuan Publikasi', 'type' => 'boolean'],
                ],
            ]
        );

        ContentType::query()->firstOrCreate(
            ['handle' => 'job'],
            [
                'name' => 'Lowongan',
                'has_archive' => true,
                'route_pattern' => '/karir-mitra#{slug}',
                'icon' => 'briefcase',
                'fields' => [
                    ['key' => 'department', 'label' => 'Unit / Departemen', 'type' => 'text'],
                    ['key' => 'employment_type', 'label' => 'Tipe Kerja', 'type' => 'text'],
                    ['key' => 'deadline', 'label' => 'Batas Pendaftaran', 'type' => 'date'],
                ],
            ]
        );

        ContentType::query()->firstOrCreate(
            ['handle' => 'partner'],
            [
                'name' => 'Mitra',
                'has_archive' => false,
                'route_pattern' => null,
                'icon' => 'handshake',
                'fields' => [
                    ['key' => 'partner_type', 'label' => 'Kategori Mitra', 'type' => 'text'],
                    ['key' => 'coverage', 'label' => 'Keterangan Kerja Sama', 'type' => 'text'],
                ],
            ]
        );

        Taxonomy::query()->firstOrCreate(['handle' => 'category'], ['name' => 'Kategori', 'hierarchical' => true]);
        Taxonomy::query()->firstOrCreate(['handle' => 'tag'], ['name' => 'Tag', 'hierarchical' => false]);
        Taxonomy::query()->firstOrCreate(['handle' => 'specialty'], ['name' => 'Spesialisasi', 'hierarchical' => false]);
    }
}
