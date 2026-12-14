<?php

declare(strict_types=1);

use App\Models\ContentType;
use App\Models\Entry;
use App\Models\Menu;
use App\Models\User;
use Database\Seeders\ContentTypeSeeder;
use Database\Seeders\RolePermissionSeeder;
use Database\Seeders\SakinaIdamanSeeder;
use Illuminate\Support\Carbon;

beforeEach(function (): void {
    $this->seed(RolePermissionSeeder::class);
    $this->seed(ContentTypeSeeder::class);
});

test('home banner uses rounded outer shell', function (): void {
    $this->get(route('home'))
        ->assertOk()
        ->assertSee('theme-hero mx-4 mt-4 overflow-hidden rounded-2xl border sm:mx-6 lg:mx-auto lg:max-w-7xl lg:rounded-3xl', false);
});

test('home page renders published posts', function (): void {
    $author = User::factory()->create();
    $postType = ContentType::query()->where('handle', 'post')->firstOrFail();

    Entry::query()->create([
        'content_type_id' => $postType->id,
        'author_id' => $author->id,
        'title' => 'Post Terbit',
        'slug' => 'post-terbit',
        'excerpt' => 'Ringkasan',
        'content' => ['type' => 'doc', 'content' => [['type' => 'paragraph', 'content' => [['type' => 'text', 'text' => 'Halo']]]]],
        'status' => 'published',
        'published_at' => Carbon::now()->subHour(),
    ]);

    $this->get(route('home'))->assertOk()->assertSee('Post Terbit');
});

test('home shows verified Sakina Idaman profile information without demo content', function (): void {
    $this->get(route('home'))
        ->assertOk()
        ->assertSee('RSU Sakina Idaman')
        ->assertSee('Peduli Sesama')
        ->assertSee('117')
        ->assertDontSee('Terakreditasi Paripurna')
        ->assertDontSee('RS Hikangkasn Medika')
        ->assertDontSee('R. Kartika');
});

test('public pages use local Sakina images and show verified private insurers instead of accreditation', function (): void {
    $this->get(route('home'))
        ->assertOk()
        ->assertSee('/images/sakina-idaman/logo-sakina.png', false)
        ->assertSee('/images/sakina-idaman/beranda-min.jpg', false)
        ->assertDontSee('Terakreditasi Paripurna')
        ->assertDontSee('LARS DHP');

    $this->get(route('careers-partners.index'))
        ->assertOk()
        ->assertSee('Allianz')
        ->assertSee('AIA')
        ->assertSee('Prudential')
        ->assertDontSee('Asuransi Kesehatan Korporasi')
        ->assertDontSee('LARS DHP');

    $this->get(route('about.index'))
        ->assertOk()
        ->assertDontSee('akreditasi Paripurna')
        ->assertDontSee('LARS DHP');
});

test('service and doctor listings use their official local photographs', function (): void {
    $this->get(route('services.index'))
        ->assertOk()
        ->assertSee('/images/sakina-idaman/igd.jpg', false)
        ->assertSee('/images/sakina-idaman/rawat-inap-vip.jpg', false);

    $this->get(route('doctors.index'))
        ->assertOk()
        ->assertSee('/images/sakina-idaman/dr-nizar-hero.jpg', false)
        ->assertSee('/images/sakina-idaman/dr-ruri-karina-adelina.webp', false)
        ->assertSee('/images/sakina-idaman/dr-shinta-retno.webp', false);
});

test('public mobile navigation preserves configured header links and active state', function (): void {
    $menu = Menu::query()->create([
        'name' => 'Header Utama',
        'handle' => 'header',
        'location' => 'header',
    ]);
    $menu->items()->create([
        'label' => 'Layanan',
        'type' => 'url',
        'url' => '/layanan',
        'target' => '_blank',
        'sort_order' => 0,
        'is_active' => true,
    ]);

    $this->get(route('services.index'))
        ->assertOk()
        ->assertSee('data-mobile-nav-link', false)
        ->assertSee('aria-current="page"', false)
        ->assertSee('href="/layanan"', false)
        ->assertSee('target="_blank"', false);
});

