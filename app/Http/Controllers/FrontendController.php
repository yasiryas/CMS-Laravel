<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\Entry;
use App\Models\Redirect;
use App\Models\Setting;
use App\Modules\Themes\HospitalProfileData;
use App\Modules\Themes\ThemeManager;
use App\Support\ActivityLogger;
use App\Support\ContentLayout;
use App\Support\SeoMeta;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Cache;
use Illuminate\View\View;

class FrontendController extends Controller
{
    private readonly string $titleSeparator;

    public function __construct(
        private readonly ThemeManager $themes,
        private readonly HospitalProfileData $hospital,
    ) {
        $this->titleSeparator = trim((string) Setting::getValue('seo_separator', '—')) ?: '—';
    }

    public function home(): View
    {
        $page = Entry::query()
            ->whereHas('contentType', fn ($q) => $q->where('handle', 'page'))
            ->where('slug', 'home')
            ->published()
            ->first();

        return $this->homepageView($page);
    }

    public function preview(Entry $entry): View
    {
        $this->authorize('update', $entry);
        $entry->loadMissing(['author:id,name', 'contentType:id,handle,name', 'terms.taxonomy:id,name']);

        if (! in_array($entry->contentType?->handle, ['post', 'page'], true)) {
            abort(404);
        }

        if ($entry->contentType?->handle === 'page' && $entry->slug === 'home') {
            return $this->homepageView($entry, true);
        }

        $organization = $this->hospital->organization();
        $isPostEntry = $entry->contentType?->handle === 'post';
        $breadcrumbs = [
            ['name' => 'Beranda', 'url' => route('home')],
            ...($isPostEntry ? [['name' => 'Informasi', 'url' => route('blog.index')]] : []),
            ['name' => $entry->breadcrumb_title ?: $entry->title, 'url' => null],
        ];

        return view($this->themes->view('entry'), $this->shared(array_merge([
            'entry' => $entry,
            'contentLayout' => ContentLayout::isBuilderContent($entry->content)
                ? ContentLayout::normalize($entry->content)
                : null,
        ], $this->entrySeoPayload($entry, '', $entry->title.' '.$this->titleSeparator.' '.$organization['name'], $entry->excerpt, [
            'canonical' => null,
            'noindex' => true,
            'breadcrumbs' => $breadcrumbs,
        ]))));
    }

    private function homepageView(?Entry $page, bool $isPreview = false): View
    {
        $posts = Entry::query()
            ->with(['author:id,name', 'contentType:id,handle', 'terms.taxonomy:id,name'])
            ->whereHas('contentType', fn ($q) => $q->where('handle', 'post'))
            ->published()
            ->latest('published_at')
            ->limit(3)
            ->get();

        $services = $this->hospital->services();
        $doctors = $this->hospital->doctors();
        $specialties = $doctors->pluck('specialty')->filter()->unique()->values();
        $organization = $this->hospital->organization();
        $homeLayout = $page !== null && ContentLayout::isBuilderContent($page->content)
            ? ContentLayout::normalize($page->content, true)
            : null;

        $homeSeo = $page instanceof Entry
            ? $this->entrySeoPayload($page, route('home'), $organization['name'].' '.$this->titleSeparator.' Pelayanan Kesehatan Terpadu', $organization['tagline'], [
                'canonical' => $isPreview ? null : ($page->canonical_url ?: route('home')),
                'noindex' => $isPreview,
                'breadcrumbs' => [],
            ])
            : [
                'title' => $organization['name'].' '.$this->titleSeparator.' Pelayanan Kesehatan Terpadu',
                'metaDescription' => $organization['tagline'],
                'canonical' => $isPreview ? null : route('home'),
                'noindex' => $isPreview,
                'breadcrumbs' => [],
            ];

        return view($this->themes->view('home'), $this->shared(array_merge([
            'posts' => $posts,
            'page' => $page,
            'homeLayout' => $homeLayout,
            'services' => $services->take(6),
            'doctors' => $doctors,
            'specialties' => $specialties,
            'stats' => $this->hospital->stats(),
            'testimonials' => $this->hospital->testimonials()->take(3),
            'registrationFlows' => $this->hospital->registrationFlows(),
        ], $homeSeo)));
    }

