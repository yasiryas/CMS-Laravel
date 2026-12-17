<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    @php
        $resolvedTitle = $title ?? $siteName;
        $resolvedDescription = $metaDescription ?? null;
        $resolvedOgTitle = $ogTitle ?? $resolvedTitle;
        $resolvedOgDescription = $ogDescription ?? $resolvedDescription;
        $resolvedTwitterTitle = $twitterTitle ?? $resolvedOgTitle;
        $resolvedTwitterDescription = $twitterDescription ?? $resolvedOgDescription;
        $resolvedOgImage = $ogImage ?? null;
        $resolvedTwitterImage = $twitterImage ?? $resolvedOgImage;
        $resolvedRobots = $robots ?? (!empty($noindex) ? 'noindex,follow' : 'index,follow');
        $resolvedOgType = $ogType ?? 'website';
        $twitterHandle = trim((string) \App\Models\Setting::getValue('seo_twitter_handle', ''));
        if ($twitterHandle !== '' && ! str_starts_with($twitterHandle, '@')) {
            $twitterHandle = '@'.$twitterHandle;
        }
    @endphp
    <title>{{ $resolvedTitle }}</title>
    @if (!empty($resolvedDescription))
        <meta name="description" content="{{ $resolvedDescription }}">
    @endif
    @if (!empty($canonical))
        <link rel="canonical" href="{{ $canonical }}">
    @endif
    <meta name="robots" content="{{ $resolvedRobots }}">
    <meta property="og:locale" content="{{ str_replace('-', '_', app()->getLocale()) }}">
    <meta property="og:type" content="{{ $resolvedOgType }}">
    <meta property="og:site_name" content="{{ $siteName }}">
    <meta property="og:title" content="{{ $resolvedOgTitle }}">
    @if (!empty($resolvedOgDescription))
        <meta property="og:description" content="{{ $resolvedOgDescription }}">
    @endif
    @if (!empty($canonical))
        <meta property="og:url" content="{{ $canonical }}">
    @endif
    @if (!empty($resolvedOgImage))
        <meta property="og:image" content="{{ $resolvedOgImage }}">
    @endif
    <meta name="twitter:card" content="{{ !empty($resolvedTwitterImage) ? 'summary_large_image' : 'summary' }}">
    @if ($twitterHandle !== '')
        <meta name="twitter:site" content="{{ $twitterHandle }}">
    @endif
    <meta name="twitter:title" content="{{ $resolvedTwitterTitle }}">
    @if (!empty($resolvedTwitterDescription))
        <meta name="twitter:description" content="{{ $resolvedTwitterDescription }}">
    @endif
    @if (!empty($resolvedTwitterImage))
        <meta name="twitter:image" content="{{ $resolvedTwitterImage }}">
    @endif
    @if (!empty($seoJsonLd))
        <script type="application/ld+json">{!! json_encode($seoJsonLd, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP) !!}</script>
    @endif
    @php
        $gaId = (string) \App\Models\Setting::getValue('google_analytics_id', '');
        $gtmId = (string) \App\Models\Setting::getValue('google_tag_manager_id', '');
        $gscVerification = (string) \App\Models\Setting::getValue('google_search_console_verification', '');
        $metaPixelId = (string) \App\Models\Setting::getValue('meta_pixel_id', '');
    @endphp
    @if ($gscVerification !== '')
        <meta name="google-site-verification" content="{{ $gscVerification }}">
    @endif
    @if ($gaId !== '')
        <script async src="https://www.googletagmanager.com/gtag/js?id={{ $gaId }}"></script>
        <script>
            window.dataLayer = window.dataLayer || [];
            function gtag(){dataLayer.push(arguments);}
            gtag('js', new Date());
            gtag('config', @json($gaId));
        </script>
    @endif
    @if ($gtmId !== '')
        <script>(function(w,d,s,l,i){w[l]=w[l]||[];w[l].push({'gtm.start':new Date().getTime(),event:'gtm.js'});var f=d.getElementsByTagName(s)[0],j=d.createElement(s),dl=l!='dataLayer'?'&l='+l:'';j.async=true;j.src='https://www.googletagmanager.com/gtm.js?id='+i+dl;f.parentNode.insertBefore(j,f);})(window,document,'script','dataLayer',@json($gtmId));</script>
    @endif
    @if ($metaPixelId !== '')
        <script>
            !function(f,b,e,v,n,t,s){if(f.fbq)return;n=f.fbq=function(){n.callMethod?n.callMethod.apply(n,arguments):n.queue.push(arguments)};if(!f._fbq)f._fbq=n;n.push=n;n.loaded=!0;n.version='2.0';n.queue=[];t=b.createElement(e);t.async=!0;t.src=v;s=b.getElementsByTagName(e)[0];s.parentNode.insertBefore(t,s)}(window,document,'script','https://connect.facebook.net/en_US/fbevents.js');
            fbq('init', @json($metaPixelId));
            fbq('track', 'PageView');
        </script>
    @endif
    @php
        $themePrimary = trim((string) \App\Models\Setting::getValue('theme_primary_color', ''));
        $themeBackground = trim((string) \App\Models\Setting::getValue('theme_background_color', ''));
        $themeSurface = trim((string) \App\Models\Setting::getValue('theme_surface_color', ''));
        $themeBackgroundImage = trim((string) \App\Models\Setting::getValue('theme_background_image_url', ''));
        $isHex = static fn (string $value): bool => (bool) preg_match('/^#([A-Fa-f0-9]{3}|[A-Fa-f0-9]{6})$/', $value);
        $safeUrl = static function (string $value): string {
            if ($value === '') {
                return '';
            }
            if (str_starts_with($value, '/')) {
                return $value;
            }

            return filter_var($value, FILTER_VALIDATE_URL) ? $value : '';
        };
        $themeStyle = implode('; ', array_filter([
            $isHex($themePrimary) ? "--primary: {$themePrimary}" : null,
            $isHex($themePrimary) ? "--ring: {$themePrimary}" : null,
            $isHex($themeBackground) ? "--background: {$themeBackground}" : null,
            $isHex($themeSurface) ? "--surface: {$themeSurface}" : null,
        ]));
        $bgImage = $safeUrl($themeBackgroundImage);
    @endphp
    @vite(['resources/css/app.css', 'resources/js/public-selects.ts'])
    @if ($themeStyle !== '' || $bgImage !== '')
        <style>
            :root { {!! $themeStyle !!}; }
            @if ($bgImage !== '')
                body.theme-shell { background-image: linear-gradient(rgba(244,249,249,0.82), rgba(244,249,249,0.82)), url({!! json_encode($bgImage, JSON_UNESCAPED_SLASHES) !!}); background-size: cover; background-position: center; background-attachment: fixed; }
            @endif
        </style>
    @endif
    @stack('head')
