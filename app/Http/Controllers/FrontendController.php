<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\Entry;
use App\Models\Redirect;
use App\Modules\Themes\HospitalProfileData;
use App\Modules\Themes\ThemeManager;
use App\Support\ActivityLogger;
use App\Support\ContentLayout;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Cache;
use Illuminate\View\View;

class FrontendController extends Controller
{
    public function __construct(
        private readonly ThemeManager $themes,
        private readonly HospitalProfileData $hospital,
    ) {}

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

        return view($this->themes->view('entry'), $this->shared([
            'title' => $entry->meta_title ?: $entry->title.' — '.$organization['name'],
            'entry' => $entry,
            'contentLayout' => ContentLayout::isBuilderContent($entry->content)
                ? ContentLayout::normalize($entry->content)
                : null,
            'metaDescription' => $entry->meta_description ?: $entry->excerpt,
            'canonical' => null,
            'ogImage' => $entry->og_image,
            'noindex' => true,
        ]));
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

        return view($this->themes->view('home'), $this->shared([
            'title' => $page?->meta_title ?: $organization['name'].' — Pelayanan Kesehatan Terpadu',
            'metaDescription' => $page?->meta_description ?: $page?->excerpt ?: $organization['tagline'],
            'canonical' => $isPreview ? null : route('home'),
            'noindex' => $isPreview,
            'posts' => $posts,
            'page' => $page,
            'homeLayout' => $homeLayout,
            'services' => $services->take(6),
            'doctors' => $doctors,
            'specialties' => $specialties,
            'stats' => $this->hospital->stats(),
            'testimonials' => $this->hospital->testimonials()->take(3),
            'registrationFlows' => $this->hospital->registrationFlows(),
        ]));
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
            'title' => 'Layanan Medis — '.$organization['name'],
            'metaDescription' => 'Daftar poliklinik spesialis, instalasi gawat darurat 24 jam, rawat inap, dan penunjang diagnostik di '.$organization['name'].'.',
            'canonical' => route('services.index'),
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
            'title' => ($service['meta_title'] ?: $service['title']).' — '.$organization['name'],
            'metaDescription' => $service['meta_description'] ?: $service['excerpt'],
            'canonical' => route('services.show', $slug),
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
            'title' => 'Dokter & Jadwal Praktik — '.$organization['name'],
            'metaDescription' => 'Cari nama dokter spesialis, bidang keahlian, dan jadwal praktik harian di '.$organization['name'].'.',
            'canonical' => route('doctors.index'),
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
            'title' => ($doctor['meta_title'] ?: $doctor['name']).' — '.$organization['name'],
            'metaDescription' => $doctor['meta_description'] ?: $doctor['excerpt'],
            'canonical' => route('doctors.show', $slug),
            'doctor' => $doctor,
        ]));
    }

    public function registration(): View
    {
        $organization = $this->hospital->organization();

        return view($this->themes->view('registration'), $this->shared([
            'title' => 'Alur Pendaftaran Pasien — '.$organization['name'],
            'metaDescription' => 'Panduan langkah pendaftaran rawat jalan dan rawat inap beserta dokumen yang perlu disiapkan.',
            'canonical' => route('registration.index'),
            'flows' => $this->hospital->registrationFlows(),
        ]));
    }

    public function careersPartners(): View
    {
        $organization = $this->hospital->organization();

        return view($this->themes->view('careers-partners'), $this->shared([
            'title' => 'Karir & Mitra — '.$organization['name'],
            'metaDescription' => 'Informasi lowongan tenaga kesehatan, staf operasional, serta daftar mitra penjaminan dan rujukan.',
            'canonical' => route('careers-partners.index'),
            'jobs' => $this->hospital->jobs(),
            'partners' => $this->hospital->partners(),
        ]));
    }

    public function about(): View
    {
        $organization = $this->hospital->organization();

        return view($this->themes->view('about'), $this->shared([
            'title' => 'Tentang & Hubungi Kami — '.$organization['name'],
            'metaDescription' => 'Profil institusi, visi misi, standar mutu pelayanan, alamat lengkap, dan formulir kontak '.$organization['name'].'.',
            'canonical' => route('about.index'),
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
            'title' => 'Informasi & Edukasi Kesehatan — '.$organization['name'],
            'heading' => 'Informasi & Edukasi Kesehatan',
            'metaDescription' => 'Artikel edukasi kesehatan, informasi layanan, dan pengumuman resmi dari '.$organization['name'].'.',
            'canonical' => route('blog.index'),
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

        return view($this->themes->view('entry'), $this->shared([
            'title' => $entry->meta_title ?: $entry->title.' — '.$organization['name'],
            'entry' => $entry,
            'contentLayout' => ContentLayout::isBuilderContent($entry->content)
                ? ContentLayout::normalize($entry->content)
                : null,
            'metaDescription' => $entry->meta_description ?: $entry->excerpt,
            'canonical' => $entry->canonical_url ?: route('blog.show', $entry->slug),
            'ogImage' => $entry->og_image,
            'noindex' => $entry->noindex,
        ]));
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
            'title' => 'Pencarian — '.$organization['name'],
            'heading' => 'Pencarian',
            'query' => $q,
            'posts' => $posts,
            'matchedDoctors' => $matchedDoctors,
            'matchedServices' => $matchedServices,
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

        return view($this->themes->view('entry'), $this->shared([
            'title' => $entry->meta_title ?: $entry->title.' — '.$organization['name'],
            'entry' => $entry,
            'contentLayout' => ContentLayout::isBuilderContent($entry->content)
                ? ContentLayout::normalize($entry->content)
                : null,
            'metaDescription' => $entry->meta_description ?: $entry->excerpt,
            'canonical' => $entry->canonical_url ?: route('page.show', $entry->slug),
            'ogImage' => $entry->og_image,
            'noindex' => $entry->noindex,
        ]));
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

            $entries = Entry::query()
                ->with('contentType:id,handle')
                ->published()
                ->get();

            foreach ($entries as $entry) {
                $handle = $entry->contentType?->handle;
                if ($handle === 'post') {
                    $urls[] = route('blog.show', $entry->slug);
                } elseif ($handle === 'service') {
                    $urls[] = route('services.show', $entry->slug);
                } elseif ($handle === 'doctor') {
                    $urls[] = route('doctors.show', $entry->slug);
                } elseif ($handle === 'page') {
                    $urls[] = route('page.show', $entry->slug);
                }
            }

            $items = collect($urls)->unique()->map(fn (string $url): string => '<url><loc>'.e($url).'</loc></url>')->implode('');

            return '<?xml version="1.0" encoding="UTF-8"?><urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">'.$items.'</urlset>';
        });

        return response($xml, 200)->header('Content-Type', 'application/xml');
    }

    public function robots(): Response
    {
        $content = "User-agent: *\nAllow: /\nSitemap: ".url('/sitemap.xml')."\n";

        return response($content, 200)->header('Content-Type', 'text/plain');
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    private function shared(array $data): array
    {
        $organization = $this->hospital->organization();

        return array_merge([
            'siteName' => $organization['name'],
            'hospital' => $organization,
            'metaDescription' => null,
            'canonical' => null,
            'ogImage' => null,
            'noindex' => false,
            'menus' => [
                'header' => $this->themes->menuItems('header'),
                'footer' => $this->themes->menuItems('footer'),
            ],
        ], $data);
    }
}