    public function services(Request $request): View
    {
        $category = trim((string) $request->query('kategori', ''));
        $services = $this->hospital->services();
        $categories = $services->pluck('category')->filter()->unique()->values();

        $filtered = $services->when($category !== '', function ($collection) use ($category) {
            return $collection->filter(fn (array $item): bool => mb_strtolower((string) $item['category']) === mb_strtolower($category));
        })->values();

        $organization = $this->hospital->organization();

        return view($this->themes->view('services.index'), $this->shared([
            'title' => 'Layanan Medis '.$this->titleSeparator.' '.$organization['name'],
            'metaDescription' => 'Daftar poliklinik spesialis, instalasi gawat darurat 24 jam, rawat inap, dan penunjang diagnostik di '.$organization['name'].'.',
            'canonical' => route('services.index'),
            'schemaType' => 'CollectionPage',
            'breadcrumbs' => [
                ['name' => 'Beranda', 'url' => route('home')],
                ['name' => 'Layanan', 'url' => route('services.index')],
            ],
            'services' => $filtered,
            'categories' => $categories,
            'activeCategory' => $category,
        ]));
    }

    public function service(string $slug): View
    {
        $service = $this->hospital->findService($slug);
        abort_if($service === null, 404);

        $organization = $this->hospital->organization();
        $relatedServices = $this->hospital->services()
            ->where('slug', '!=', $slug)
            ->take(3)
            ->values();

        return view($this->themes->view('services.show'), $this->shared([
            'title' => ($service['meta_title'] ?: $service['title']).' '.$this->titleSeparator.' '.$organization['name'],
            'metaDescription' => $service['meta_description'] ?: $service['excerpt'],
            'canonical' => route('services.show', $slug),
            'schemaType' => 'MedicalWebPage',
            'breadcrumbs' => [
                ['name' => 'Beranda', 'url' => route('home')],
                ['name' => 'Layanan', 'url' => route('services.index')],
                ['name' => $service['title'], 'url' => route('services.show', $slug)],
            ],
            'service' => $service,
            'relatedServices' => $relatedServices,
        ]));
    }

    public function doctors(Request $request): View
    {
        $q = trim((string) $request->query('q', ''));
        $specialty = trim((string) $request->query('spesialisasi', ''));

        $allDoctors = $this->hospital->doctors();
        $specialties = $allDoctors->pluck('specialty')->filter()->unique()->values();

        $doctors = $allDoctors
            ->when($q !== '', function ($collection) use ($q) {
                $needle = mb_strtolower($q);

                return $collection->filter(function (array $doctor) use ($needle): bool {
                    return str_contains(mb_strtolower((string) $doctor['name']), $needle)
                        || str_contains(mb_strtolower((string) $doctor['specialty']), $needle)
                        || str_contains(mb_strtolower((string) $doctor['excerpt']), $needle);
                });
            })
            ->when($specialty !== '', function ($collection) use ($specialty) {
                return $collection->filter(fn (array $doctor): bool => mb_strtolower((string) $doctor['specialty']) === mb_strtolower($specialty));
            })
            ->values();

        $organization = $this->hospital->organization();

        return view($this->themes->view('doctors.index'), $this->shared([
            'title' => 'Dokter & Jadwal Praktik '.$this->titleSeparator.' '.$organization['name'],
            'metaDescription' => 'Cari nama dokter spesialis, bidang keahlian, dan jadwal praktik harian di '.$organization['name'].'.',
            'canonical' => route('doctors.index'),
            'schemaType' => 'CollectionPage',
            'breadcrumbs' => [
                ['name' => 'Beranda', 'url' => route('home')],
                ['name' => 'Dokter', 'url' => route('doctors.index')],
            ],
            'doctors' => $doctors,
            'specialties' => $specialties,
            'filters' => [
                'q' => $q,
                'spesialisasi' => $specialty,
            ],
        ]));
    }