</head>
<body class="theme-shell min-h-dvh text-foreground antialiased flex flex-col" @if ($isHex($themeBackground)) style="background-color: {{ $themeBackground }};" @endif>
    @if (!empty($gtmId))
        <noscript><iframe src="https://www.googletagmanager.com/ns.html?id={{ $gtmId }}" height="0" width="0" style="display:none;visibility:hidden"></iframe></noscript>
    @endif
    @if (!empty($metaPixelId))
        <noscript><img height="1" width="1" style="display:none" src="https://www.facebook.com/tr?id={{ $metaPixelId }}&ev=PageView&noscript=1" alt=""></noscript>
    @endif
    <a href="#main-content" class="sr-only focus:not-sr-only focus:fixed focus:top-4 focus:left-4 focus:z-50 focus:rounded-lg focus:bg-primary focus:px-4 focus:py-2.5 focus:text-sm focus:font-medium focus:text-primary-foreground">
        Loncat ke konten utama
    </a>

    @php
        $org = $hospital ?? [
            'name' => $siteName,
            'emergency_phone' => '',
            'phone' => '0274-5018221',
            'phone_secondary' => '0274-5029090',
            'whatsapp' => '6282322796447',
            'whatsapp_display' => '082322796447',
            'email' => '',
            'address' => 'Jl. Nyi Condro Loekito No. 60, Sleman, Yogyakarta 55222',
            'hours' => 'Poliklinik 07.00–21.00 WIB · IGD 24 Jam',
        ];

        $defaultHeaderMenu = [
            ['label' => 'Beranda', 'url' => route('home'), 'target' => '_self'],
            ['label' => 'Layanan', 'url' => route('services.index'), 'target' => '_self'],
            ['label' => 'Dokter', 'url' => route('doctors.index'), 'target' => '_self'],
            ['label' => 'Alur Daftar', 'url' => route('registration.index'), 'target' => '_self'],
            ['label' => 'Informasi', 'url' => route('blog.index'), 'target' => '_self'],
            ['label' => 'Tentang', 'url' => route('about.index'), 'target' => '_self'],
        ];

        $headerLinks = !empty($menus['header']) ? $menus['header'] : $defaultHeaderMenu;
        $footerLinks = !empty($menus['footer']) ? $menus['footer'] : [
            ['label' => 'Layanan Medis', 'url' => route('services.index'), 'target' => '_self'],
            ['label' => 'Jadwal Dokter', 'url' => route('doctors.index'), 'target' => '_self'],
            ['label' => 'Alur Pendaftaran', 'url' => route('registration.index'), 'target' => '_self'],
            ['label' => 'Karir & Mitra', 'url' => route('careers-partners.index'), 'target' => '_self'],
            ['label' => 'Tentang & Hubungi', 'url' => route('about.index'), 'target' => '_self'],
        ];
    @endphp

    <div class="h-1 w-full satusehat-divider" aria-hidden="true"></div>

    <div class="hidden border-b bg-background sm:block">
        <div class="mx-auto flex max-w-7xl items-center justify-between gap-4 px-4 py-2 text-xs text-muted-foreground sm:px-6 lg:px-8">
            <div class="flex items-center gap-4">
                <span class="inline-flex items-center gap-2 font-medium text-foreground">
                    <span class="h-2 w-2 rounded-full bg-emergency" aria-hidden="true"></span>
                    <span>IGD 24 Jam</span>
                </span>
                <span class="text-border" aria-hidden="true">|</span>
                <span>{{ $org['hours'] }}</span>
            </div>
            <div class="flex items-center gap-4">
                <span class="inline-flex items-center gap-1.5 text-accent-ink">
                    <span class="h-1.5 w-1.5 rounded-full bg-satusehat-lime" aria-hidden="true"></span>
                    <span>{{ $org['tagline'] }}</span>
                </span>
                <span class="text-border" aria-hidden="true">|</span>
                <a href="https://wa.me/{{ $org['whatsapp'] }}" target="_blank" rel="noopener noreferrer" class="hover:text-foreground ui-transition">
                    WhatsApp <span class="font-mono tabular-nums">{{ $org['whatsapp_display'] }}</span>
                </a>
            </div>
        </div>
    </div>

    <header class="sticky top-0 z-40 border-b bg-surface">
        <div class="mx-auto flex h-16 max-w-7xl items-center justify-between gap-4 px-4 sm:px-6 lg:px-8">
            <a href="{{ route('home') }}" class="inline-flex items-center gap-3 text-foreground focus-visible:rounded-lg">
                <img src="{{ asset('images/sakina-idaman/logo-sakina.png') }}" alt="{{ $siteName }}" class="h-10 w-44 object-contain object-left">
            </a>

            <nav aria-label="Navigasi utama" class="hidden items-center gap-1 lg:flex">
                @foreach ($headerLinks as $item)
                    @php
                        $itemPath = trim((string) parse_url((string) $item['url'], PHP_URL_PATH), '/');
                        $currentPath = trim((string) request()->path(), '/');
                        $isActive = $itemPath === '' ? $currentPath === '' : ($currentPath === $itemPath || str_starts_with($currentPath, $itemPath.'/'));
                    @endphp
                    <a
                        href="{{ $item['url'] }}"
                        target="{{ $item['target'] ?? '_self' }}"
                        @if ($isActive) aria-current="page" @endif
                        class="inline-flex h-9 items-center rounded-lg px-3.5 text-sm font-medium ui-transition {{ $isActive ? 'bg-accent-soft text-accent-ink' : 'text-secondary-foreground hover:bg-muted hover:text-foreground' }}"
                    >
                        {{ $item['label'] }}
                    </a>
                @endforeach
            </nav>

            <div class="flex items-center gap-2">
                <a href="{{ route('search') }}" aria-label="Cari informasi, dokter, atau layanan" class="inline-flex h-11 w-11 items-center justify-center rounded-lg border bg-surface text-secondary-foreground hover:bg-muted hover:text-foreground ui-transition sm:h-10 sm:w-auto sm:gap-2 sm:px-3.5">
                    <svg class="h-4 w-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <circle cx="11" cy="11" r="8"/><path d="m21 21-4.3-4.3"/>
                    </svg>
                    <span class="hidden text-sm font-medium sm:inline">Cari</span>
                </a>
                <a href="{{ route('doctors.index') }}" class="hidden h-10 items-center rounded-lg bg-primary px-4 text-sm font-medium text-primary-foreground hover:bg-primary-hover ui-transition sm:inline-flex">
                    Jadwal Dokter
                </a>
                <button
                    type="button"
                    id="mobile-menu-toggle"
                    aria-expanded="false"
                    aria-controls="mobile-nav"
                    aria-label="Buka menu navigasi"
                    class="inline-flex h-11 w-11 items-center justify-center rounded-lg border bg-surface text-foreground hover:bg-muted lg:hidden ui-transition"
                >
                    <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M4 7h16M4 12h16M4 17h16"/>
                    </svg>
                </button>
            </div>
        </div>

        <div id="mobile-nav" class="hidden border-t bg-surface lg:hidden">
            <div class="mx-auto max-w-7xl space-y-1 px-4 py-4 sm:px-6">
                @foreach ($headerLinks as $item)
                    @php
                        $itemPath = trim((string) parse_url((string) $item['url'], PHP_URL_PATH), '/');
                        $currentPath = trim((string) request()->path(), '/');
                        $isMobileActive = $itemPath === '' ? $currentPath === '' : ($currentPath === $itemPath || str_starts_with($currentPath, $itemPath.'/'));
                    @endphp
                    <a
                        data-mobile-nav-link
                        href="{{ $item['url'] }}"
                        target="{{ $item['target'] ?? '_self' }}"
                        @if ($isMobileActive) aria-current="page" @endif
                        class="flex min-h-11 items-center rounded-lg px-3 py-2 text-sm font-medium ui-transition {{ $isMobileActive ? 'bg-accent-soft text-accent-ink' : 'text-foreground hover:bg-muted' }}"
                    >
                        {{ $item['label'] }}
                    </a>
                @endforeach
                <div class="mt-3 grid grid-cols-2 gap-2 border-t pt-3">
                    @if (!empty($org['emergency_phone']))
                        <a href="tel:{{ preg_replace('/[^0-9+]/', '', $org['emergency_phone']) }}" class="flex min-h-11 items-center justify-center gap-2 rounded-lg border border-emergency/20 bg-emergency-soft px-3 text-sm font-medium text-emergency">
                            IGD 24 Jam
                        </a>
                    @else
                        <span class="flex min-h-11 items-center justify-center gap-2 rounded-lg border border-emergency/20 bg-emergency-soft px-3 text-sm font-medium text-emergency">
                            IGD 24 Jam
                        </span>
                    @endif
                    <a href="{{ route('doctors.index') }}" class="flex min-h-11 items-center justify-center rounded-lg bg-primary px-3 text-sm font-medium text-primary-foreground">
                        Jadwal Dokter
                    </a>
                </div>
            </div>
        </div>
    </header>

    <main id="main-content" class="flex-1">
        @yield('content')
    </main>

    <footer class="mt-16 border-t bg-surface">
        <div class="h-1 w-full satusehat-divider" aria-hidden="true"></div>
        <div class="mx-auto max-w-7xl px-4 py-12 sm:px-6 lg:px-8 lg:py-16">
            <div class="grid gap-10 md:grid-cols-2 lg:grid-cols-12">
                <div class="space-y-4 lg:col-span-4">
                    <div class="flex items-center gap-3">
                        <img src="{{ asset('images/sakina-idaman/logo-sakina.png') }}" alt="{{ $siteName }}" class="h-9 w-40 object-contain object-left">
                    </div>
                    <p class="max-w-sm text-sm leading-relaxed text-secondary-foreground">
                        {{ $org['address'] }}
                    </p>
                    <figure class="w-fit rounded-md border bg-white p-2">
                        <img
                            src="{{ asset('images/sakina-idaman/melayani-jaminan.jpg') }}"
                            alt="Mitra penjaminan swasta: AdMedika, AA International Indonesia, Prudential, Mandiri Inhealth, BNI Life, dan Allianz"
                            class="h-auto w-64"
                            loading="lazy"
                            decoding="async"
                        >
                    </figure>
                </div>

                <div class="space-y-3 lg:col-span-3">
                    <h2 class="text-sm font-medium text-foreground">Tautan Layanan</h2>
                    <ul class="space-y-2 text-sm text-secondary-foreground">
                        @foreach ($footerLinks as $item)
                            <li>
                                <a href="{{ $item['url'] }}" target="{{ $item['target'] ?? '_self' }}" class="inline-flex min-h-8 items-center hover:text-primary ui-transition">
                                    {{ $item['label'] }}
                                </a>
                            </li>
                        @endforeach
                    </ul>
                </div>

                <div class="space-y-3 lg:col-span-3">
                    <h2 class="text-sm font-medium text-foreground">Kontak & Darurat</h2>
                    <dl class="space-y-2.5 text-sm text-secondary-foreground">
                        <div>
                            <dt class="text-xs text-muted-foreground">IGD 24 Jam</dt>
                            <dd>
                                @if (!empty($org['emergency_phone']))
                                    <a href="tel:{{ preg_replace('/[^0-9+]/', '', $org['emergency_phone']) }}" class="font-mono font-medium text-foreground tabular-nums hover:text-primary ui-transition">
                                        {{ $org['emergency_phone'] }}
                                    </a>
                                @else
                                    <span>Beroperasi 24 Jam</span>
                                @endif
                            </dd>
                        </div>
                        <div>
                            <dt class="text-xs text-muted-foreground">Pendaftaran & Informasi</dt>
                            <dd class="font-mono tabular-nums">{{ $org['phone'] }}</dd>
                        </div>
                        @if (!empty($org['email']))
                            <div>
                                <dt class="text-xs text-muted-foreground">Email Resmi</dt>
                                <dd>
                                    <a href="mailto:{{ $org['email'] }}" class="hover:text-primary ui-transition">{{ $org['email'] }}</a>
                                </dd>
                            </div>
                        @endif
                    </dl>
                </div>

                <div class="space-y-3 lg:col-span-2">
                    <h2 class="text-sm font-medium text-foreground">Disclaimer</h2>
                    <p class="text-xs leading-relaxed text-muted-foreground">
                        Artikel kesehatan pada situs ini ditujukan untuk edukasi pasien dan tidak menggantikan pemeriksaan dokter secara langsung.
                    </p>
                </div>
            </div>

            <div class="mt-10 flex flex-col gap-3 border-t pt-6 text-xs text-muted-foreground sm:flex-row sm:items-center sm:justify-between">
                <p>&copy; {{ date('Y') }} {{ $siteName }}. Seluruh hak cipta dilindungi.</p>
                <div class="flex items-center gap-4">
                    <a href="{{ route('blog.index') }}" class="hover:text-foreground ui-transition">Edukasi Kesehatan</a>
                    <a href="{{ route('sitemap') }}" class="hover:text-foreground ui-transition">Sitemap</a>
                    <a href="{{ route('login') }}" class="hover:text-foreground ui-transition">Portal Staf</a>
                </div>
            </div>
        </div>
    </footer>

    <script>
        (function () {
            var toggle = document.getElementById('mobile-menu-toggle');
            var nav = document.getElementById('mobile-nav');
            if (!toggle || !nav) return;
            toggle.addEventListener('click', function () {
                var expanded = toggle.getAttribute('aria-expanded') === 'true';
                toggle.setAttribute('aria-expanded', expanded ? 'false' : 'true');
                nav.classList.toggle('hidden', expanded);
            });
        })();
    </script>
</body>
</html>