test('public select controls expose accessible custom dropdown enhancements', function (): void {
    $this->get(route('home'))
        ->assertOk()
        ->assertSee('data-select-dropdown', false)
        ->assertSee('hero-doctor-specialty-label', false);

    $this->get(route('doctors.index'))
        ->assertOk()
        ->assertSee('data-select-dropdown', false)
        ->assertSee('doctor-specialty-label', false);

    $this->get(route('about.index'))
        ->assertOk()
        ->assertSee('data-select-dropdown', false)
        ->assertSee('contact-topic-label', false);
});

test('news cards and articles display their locally stored official cover image', function (): void {
    User::factory()->create();
    $this->seed(SakinaIdamanSeeder::class);

    $slug = 'rsu-sakina-idaman-raih-penghargaan-fasilitas-kesehatan-terbaik-program-jkn-2026';

    $this->get(route('blog.index'))
        ->assertOk()
        ->assertSee('/images/sakina-idaman/berita-penghargaan-jkn.jpeg', false);

    $this->get(route('blog.show', $slug))
        ->assertOk()
        ->assertSee('/images/sakina-idaman/berita-penghargaan-jkn.jpeg', false);
});

test('service listing uses Sakina Idaman services instead of demo services', function (): void {
    $this->get(route('services.index'))
        ->assertOk()
        ->assertSee('Instalasi Hemodialisa')
        ->assertSee('Unit Gawat Darurat')
        ->assertDontSee('Pusat Jantung & Pembuluh Darah');
});

test('doctor directory uses public Sakina Idaman profiles without asserting practice status', function (): void {
    $this->get(route('doctors.index'))
        ->assertOk()
        ->assertSee('dr. Nur Muhammad Artha')
        ->assertSee('dr. Ruri Karina Adelina')
        ->assertDontSee('Praktik hari ini')
        ->assertDontSee('dr. Aditya Mahendra');
});

test('doctor profile does not present an unverified recurring schedule', function (): void {
    $this->get(route('doctors.show', 'n-muh-artha'))
        ->assertOk()
        ->assertSee('/images/sakina-idaman/dr-n-muh-artha.jpg', false)
        ->assertSee('Hubungi loket pendaftaran untuk jadwal praktik terbaru.')
        ->assertDontSee('Jadwal Praktik Mingguan');
});

test('about page shows source-verified history and contact information', function (): void {
    $this->get(route('about.index'))
        ->assertOk()
        ->assertSee('tahun 1993')
        ->assertSee('18 Mei 1995')
        ->assertSee('082322796447')
        ->assertSee('0274-5018221')
        ->assertDontSee('Kebayoran Baru')
        ->assertDontSee('KARS');
});

test('home uses the expressive public theme with doctor-first actions', function (): void {
    $this->get(route('home'))
        ->assertOk()
        ->assertSee('RSU Sakina Idaman')
        ->assertSee('Cari Dokter')
        ->assertSee('IGD 24 Jam')
        ->assertSee('theme-hero');
});

test('blog page renders archive and single post renders content', function (): void {
    $author = User::factory()->create();
    $postType = ContentType::query()->where('handle', 'post')->firstOrFail();

    Entry::query()->create([
        'content_type_id' => $postType->id,
        'author_id' => $author->id,
        'title' => 'Artikel Satu',
        'slug' => 'artikel-satu',
        'excerpt' => 'Ringkasan',
        'content' => ['type' => 'doc', 'content' => [['type' => 'paragraph', 'content' => [['type' => 'text', 'text' => 'Isi artikel']]]]],
        'status' => 'published',
        'published_at' => Carbon::now()->subHour(),
    ]);

    $this->get(route('blog.index'))->assertOk()->assertSee('Artikel Satu');
    $this->get(route('blog.show', 'artikel-satu'))->assertOk()->assertSee('Isi artikel');
});

test('published page resolves by slug and search finds post', function (): void {
    $author = User::factory()->create();
    $pageType = ContentType::query()->where('handle', 'page')->firstOrFail();
    $postType = ContentType::query()->where('handle', 'post')->firstOrFail();

    Entry::query()->create([
        'content_type_id' => $pageType->id,
        'author_id' => $author->id,
        'title' => 'Tentang Kami',
        'slug' => 'tentang-kami',
        'content' => ['type' => 'doc', 'content' => [['type' => 'paragraph', 'content' => [['type' => 'text', 'text' => 'Profil']]]]],
        'status' => 'published',
        'published_at' => Carbon::now()->subHour(),
    ]);

    Entry::query()->create([
        'content_type_id' => $postType->id,
        'author_id' => $author->id,
        'title' => 'Laravel CMS',
        'slug' => 'laravel-cms',
        'content' => ['type' => 'doc', 'content' => []],
        'status' => 'published',
        'published_at' => Carbon::now()->subHour(),
    ]);

    $this->get(route('page.show', 'tentang-kami'))->assertOk()->assertSee('Profil');
    $this->get(route('search', ['q' => 'Laravel']))->assertOk()->assertSee('Laravel CMS');
});

