<?php

declare(strict_types=1);

namespace App\Modules\Themes;

class SakinaIdamanContent
{
    /**
     * @return array<string, string>
     */
    public static function organization(): array
    {
        return [
            'name' => 'RSU Sakina Idaman',
            'tagline' => 'Peduli Sesama',
            'emergency_phone' => '',
            'phone' => '0274-5018221',
            'phone_secondary' => '0274-5029090',
            'whatsapp' => '6282322796447',
            'whatsapp_display' => '082322796447',
            'email' => '',
            'address' => 'Jl. Nyi Condro Loekito No. 60, Sleman, Yogyakarta 55222',
            'hours' => 'Poliklinik 07.00–21.00 WIB · IGD 24 Jam',
            'accreditation' => 'Terakreditasi Paripurna LARS DHP',
            'timezone' => 'Asia/Jakarta',
        ];
    }

    /**
     * @return array{history: array<int, string>, vision: string, mission: array<int, string>, motto: string}
     */
    public static function profile(): array
    {
        return [
            'history' => [
                'Rumah Sakit Umum Sakina Idaman berawal pada tahun 1993 dari misi sosial keluarga Damanhuri dan Sri Muslimatun untuk membantu masyarakat memperoleh pelayanan kesehatan ibu dan anak. Layanan pertama berupa Bidan Praktik Swasta dengan dua tempat tidur.',
                'Pada 18 Mei 1995, layanan tersebut diresmikan sebagai Rumah Bersalin Sakina Idaman oleh Dinas Kesehatan Kabupaten Sleman. Pada 2008, Sakina Idaman berkembang menjadi Rumah Sakit Ibu dan Anak.',
                'Pada 21 Desember 2017, Rumah Sakit Ibu dan Anak Sakina Idaman berubah menjadi Rumah Sakit Umum Sakina Idaman. Saat ini rumah sakit memiliki 117 tempat tidur pasien.',
            ],
            'vision' => 'Menjadi salah satu rumah sakit andalan yang aman di Daerah Istimewa Yogyakarta.',
            'mission' => [
                'Menyediakan tenaga kesehatan yang profesional.',
                'Memberikan pelayanan yang ramah dan bersahabat tanpa membedakan suku bangsa, agama, dan golongan.',
                'Menyediakan tempat pelayanan dengan suasana hunian yang nyaman.',
                'Menyediakan sarana kesehatan yang memadai.',
                'Meningkatkan kesejahteraan karyawan.',
            ],
            'motto' => 'Peduli Sesama',
        ];
    }

    /**
     * @return array<int, array{value: string, label: string, note: string}>
     */
    public static function stats(): array
    {
        return [
            ['value' => '117', 'label' => 'Tempat tidur pasien', 'note' => 'Kapasitas RSU Sakina Idaman'],
            ['value' => '24 Jam', 'label' => 'Unit Gawat Darurat', 'note' => 'Melayani kegawatdaruratan medis, bedah, dan non-bedah'],
            ['value' => '07.00–21.00', 'label' => 'Jam layanan poliklinik', 'note' => 'Layanan pagi hingga malam'],
        ];
    }

    /**
     * @return array{title: string, excerpt: string, meta_title: string, meta_description: string}
     */
    public static function homePage(): array
    {
        return [
            'title' => 'RSU Sakina Idaman',
            'excerpt' => 'Peduli Sesama. Melayani masyarakat sejak 1993.',
            'meta_title' => 'RSU Sakina Idaman — Peduli Sesama',
            'meta_description' => 'Informasi layanan, dokter, dan berita terbaru RSU Sakina Idaman di Sleman, Yogyakarta.',
        ];
    }