    public function doctor(string $slug): View
    {
        $doctor = $this->hospital->findDoctor($slug);
        abort_if($doctor === null, 404);

        $organization = $this->hospital->organization();

        return view($this->themes->view('doctors.show'), $this->shared([
            'title' => ($doctor['meta_title'] ?: $doctor['name']).' '.$this->titleSeparator.' '.$organization['name'],
            'metaDescription' => $doctor['meta_description'] ?: $doctor['excerpt'],
            'canonical' => route('doctors.show', $slug),
            'schemaType' => 'MedicalWebPage',
            'breadcrumbs' => [
                ['name' => 'Beranda', 'url' => route('home')],
                ['name' => 'Dokter', 'url' => route('doctors.index')],
                ['name' => $doctor['name'], 'url' => route('doctors.show', $slug)],
            ],
            'seoJsonLdExtraNodes' => [[
                '@type' => 'Physician',
                '@id' => route('doctors.show', $slug).'#physician',
                'name' => $doctor['name'],
                'medicalSpecialty' => $doctor['specialty'],
                'description' => $doctor['meta_description'] ?: $doctor['excerpt'],
                'url' => route('doctors.show', $slug),
                'worksFor' => [
                    '@type' => 'Hospital',
                    'name' => $organization['name'],
                ],
            ]],
            'doctor' => $doctor,
        ]));
    }

    public function registration(): View
    {
        $organization = $this->hospital->organization();

        return view($this->themes->view('registration'), $this->shared([
            'title' => 'Alur Pendaftaran Pasien '.$this->titleSeparator.' '.$organization['name'],
            'metaDescription' => 'Panduan langkah pendaftaran rawat jalan dan rawat inap beserta dokumen yang perlu disiapkan.',
            'canonical' => route('registration.index'),
            'breadcrumbs' => [
                ['name' => 'Beranda', 'url' => route('home')],
                ['name' => 'Alur Pendaftaran', 'url' => route('registration.index')],
            ],
            'flows' => $this->hospital->registrationFlows(),
        ]));
    }

    public function careersPartners(): View
    {
        $organization = $this->hospital->organization();

        return view($this->themes->view('careers-partners'), $this->shared([
            'title' => 'Karir & Mitra '.$this->titleSeparator.' '.$organization['name'],
            'metaDescription' => 'Informasi lowongan tenaga kesehatan, staf operasional, serta daftar mitra penjaminan dan rujukan.',
            'canonical' => route('careers-partners.index'),
            'breadcrumbs' => [
                ['name' => 'Beranda', 'url' => route('home')],
                ['name' => 'Karir & Mitra', 'url' => route('careers-partners.index')],
            ],
            'jobs' => $this->hospital->jobs(),
            'partners' => $this->hospital->partners(),
        ]));
    }

    public function about(): View
    {
        $organization = $this->hospital->organization();

        return view($this->themes->view('about'), $this->shared([
            'title' => 'Tentang & Hubungi Kami '.$this->titleSeparator.' '.$organization['name'],
            'metaDescription' => 'Profil institusi, visi misi, standar mutu pelayanan, alamat lengkap, dan formulir kontak '.$organization['name'].'.',
            'canonical' => route('about.index'),
            'breadcrumbs' => [
                ['name' => 'Beranda', 'url' => route('home')],
                ['name' => 'Tentang & Hubungi', 'url' => route('about.index')],
            ],
            'stats' => $this->hospital->stats(),
            'profile' => $this->hospital->profile(),
        ]));
    }