test('published pages render versioned builder sections without interpreting user markup', function (): void {
    $author = User::factory()->create();
    $pageType = ContentType::query()->where('handle', 'page')->firstOrFail();

    Entry::query()->create([
        'content_type_id' => $pageType->id,
        'author_id' => $author->id,
        'title' => 'Tentang Layanan',
        'slug' => 'tentang-layanan',
        'content' => [
            'type' => 'section-builder',
            'version' => 1,
            'sections' => [
                [
                    'id' => 'intro',
                    'type' => 'text',
                    'data' => [
                        'document' => [
                            'type' => 'doc',
                            'content' => [
                                ['type' => 'paragraph', 'content' => [['type' => 'text', 'text' => '<script>alert(1)</script>']]],
                            ],
                        ],
                    ],
                ],
            ],
        ],
        'status' => 'published',
        'published_at' => Carbon::now()->subHour(),
    ]);

    $this->get(route('page.show', 'tentang-layanan'))
        ->assertOk()
        ->assertSee('data-builder-section="text"', false)
        ->assertSee('&lt;script&gt;alert(1)&lt;/script&gt;', false)
        ->assertDontSee('<script>alert(1)</script>', false);
});

test('public pages render all supported builder block types', function (): void {
    $author = User::factory()->create();
    $pageType = ContentType::query()->where('handle', 'page')->firstOrFail();
    $sections = [
        ['id' => 'text', 'type' => 'text', 'data' => ['document' => ['type' => 'doc', 'content' => [['type' => 'paragraph', 'content' => [['type' => 'text', 'text' => 'Teks']]]]]]],
        ['id' => 'image', 'type' => 'image', 'data' => ['src' => '/images/example.jpg', 'alt' => 'Gambar', 'caption' => 'Keterangan']],
        ['id' => 'button', 'type' => 'button', 'data' => ['label' => 'Dokter', 'url' => '/dokter']],
        ['id' => 'columns', 'type' => 'columns', 'data' => ['columns' => [['title' => 'Kolom satu', 'text' => 'Isi satu'], ['title' => 'Kolom dua', 'text' => 'Isi dua']]]],
        ['id' => 'cta', 'type' => 'cta', 'data' => ['title' => 'Hubungi kami', 'text' => 'Kami siap membantu.', 'button_label' => 'Kontak', 'button_url' => '/tentang']],
        ['id' => 'list', 'type' => 'list', 'data' => ['title' => 'Langkah', 'variant' => 'steps', 'items' => ['Pertama', 'Kedua']]],
        ['id' => 'quote', 'type' => 'quote', 'data' => ['quote' => 'Pelayanan baik.', 'attribution' => 'Pasien', 'role' => 'Rawat jalan']],
        ['id' => 'gallery', 'type' => 'gallery', 'data' => ['images' => [['src' => '/images/one.jpg', 'alt' => 'Foto satu']]]],
        ['id' => 'stats', 'type' => 'stats', 'data' => ['title' => 'Ringkasan', 'items' => [['value' => '24 jam', 'label' => 'IGD', 'note' => 'Setiap hari']]]],
        ['id' => 'video', 'type' => 'video', 'data' => ['url' => 'https://youtu.be/abc123xyz89', 'title' => 'Profil rumah sakit']],
    ];

    Entry::query()->create([
        'content_type_id' => $pageType->id,
        'author_id' => $author->id,
        'title' => 'Semua Blok',
        'slug' => 'semua-blok',
        'content' => ['type' => 'section-builder', 'version' => 1, 'sections' => $sections],
        'status' => 'published',
        'published_at' => Carbon::now()->subHour(),
    ]);

    $response = $this->get(route('page.show', 'semua-blok'))->assertOk();
    foreach (['text', 'image', 'button', 'columns', 'cta', 'list', 'quote', 'gallery', 'stats', 'video'] as $type) {
        $response->assertSee('data-builder-section="'.$type.'"', false);
    }

    $response->assertSee('https://www.youtube-nocookie.com/embed/abc123xyz89', false)
        ->assertSee('Kolom satu')
        ->assertSee('Profil rumah sakit');
});