    /**
     * @return array<int, array{slug: string, title: string, excerpt: string, meta_title: string, meta_description: string}>
     */
    public static function pages(): array
    {
        $organization = self::organization();
        $name = $organization['name'];

        return [
            [
                'slug' => 'home',
                'title' => $name,
                'excerpt' => 'Peduli Sesama. Melayani masyarakat sejak 1993.',
                'meta_title' => $name.' — Peduli Sesama',
                'meta_description' => 'Informasi layanan, dokter, dan berita terbaru '.$name.' di Sleman, Yogyakarta.',
            ],
            [
                'slug' => 'tentang',
                'title' => 'Tentang Kami',
                'excerpt' => 'Profil, sejarah, visi, dan misi '.$name.'.',
                'meta_title' => 'Tentang & Hubungi Kami — '.$name,
                'meta_description' => 'Profil institusi, visi misi, standar mutu pelayanan, alamat lengkap, dan kontak '.$name.'.',
            ],
            [
                'slug' => 'layanan',
                'title' => 'Layanan Medis',
                'excerpt' => 'Daftar layanan medis dan penunjang '.$name.'.',
                'meta_title' => 'Layanan Medis — '.$name,
                'meta_description' => 'Daftar poliklinik, IGD 24 jam, rawat inap, dan penunjang diagnostik di '.$name.'.',
            ],
            [
                'slug' => 'dokter',
                'title' => 'Dokter & Jadwal',
                'excerpt' => 'Daftar dokter dan jadwal praktik '.$name.'.',
                'meta_title' => 'Dokter & Jadwal Praktik — '.$name,
                'meta_description' => 'Cari dokter spesialis dan jadwal praktik di '.$name.'.',
            ],
            [
                'slug' => 'alur-pendaftaran',
                'title' => 'Alur Pendaftaran',
                'excerpt' => 'Panduan pendaftaran pasien '.$name.'.',
                'meta_title' => 'Alur Pendaftaran Pasien — '.$name,
                'meta_description' => 'Panduan langkah pendaftaran rawat jalan dan rawat inap beserta dokumen yang perlu disiapkan.',
            ],
            [
                'slug' => 'karir-mitra',
                'title' => 'Karir & Mitra',
                'excerpt' => 'Informasi karir dan kemitraan '.$name.'.',
                'meta_title' => 'Karir & Mitra — '.$name,
                'meta_description' => 'Informasi lowongan serta mitra penjaminan dan rujukan '.$name.'.',
            ],
            [
                'slug' => 'blog',
                'title' => 'Informasi & Edukasi',
                'excerpt' => 'Artikel dan pengumuman resmi '.$name.'.',
                'meta_title' => 'Informasi & Edukasi Kesehatan — '.$name,
                'meta_description' => 'Artikel edukasi kesehatan, informasi layanan, dan pengumuman resmi dari '.$name.'.',
            ],
        ];
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public static function services(): array
    {
        return [
            [
                'slug' => 'igd',
                'title' => 'Unit Gawat Darurat (IGD)',
                'excerpt' => 'Unit Gawat Darurat RSU Sakina Idaman melayani kasus gawat darurat medis, bedah, maupun non-bedah selama 24 jam.',
                'category' => 'Layanan Darurat',
                'schedule_summary' => '24 Jam',
                'location' => '',
                'image' => 'igd.jpg',
                'gallery' => [],
                'highlights' => [
                    'Dokter dan perawat jaga yang profesional dan terlatih.',
                    'Farmasi, radiologi, dan laboratorium 24 jam.',
                    'Layanan ambulans cepat tanggap 24 jam.',
                ],
                'content' => self::document([
                    'Unit Gawat Darurat RSU Sakina Idaman melayani kasus gawat darurat medis, bedah, maupun non-bedah setiap saat.',
                    'Pelayanan didukung dokter dan perawat jaga serta fasilitas penunjang yang disebutkan rumah sakit, termasuk farmasi, radiologi, laboratorium, dan ambulans 24 jam.',
                ]),
            ],
            [
                'slug' => 'poliklinik-rawat-jalan',
                'title' => 'Poliklinik Rawat Jalan',
                'excerpt' => 'Layanan poliklinik RSU Sakina Idaman dibuka mulai pukul 07.00 WIB hingga 21.00 WIB.',
                'category' => 'Rawat Jalan',
                'schedule_summary' => '07.00–21.00 WIB',
                'location' => '',
                'image' => 'rawat-jalan.jpg',
                'gallery' => [],
                'highlights' => [
                    'Klinik anak, obstetri dan ginekologi, penyakit dalam, mata, bedah, gigi, saraf, THT, dan rehabilitasi medik.',
                    'Informasi jadwal dokter dapat berubah sewaktu-waktu.',
                ],
                'content' => self::document([
                    'Poliklinik RSU Sakina Idaman melayani pasien rawat jalan melalui beragam klinik spesialis.',
                    'Informasi resmi rumah sakit menyebutkan layanan poliklinik dibuka mulai pukul 07.00 WIB hingga 21.00 WIB. Jadwal dokter dapat berubah sewaktu-waktu.',
                ]),
            ],
            [
                'slug' => 'kesehatan-ibu-dan-anak',
                'title' => 'Kesehatan Ibu dan Anak',
                'excerpt' => 'Layanan kesehatan ibu dan anak menyediakan informasi dan solusi terkait kehamilan serta pelayanan kesehatan anak.',
                'category' => 'Kesehatan Ibu dan Anak',
                'schedule_summary' => '',
                'location' => '',
                'image' => null,
                'gallery' => [],
                'highlights' => [],
                'content' => self::document([
                    'Kesehatan ibu dan anak merupakan bagian dari layanan RSU Sakina Idaman. Rumah sakit berawal dari pelayanan kebidanan dan kesehatan ibu-anak yang dirintis pada 1993.',
                ]),
            ],
            [
                'slug' => 'intensif-care',
                'title' => 'ICU, NICU, dan PICU',
                'excerpt' => 'Layanan perawatan intensif untuk pasien dewasa, bayi baru lahir, dan anak yang membutuhkan pemantauan khusus.',
                'category' => 'Perawatan Intensif',
                'schedule_summary' => 'Perawatan ICU 24 Jam',
                'location' => '',
                'image' => 'icu-1.jpg',
                'gallery' => ['icu-2.jpg', 'icu-3.jpg'],
                'highlights' => [
                    'ICU berada di bawah pengawasan dokter spesialis anestesiologi.',
                    'NICU merawat bayi baru lahir yang memerlukan perawatan khusus.',
                    'PICU melayani anak yang membutuhkan perawatan intensif.',
                ],
                'content' => self::document([
                    'RSU Sakina Idaman menyediakan ICU, NICU, dan PICU. Informasi rumah sakit menyebutkan layanan ICU beroperasi 24 jam di bawah pengawasan dokter spesialis anestesiologi.',
                    'NICU ditujukan untuk bayi baru lahir yang memerlukan perawatan khusus, sedangkan PICU merawat anak yang membutuhkan perawatan intensif.',
                ]),
            ],
            [
                'slug' => 'rawat-inap',
                'title' => 'Rawat Inap',
                'excerpt' => 'RSU Sakina Idaman menyediakan pilihan ruang perawatan rawat inap, termasuk VIP serta kelas 1, 2, dan 3.',
                'category' => 'Rawat Inap',
                'schedule_summary' => '',
                'location' => '',
                'image' => 'rawat-inap-vip.jpg',
                'gallery' => [
                    'rawat-inap-maskumambang.jpg',
                    'rawat-inap-kelas-2.jpg',
                    'rawat-inap-kelas-3.jpg',
                ],
                'highlights' => ['Pilihan ruang perawatan sesuai informasi rumah sakit.'],
                'content' => self::document([
                    'Layanan rawat inap RSU Sakina Idaman menyediakan beberapa pilihan ruang perawatan, termasuk VIP serta kelas 1, 2, dan 3.',
                ]),
            ],
            [
                'slug' => 'hemodialisa',
                'title' => 'Instalasi Hemodialisa',
                'excerpt' => 'Layanan hemodialisa atau cuci darah bagi pasien yang membutuhkan terapi pengganti fungsi ginjal.',
                'category' => 'Penunjang Medis',
                'schedule_summary' => 'Senin–Sabtu · 07.00–19.00 WIB',
                'location' => '',
                'image' => 'hemodialisa.jpg',
                'gallery' => [],
                'highlights' => [
                    'Melayani hemodialisa rutin dan travelling.',
                    'Layanan terbuka untuk pasien BPJS maupun umum.',
                ],
                'content' => self::document([
                    'Hemodialisa atau cuci darah merupakan tindakan medis untuk membantu menggantikan fungsi ginjal dalam menyaring hasil metabolisme dan membuang kelebihan cairan.',
                    'Informasi resmi rumah sakit menyebutkan layanan dibuka setiap Senin sampai Sabtu, dengan layanan pagi pukul 07.00–12.00 WIB dan siang pukul 12.00–19.00 WIB.',
                ]),
            ],
            [
                'slug' => 'layanan-penunjang',
                'title' => 'Layanan Penunjang Medis',
                'excerpt' => 'Layanan penunjang medis RSU Sakina Idaman mencakup laboratorium, radiologi, USG, ruang operasi, dan bank darah rumah sakit.',
                'category' => 'Penunjang Medis',
                'schedule_summary' => 'Laboratorium 24 Jam',
                'location' => '',
                'image' => null,
                'gallery' => [],
                'highlights' => [
                    'Laboratorium patologi klinik melayani 24 jam.',
                    'Layanan radiologi dan ultrasonografi.',
                    'Ruang operasi dan bank darah rumah sakit.',
                ],
                'content' => self::document([
                    'Layanan penunjang RSU Sakina Idaman meliputi laboratorium patologi klinik yang melayani 24 jam, radiologi, ultrasonografi, ruang operasi, dan bank darah rumah sakit.',
                ]),
            ],
            [
                'slug' => 'poli-spesialis-gigi',
                'title' => 'Poli Spesialis Gigi',
                'excerpt' => 'Poli gigi melayani konsultasi, tindakan, dan bedah gigi untuk pasien dewasa maupun anak.',
                'category' => 'Poliklinik Spesialis',
                'schedule_summary' => '',
                'location' => '',
                'image' => null,
                'gallery' => [],
                'highlights' => [],
                'content' => self::document([
                    'Poli gigi RSU Sakina Idaman melayani konsultasi, tindakan, dan bedah gigi bagi pasien dewasa maupun anak.',
                ]),
            ],
        ];
    }

    /**
     * @return array<int, array{slug: string, name: string, specialty: string, excerpt: string, image: string|null}>
     */
    public static function doctors(): array
    {
        $doctors = [
            ['n-muh-artha', 'dr. Nur Muhammad Artha, M.Sc, M.Kes, Sp.A', 'Anak'],
            ['nizar-hero', 'dr. Nizar Hero K., M.Kes, Sp.OG', 'Obstetri & Ginekologi'],
            ['kristia', 'dr. Kristia Hermawan, M.Sc, Sp.A', 'Anak'],
            ['edi-patmini', 'dr. Edi Patmini Setya S., Sp.OG', 'Obstetri & Ginekologi'],
            ['desy-rusmawatiningtyas', 'dr. Desy Rusmawatiningtyas, Sp.A', 'Anak'],
            ['rina-fatmawati', 'dr. Rina Fatmawati, Sp.OG', 'Obstetri & Ginekologi'],
            ['indah-paranita', 'dr. Indah Paranita, Sp.JP', 'Jantung'],
            ['endah-rahmawati', 'dr. Endah Rahmawati, MA., Ph.D., Sp.OG', 'Obstetri & Ginekologi'],
            ['isti-haryani', 'dr. Isti Haryani, Sp.PD-FINASIM', 'Penyakit Dalam'],
            ['retno-sulistyowati', 'dr. Retno Sulistyowati, Sp.N', 'Saraf'],
            ['dessy-nurwahyuningtyas', 'dr. Dessy Nurwahyuningtyas, Sp.PD', 'Penyakit Dalam'],
            ['andre-stefanus-panggabean', 'dr. Andre Stefanus Panggabean, Sp.N', 'Saraf'],
            ['catur-sari', 'dr. Catur Sari Widyaningrum, Sp.PD', 'Penyakit Dalam'],
            ['aprilia-dyah-kusumawati', 'dr. Aprilia Dyah Kusumawati, Sp.N', 'Saraf'],
            ['agustina-widiastuti', 'dr. Agustina Widiastuti, Sp.B', 'Bedah'],
            ['ressa-nurzakiyah', 'dr. Ressa Nurzakiyah Zaenudin, M.Med.Sc., Sp.KJ', 'Kedokteran Jiwa'],
            ['amanda-shinta', 'dr. Amanda Nur Shinta Pertiwi, Sp.M, FIACLE', 'Mata'],
            ['ruri-karina-adelina', 'dr. Ruri Karina Adelina, Sp.M', 'Mata'],
            ['nanny-herminingsih', 'drg. Nanny Herminingsih, Sp.BM', 'Gigi'],
            ['yuliani-purwantika', 'drg. Yuliani Purwantika, Sp.KGA', 'Gigi Anak'],
            ['nisa-mayasari', 'dr. Nisa Mayasari, Sp.KK', 'Kulit dan Kelamin'],
            ['windarti-isminarsih', 'dr. Windarti Isminarsih, Sp.THT-KL', 'THT-KL'],
            ['asriningrum', 'dr. Asriningrum, Sp.KFR', 'Kedokteran Fisik dan Rehabilitasi'],
            ['shinta-retno', 'dr. Shinta Retno Kusumowati, Sp.KJ', 'Kedokteran Jiwa'],
            ['desin-pambudi', 'dr. Desin Pambudi, M.Sc, Sp.S', 'Saraf'],
        ];

        $images = [
            'n-muh-artha' => 'dr-n-muh-artha.jpg',
            'nizar-hero' => 'dr-nizar-hero.jpg',
            'kristia' => 'dr-kristia.jpg',
            'edi-patmini' => 'dr-edi-patmini.webp',
            'desy-rusmawatiningtyas' => 'dr-desy-rusmawatiningtyas.jpg',
            'rina-fatmawati' => 'dr-rina-fatmawati.jpg',
            'endah-rahmawati' => 'dr-endah-rahmawati.jpg',
            'isti-haryani' => 'dr-isti-haryani.jpg',
            'retno-sulistyowati' => 'dr-retno-sulistyowati.jpg',
            'dessy-nurwahyuningtyas' => 'dr-dessy-nurwahyuningtyas.jpg',
            'andre-stefanus-panggabean' => 'dr-andre-stefanus-panggabean.jpg',
            'catur-sari' => 'dr-catur-sari.webp',
            'aprilia-dyah-kusumawati' => 'dr-aprilia-dyah-kusumawati.jpg',
            'agustina-widiastuti' => 'dr-agustina-widiastuti.webp',
            'ressa-nurzakiyah' => 'dr-ressa-nurzakiyah.jpg',
            'amanda-shinta' => 'dr-amanda-shinta.jpg',
            'ruri-karina-adelina' => 'dr-ruri-karina-adelina.webp',
            'nanny-herminingsih' => 'dr-nanny-herminingsih.jpg',
            'yuliani-purwantika' => 'dr-yuliani-purwantika.webp',
            'nisa-mayasari' => 'dr-nisa-mayasari.jpg',
            'windarti-isminarsih' => 'dr-windarti-isminarsih.jpg',
            'asriningrum' => 'dr-asriningrum.jpg',
            'shinta-retno' => 'dr-shinta-retno.webp',
        ];

        return collect($doctors)->map(fn (array $doctor): array => [
            'slug' => $doctor[0],
            'name' => $doctor[1],
            'specialty' => $doctor[2],
            'excerpt' => 'Dokter Spesialis '.$doctor[2].' RSU Sakina Idaman.',
            'image' => $images[$doctor[0]] ?? null,
        ])->all();
    }

    /**
     * @return array<int, array{name: string, partner_type: string, coverage: string}>
     */
    public static function partners(): array
    {
        return [
            [
                'name' => 'Mitra penjaminan swasta',
                'partner_type' => 'Logo pada materi resmi rumah sakit',
                'coverage' => 'AdMedika, AA International Indonesia, Prudential, Mandiri Inhealth, BNI Life, dan Allianz.',
            ],
            [
                'name' => 'Penyedia yang disebut bersama TPA Medilink',
                'partner_type' => 'Informasi kerja sama rumah sakit',
                'coverage' => 'Allianz, Lifepal Monash University, Mega Insurance, Mega Kesehatan, Lifepal Gayo Mineral, dan Takaful Keluarga.',
            ],
            [
                'name' => 'Mitra lainnya yang disebut rumah sakit',
                'partner_type' => 'Informasi kerja sama rumah sakit',
                'coverage' => 'AIA, BNI Life, Prudential, BRI Life, Sinarmas, Healthmetric, dan Halodoc.',
            ],
        ];
    }

    /**
     * @return array<int, array{slug: string, title: string, excerpt: string, published_at: string, content: array<string, mixed>}>
     */
    public static function posts(): array
    {
        return [
            [
                'slug' => 'rsu-sakina-idaman-raih-penghargaan-fasilitas-kesehatan-terbaik-program-jkn-2026',
                'title' => 'RSU Sakina Idaman Raih Penghargaan Fasilitas Kesehatan Terbaik Program JKN 2026',
                'excerpt' => 'RSU Sakina Idaman meraih penghargaan sebagai Fasilitas Kesehatan Terbaik dalam Pelayanan Kesehatan Program JKN Tingkat Kantor Cabang Sleman Tahun 2026, Kategori RS Kelas C.',
                'published_at' => '2026-12-09 09:25:14',
                'image' => 'berita-penghargaan-jkn.jpeg',
                'content' => self::document([
                    'RSU Sakina Idaman meraih penghargaan sebagai Fasilitas Kesehatan Terbaik dalam Pelayanan Kesehatan Program JKN Tingkat Kantor Cabang Sleman Tahun 2026, Kategori RS Kelas C.',
                    'BPJS Kesehatan menyerahkan penghargaan ini dalam Pertemuan Nasional Fasilitas Kesehatan BPJS Kesehatan Tahun 2026 “Seva Paramahita Award” sebagai bentuk apresiasi atas komitmen fasilitas kesehatan dalam melayani peserta JKN.',
                    'Penghargaan ini bukan sekadar pencapaian, melainkan kepercayaan yang menjadi tanggung jawab untuk terus menghadirkan pelayanan kesehatan yang profesional, humanis, dan berorientasi pada kebutuhan pasien.',
                    'Terima kasih kepada seluruh Civitas RSU Sakina Idaman atas dedikasi, kerja sama, dan semangat untuk terus memberikan yang terbaik.',
                    'Selain itu, kami mengucapkan terima kasih kepada seluruh pasien serta peserta JKN yang telah mempercayakan pelayanan kesehatannya kepada kami.',
                    'Hari ini menuai apresiasi, esok terus berinovasi. RSU Sakina Idaman, Peduli Sesama.',
                ]),
            ],
            [
                'slug' => 'dokumen-identitas-sebelum-berobat-ke-rsu-sakina-idaman',
                'title' => 'Ingin Berobat Lebih Cepat dan Praktis? Siapkan Dokumen Identitas Ini Sebelum Berkunjung ke RSU Sakina Idaman',
                'excerpt' => 'Siapkan dokumen identitas pasien sebelum berkunjung ke RSU Sakina Idaman untuk mendukung kelancaran pelayanan dan keakuratan data administrasi.',
                'published_at' => '2026-12-08 10:01:38',
                'image' => 'berita-identitas.jpg',
                'content' => self::document([
                    'Setiap pasien tentu berharap mendapatkan penanganan medis yang sigap dan efisien. Untuk mendukung kelancaran pelayanan kesehatan serta keakuratan data administrasi, pasien dan keluarga perlu menyiapkan dokumen identitas sebelum berobat ke RSU Sakina Idaman.',
                    'Pasien dewasa diwajibkan membawa Kartu Tanda Penduduk Elektronik (e-KTP). Bagi pasien anak yang belum memiliki KTP, keluarga wajib menunjukkan Kartu Keluarga (KK) yang memuat data pasien.',
                    'Untuk pasien bayi berusia 0–60 hari, identitas ibu kandung berupa e-KTP dapat digunakan. Bayi tetap didaftarkan sebagai pasien tersendiri serta wajib memiliki nomor rekam medis dan pencatatan pelayanan terpisah dari ibu kandung.',
                    'Pasien bayi berusia lebih dari 60 hari perlu menunjukkan Akta Kelahiran. Jika belum tersedia, dokumen pendukung yang dapat ditunjukkan adalah KK yang memuat data bayi atau surat keterangan kelahiran dari fasilitas pelayanan kesehatan atau tenaga kesehatan yang membantu persalinan.',
                    'Pasien warga negara asing wajib menunjukkan paspor yang masih berlaku sebagai dokumen identitas resmi.',
                    'Seluruh dokumen digunakan sebagai dasar pencatatan identitas pasien serta penyelenggaraan rekam medis. Pasien, keluarga, atau pihak yang mewakili diharapkan memberikan data secara benar, lengkap, dan sesuai dokumen kependudukan yang sah.',
                ]),
            ],
            [
                'slug' => 'rsu-sakina-idaman-bekerja-sama-dengan-tpa-medilink',
                'title' => 'RSU Sakina Idaman Resmi Bekerja Sama dengan TPA Medilink, Akses Layanan Kesehatan Kini Semakin Mudah',
                'excerpt' => 'RSU Sakina Idaman bekerja sama dengan Third Party Administrator (TPA) Medilink untuk memudahkan akses layanan kesehatan bagi peserta asuransi.',
                'published_at' => '2026-12-07 07:52:31',
                'image' => 'berita-medilink.jpeg',
                'content' => self::document([
                    'Demi memudahkan akses layanan kesehatan, RSU Sakina Idaman telah bekerja sama dengan Third Party Administrator (TPA) layanan asuransi Medilink.',
                    'Melalui kerja sama ini, peserta Medilink dapat mengakses layanan kesehatan di RSU Sakina Idaman.',
                    'Layanan yang disebut dalam informasi kerja sama Medilink mencakup Allianz, Lifepal Monash University, Mega Insurance, Mega Kesehatan, Lifepal Gayo Mineral, dan Takaful Keluarga.',
                    'Selain Medilink, rumah sakit juga menyebut kerja sama dengan AIA, BNI Life, Prudential, BRI Life, Sinarmas, Healthmetric, dan Halodoc.',
                    'Pasien dapat memanfaatkan polis asuransi untuk mengakses layanan kesehatan sesuai ketentuan penjamin.',
                ]),
            ],
        ];
    }

    /**
     * @param  array<int, string>  $paragraphs
     * @return array<string, mixed>
     */
    private static function document(array $paragraphs): array
    {
        return [
            'type' => 'doc',
            'content' => collect($paragraphs)->map(fn (string $text): array => [
                'type' => 'paragraph',
                'content' => [['type' => 'text', 'text' => $text]],
            ])->all(),
        ];
    }
}