    public function submitContact(Request $request): RedirectResponse
    {
        if (filled($request->input('website'))) {
            return redirect()->to(route('about.index').'#hubungi')
                ->with('contact_success', 'Pesan Anda telah kami terima. Tim layanan pasien akan segera menindaklanjuti.');
        }

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'phone' => ['required', 'string', 'max:40'],
            'email' => ['nullable', 'email', 'max:160'],
            'topic' => ['required', 'string', 'in:pendaftaran,jadwal-dokter,layanan,kritik-saran,kerjasama'],
            'message' => ['required', 'string', 'min:10', 'max:2000'],
            'consent' => ['accepted'],
        ], [
            'name.required' => 'Nama lengkap wajib diisi.',
            'phone.required' => 'Nomor telepon atau WhatsApp wajib diisi.',
            'email.email' => 'Format alamat email belum valid.',
            'topic.required' => 'Pilih topik pesan.',
            'message.required' => 'Isi pesan wajib ditulis.',
            'message.min' => 'Pesan minimal 10 karakter agar tim kami dapat membantu dengan tepat.',
            'consent.accepted' => 'Setujui keterangan penggunaan data untuk mengirim pesan.',
        ]);

        ActivityLogger::log('contact_submitted', 'Pesan kontak publik dikirim.', null, [
            'topic' => $validated['topic'],
            'name' => $validated['name'],
        ]);

        return redirect()->to(route('about.index').'#hubungi')
            ->with('contact_success', 'Terima kasih, '.$validated['name'].'. Pesan Anda telah tercatat dan akan dihubungi melalui '.$validated['phone'].'.');
    }

    public function blog(): View
    {
        $posts = Entry::query()
            ->with(['author:id,name', 'contentType:id,handle', 'terms.taxonomy:id,name'])
            ->whereHas('contentType', fn ($q) => $q->where('handle', 'post'))
            ->published()
            ->latest('published_at')
            ->paginate(9);

        $organization = $this->hospital->organization();

        return view($this->themes->view('archive'), $this->shared([
            'title' => 'Informasi & Edukasi Kesehatan '.$this->titleSeparator.' '.$organization['name'],
            'heading' => 'Informasi & Edukasi Kesehatan',
            'metaDescription' => 'Artikel edukasi kesehatan, informasi layanan, dan pengumuman resmi dari '.$organization['name'].'.',
            'canonical' => route('blog.index'),
            'schemaType' => 'CollectionPage',
            'breadcrumbs' => [
                ['name' => 'Beranda', 'url' => route('home')],
                ['name' => 'Informasi', 'url' => route('blog.index')],
            ],
            'posts' => $posts,
        ]));
    }

    public function post(string $slug): View
    {
        $entry = Entry::query()
            ->with(['author:id,name', 'contentType:id,handle,name', 'terms.taxonomy:id,name'])
            ->whereHas('contentType', fn ($q) => $q->where('handle', 'post'))
            ->where('slug', $slug)
            ->published()
            ->firstOrFail();

        $organization = $this->hospital->organization();

        $seo = $this->entrySeoPayload($entry, route('blog.show', $entry->slug), $entry->title.' '.$this->titleSeparator.' '.$organization['name'], $entry->excerpt, [
            'breadcrumbs' => [
                ['name' => 'Beranda', 'url' => route('home')],
                ['name' => 'Informasi', 'url' => route('blog.index')],
                ['name' => $entry->breadcrumb_title ?: $entry->title, 'url' => route('blog.show', $entry->slug)],
            ],
        ]);

        return view($this->themes->view('entry'), $this->shared(array_merge([
            'entry' => $entry,
            'contentLayout' => ContentLayout::isBuilderContent($entry->content)
                ? ContentLayout::normalize($entry->content)
                : null,
        ], $seo)));
    }

    public function search(Request $request): View
    {
        $q = trim((string) $request->query('q', ''));

        $posts = Entry::query()
            ->with(['author:id,name', 'contentType:id,handle', 'terms.taxonomy:id,name'])
            ->whereHas('contentType', fn ($q2) => $q2->where('handle', 'post'))
            ->published()
            ->when($q !== '', function ($query) use ($q): void {
                $query->where(function ($inner) use ($q): void {
                    $inner->where('title', 'like', "%{$q}%")
                        ->orWhere('excerpt', 'like', "%{$q}%");
                });
            })
            ->latest('published_at')
            ->paginate(9)
            ->withQueryString();

        $needle = mb_strtolower($q);
        $matchedDoctors = $q !== ''
            ? $this->hospital->doctors()->filter(fn (array $doc): bool => str_contains(mb_strtolower((string) $doc['name']), $needle) || str_contains(mb_strtolower((string) $doc['specialty']), $needle))->values()
            : collect();

        $matchedServices = $q !== ''
            ? $this->hospital->services()->filter(fn (array $srv): bool => str_contains(mb_strtolower((string) $srv['title']), $needle) || str_contains(mb_strtolower((string) $srv['excerpt']), $needle))->values()
            : collect();

        $organization = $this->hospital->organization();

        return view($this->themes->view('search'), $this->shared([
            'title' => 'Pencarian '.$this->titleSeparator.' '.$organization['name'],
            'metaDescription' => 'Hasil pencarian informasi, dokter, dan layanan di '.$organization['name'].'.',
            'heading' => 'Pencarian',
            'query' => $q,
            'posts' => $posts,
            'matchedDoctors' => $matchedDoctors,
            'matchedServices' => $matchedServices,
            'breadcrumbs' => [
                ['name' => 'Beranda', 'url' => route('home')],
                ['name' => 'Pencarian', 'url' => null],
            ],
            'noindex' => true,
        ]));
    }

    public function page(string $slug): View|RedirectResponse
    {
        $entry = Entry::query()
            ->with(['author:id,name', 'contentType:id,handle,name', 'terms.taxonomy:id,name'])
            ->whereHas('contentType', fn ($q) => $q->where('handle', 'page'))
            ->where('slug', $slug)
            ->published()
            ->first();

        if (! $entry) {
            $redirect = Redirect::query()->where('from_path', '/'.ltrim($slug, '/'))->where('is_active', true)->first();
            if ($redirect) {
                $redirect->increment('hits');

                return redirect($redirect->to_path, $redirect->status_code);
            }
            abort(404);
        }

        $organization = $this->hospital->organization();

        $seo = $this->entrySeoPayload($entry, route('page.show', $entry->slug), $entry->title.' '.$this->titleSeparator.' '.$organization['name'], $entry->excerpt, [
            'breadcrumbs' => [
                ['name' => 'Beranda', 'url' => route('home')],
                ['name' => $entry->breadcrumb_title ?: $entry->title, 'url' => route('page.show', $entry->slug)],
            ],
        ]);

        return view($this->themes->view('entry'), $this->shared(array_merge([
            'entry' => $entry,
            'contentLayout' => ContentLayout::isBuilderContent($entry->content)
                ? ContentLayout::normalize($entry->content)
                : null,
        ], $seo)));
    }

    public function sitemap(): Response
    {
        $xml = Cache::remember('sitemap.xml', 3600, function (): string {
            $urls = [
                route('home'),
                route('services.index'),
                route('doctors.index'),
                route('registration.index'),
                route('blog.index'),
                route('careers-partners.index'),
                route('about.index'),
            ];

            $items = collect($urls)
                ->unique()
                ->map(fn (string $url): string => '<url><loc>'.e($url).'</loc></url>')
                ->all();

            $entries = Entry::query()
                ->with('contentType:id,handle')
                ->published()
                ->where('noindex', false)
                ->get();

            foreach ($entries as $entry) {
                $handle = $entry->contentType?->handle;

                if ($handle === 'page' && $entry->slug === 'home') {
                    continue;
                }

                $url = match ($handle) {
                    'post' => route('blog.show', $entry->slug),
                    'service' => route('services.show', $entry->slug),
                    'doctor' => route('doctors.show', $entry->slug),
                    'page' => route('page.show', $entry->slug),
                    default => null,
                };

                if ($url === null) {
                    continue;
                }

                $lastmod = $entry->updated_at?->toAtomString();
                $items[] = '<url><loc>'.e($url).'</loc>'.($lastmod !== null ? '<lastmod>'.$lastmod.'</lastmod>' : '').'</url>';
            }

            return '<?xml version="1.0" encoding="UTF-8"?><urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">'.implode('', $items).'</urlset>';
        });

        return response($xml, 200)->header('Content-Type', 'application/xml');
    }

    public function robots(): Response
    {
        $content = "User-agent: *\nAllow: /\nSitemap: ".url('/sitemap.xml')."\n";

        return response($content, 200)->header('Content-Type', 'text/plain');
    }

    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function entrySeoPayload(Entry $entry, string $canonical, string $defaultTitle, ?string $defaultDescription, array $overrides = []): array
    {
        $title = $entry->meta_title ?: $defaultTitle;
        $description = $entry->meta_description ?: ($entry->excerpt ?: $defaultDescription);
        $ogTitle = $entry->og_title ?: $title;
        $ogDescription = $entry->og_description ?: $description;
        $isPost = ($entry->contentType?->handle ?? '') === 'post';

        return array_merge([
            'title' => $title,
            'metaDescription' => $description,
            'canonical' => $entry->canonical_url ?: $canonical,
            'ogType' => $isPost ? 'article' : 'website',
            'ogImage' => $entry->og_image,
            'ogTitle' => $ogTitle,
            'ogDescription' => $ogDescription,
            'twitterTitle' => $entry->twitter_title ?: $ogTitle,
            'twitterDescription' => $entry->twitter_description ?: $ogDescription,
            'twitterImage' => $entry->twitter_image ?: null,
            'noindex' => (bool) $entry->noindex,
            'nofollow' => (bool) $entry->robots_nofollow,
            'robotsAdvanced' => $entry->robots_advanced ?? [],
            'schemaType' => $entry->schema_type ?: ($isPost ? 'Article' : 'WebPage'),
            'articlePublishedAt' => $entry->published_at?->toIso8601String(),
            'articleModifiedAt' => $entry->updated_at?->toIso8601String(),
            'authorName' => $entry->author?->name,
            'cornerstone' => (bool) $entry->cornerstone,
        ], $overrides);
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    private function shared(array $data): array
    {
        $organization = $this->hospital->organization();

        $merged = array_merge([
            'siteName' => $organization['name'],
            'hospital' => $organization,
            'metaDescription' => null,
            'canonical' => null,
            'ogType' => 'website',
            'ogImage' => null,
            'ogTitle' => null,
            'ogDescription' => null,
            'twitterTitle' => null,
            'twitterDescription' => null,
            'twitterImage' => null,
            'noindex' => false,
            'nofollow' => false,
            'robotsAdvanced' => [],
            'robots' => 'index,follow',
            'breadcrumbs' => [],
            'schemaType' => 'WebPage',
            'articlePublishedAt' => null,
            'articleModifiedAt' => null,
            'authorName' => null,
            'seoJsonLd' => null,
            'seoJsonLdExtraNodes' => [],
            'menus' => [
                'header' => $this->themes->menuItems('header'),
                'footer' => $this->themes->menuItems('footer'),
            ],
        ], $data);

        $merged['robots'] = SeoMeta::robots(
            (bool) ($merged['noindex'] ?? false),
            (bool) ($merged['nofollow'] ?? false),
            is_array($merged['robotsAdvanced'] ?? null) ? $merged['robotsAdvanced'] : [],
        );

        $merged['breadcrumbs'] = is_array($merged['breadcrumbs'] ?? null) ? $merged['breadcrumbs'] : [];

        if (! (bool) Setting::getValue('seo_enable_breadcrumbs', true)) {
            $merged['breadcrumbs'] = [];
        }

        $defaultOgImage = trim((string) Setting::getValue('seo_default_og_image', ''));
        if (empty($merged['ogImage']) && $defaultOgImage !== '') {
            $merged['ogImage'] = $defaultOgImage;
        }

        if (empty($merged['twitterImage'])) {
            $merged['twitterImage'] = $merged['ogImage'];
        }

        if (empty($merged['ogTitle'])) {
            $merged['ogTitle'] = $merged['title'] ?? $organization['name'];
        }

        if (empty($merged['twitterTitle'])) {
            $merged['twitterTitle'] = $merged['ogTitle'];
        }

        if (empty($merged['ogDescription'])) {
            $merged['ogDescription'] = $merged['metaDescription'];
        }

        if (empty($merged['twitterDescription'])) {
            $merged['twitterDescription'] = $merged['ogDescription'];
        }

        if ((bool) Setting::getValue('seo_enable_schema', true)) {
            $merged['seoJsonLd'] = SeoMeta::jsonLd($organization, [
                'siteName' => $organization['name'],
                'tagline' => $organization['tagline'] ?? '',
                'url' => $merged['canonical'] ?: url()->current(),
                'title' => $merged['title'] ?? $organization['name'],
                'description' => $merged['metaDescription'] ?? '',
                'image' => $merged['ogImage'] ?? '',
                'schemaType' => $merged['schemaType'] ?? 'WebPage',
                'datePublished' => $merged['articlePublishedAt'] ?? null,
                'dateModified' => $merged['articleModifiedAt'] ?? null,
                'authorName' => $merged['authorName'] ?? null,
            ], $merged['breadcrumbs'], is_array($merged['seoJsonLdExtraNodes'] ?? null) ? $merged['seoJsonLdExtraNodes'] : []);
        }

        return $merged;
    }
}