test('homepage renders saved dynamic sections in the configured order exactly once', function (): void {
    $author = User::factory()->create();
    $pageType = ContentType::query()->where('handle', 'page')->firstOrFail();

    Entry::query()->create([
        'content_type_id' => $pageType->id,
        'author_id' => $author->id,
        'title' => 'Beranda Terbaru',
        'slug' => 'home',
        'content' => [
            'type' => 'section-builder',
            'version' => 1,
            'sections' => [
                ['id' => 'services', 'type' => 'home_services', 'data' => []],
                ['id' => 'hero', 'type' => 'home_hero', 'data' => []],
            ],
        ],
        'status' => 'published',
        'published_at' => Carbon::now()->subHour(),
    ]);

    $response = $this->get(route('home'))->assertOk();
    $html = (string) $response->getContent();
    $servicesPosition = strpos($html, 'data-builder-section="home_services"');
    $heroPosition = strpos($html, 'data-builder-section="home_hero"');

    expect($servicesPosition)->toBeInt()
        ->and($heroPosition)->toBeInt()
        ->and($servicesPosition)->toBeLessThan($heroPosition)
        ->and(substr_count($html, 'data-builder-section="home_services"'))->toBe(1)
        ->and(substr_count($html, 'data-builder-section="home_hero"'))->toBe(1);
});

test('homepage statistics section respects its configured item limit', function (): void {
    $author = User::factory()->create();
    $pageType = ContentType::query()->where('handle', 'page')->firstOrFail();

    Entry::query()->create([
        'content_type_id' => $pageType->id,
        'author_id' => $author->id,
        'title' => 'Beranda Statistik',
        'slug' => 'home',
        'content' => [
            'type' => 'section-builder',
            'version' => 1,
            'sections' => [
                ['id' => 'stats', 'type' => 'home_stats', 'data' => ['limit' => 1]],
            ],
        ],
        'status' => 'published',
        'published_at' => Carbon::now()->subHour(),
    ]);

    $this->get(route('home'))
        ->assertOk()
        ->assertSee('Tempat tidur pasien')
        ->assertDontSee('Jam layanan poliklinik');
});

test('hospital theme pages and json-ld render correctly', function (): void {
    $this->get(route('home'))
        ->assertOk()
        ->assertSee('"@type":"Hospital"', false)
        ->assertSee('Layanan Medis')
        ->assertSee('Tim Dokter Spesialis');

    $this->get(route('services.index'))
        ->assertOk()
        ->assertSee('Instalasi Hemodialisa');

    $this->get(route('services.show', 'igd'))
        ->assertOk()
        ->assertSee('Unit Gawat Darurat');

    $this->get(route('doctors.index', ['q' => 'Nur']))
        ->assertOk()
        ->assertSee('dr. Nur Muhammad Artha');

    $this->get(route('doctors.show', 'n-muh-artha'))
        ->assertOk()
        ->assertSee('"@type":"Physician"', false)
        ->assertSee('Profil Klinis');

    $this->get(route('registration.index'))
        ->assertOk()
        ->assertSee('Rawat Jalan')
        ->assertSee('Rawat Inap');

    $this->get(route('careers-partners.index'))
        ->assertOk()
        ->assertSee('Lowongan Tersedia')
        ->assertSee('Allianz');

    $this->get(route('about.index'))
        ->assertOk()
        ->assertSee('Formulir Kontak');
});

test('contact form validates and accepts valid submissions', function (): void {
    $this->post(route('contact.submit'), [
        'name' => '',
        'phone' => '',
        'topic' => 'pendaftaran',
        'message' => 'pendek',
    ])->assertSessionHasErrors(['name', 'phone', 'message', 'consent']);

    $this->post(route('contact.submit'), [
        'name' => 'Budi Santoso',
        'phone' => '08123456789',
        'email' => 'budi@example.com',
        'topic' => 'jadwal-dokter',
        'message' => 'Mohon informasi jadwal poliklinik penyakit dalam minggu ini.',
        'consent' => '1',
    ])->assertRedirect(route('about.index').'#hubungi')
        ->assertSessionHas('contact_success');
});
