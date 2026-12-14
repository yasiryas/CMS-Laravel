@extends('themes.default.layouts.app')

@push('head')
@php
    $hospitalSchema = [
        '@context' => 'https://schema.org',
        '@type' => 'Hospital',
        'name' => $hospital['name'],
        'description' => $metaDescription ?: $hospital['tagline'],
        'url' => route('home'),
        'telephone' => $hospital['phone'],
        'address' => [
            '@type' => 'PostalAddress',
            'streetAddress' => $hospital['address'],
            'addressCountry' => 'ID',
        ],
    ];
    if ($hospital['email'] !== '') {
        $hospitalSchema['email'] = $hospital['email'];
    }
@endphp
<script type="application/ld+json">{!! json_encode($hospitalSchema, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) !!}</script>
@endpush

@section('content')
    @if ($homeLayout !== null)
        @include('themes.default.partials.section-builder', ['sections' => $homeLayout['sections']])
    @else
    <section class="theme-hero mx-4 mt-0 overflow-hidden border sm:mx-6 lg:mx-auto lg:max-w-7xl">
        <div class="mx-auto max-w-7xl px-4 py-12 sm:px-6 lg:px-8 lg:py-20">
            <div class="grid items-center gap-10 lg:grid-cols-12 lg:gap-12">
                <div class="space-y-6 lg:col-span-6 ui-enter">
                    <div class="inline-flex flex-wrap items-center gap-2 text-xs font-medium text-secondary-foreground">
                        <span class="h-2 w-2 rounded-full bg-satusehat-lime" aria-hidden="true"></span>
                        <span class="text-accent-ink">{{ $hospital['tagline'] }}</span>
                        <span class="text-border" aria-hidden="true">|</span>
                        <span class="font-mono tabular-nums text-muted-foreground">{{ $hospital['today'] }}, {{ now()->timezone($hospital['timezone'])->format('d M Y') }}</span>
                    </div>

                    <h1 class="font-display text-4xl font-semibold leading-[1.04] text-foreground sm:text-5xl lg:text-[56px]">
                        {{ $page?->title ?? $hospital['name'] }}
                    </h1>

                    <p class="max-w-lg text-base leading-relaxed text-secondary-foreground sm:text-lg">
                        {{ $page?->excerpt ?? $hospital['tagline'] }}
                    </p>

                    <div class="flex flex-wrap items-center gap-3 pt-2">
                        <a href="{{ route('doctors.index') }}" class="inline-flex h-12 items-center gap-2 rounded-lg bg-primary px-5 text-sm font-semibold text-primary-foreground shadow-[0_8px_20px_rgba(0,121,114,0.16)] hover:bg-primary-hover ui-transition">
                            <span>Cari Dokter</span>
                            <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <path d="M5 12h14M13 5l7 7-7 7"/>
                            </svg>
                        </a>
                        <a href="{{ route('registration.index') }}" class="inline-flex h-12 items-center rounded-lg border bg-surface px-5 text-sm font-medium text-foreground hover:bg-muted ui-transition">
                            Alur Pendaftaran
                        </a>
                    </div>
                </div>

                <div class="lg:col-span-6 ui-enter" style="animation-delay: 60ms;">
                    <div class="overflow-hidden rounded-2xl border bg-background shadow-[0_8px_24px_rgba(15,41,51,0.06)]">
                        <div class="h-1 w-full satusehat-divider" aria-hidden="true"></div>
                        <div class="p-6">
                            <div class="flex items-start justify-between gap-4 border-b pb-4">
                                <div class="flex items-center gap-3">
                                    <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-lg bg-accent-soft text-accent-ink" aria-hidden="true">
                                        <svg class="h-[18px] w-[18px]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round">
                                            <path d="M19 14c1.49-1.46 3-3.21 3-5.5A5.5 5.5 0 0 0 16.5 3c-1.76 0-3 .5-4.5 2-1.5-1.5-2.74-2-4.5-2A5.5 5.5 0 0 0 2 8.5c0 2.3 1.5 4.05 3 5.5l7 7Z"/>
                                            <path d="M3.22 12H9.5l1.5-3 2 6 1.5-3h6.27"/>
                                        </svg>
                                    </span>
                                    <div>
                                        <h2 class="text-base font-medium text-foreground">Cari Dokter Spesialis</h2>
                                        <p class="text-xs text-muted-foreground">Cari berdasarkan nama atau spesialisasi</p>
                                    </div>
                                </div>
                            </div>

                            <form action="{{ route('doctors.index') }}" method="get" class="mt-4 space-y-3">
                                <div>
                                    <label for="hero-doctor-q" class="mb-1.5 block text-xs font-medium text-secondary-foreground">Nama dokter atau keluhan poli</label>
                                    <input
                                        id="hero-doctor-q"
                                        name="q"
                                        type="search"
                                        placeholder="Misal: Anak, Penyakit Dalam"
                                        class="h-11 w-full rounded-lg border bg-surface px-3.5 text-sm text-foreground placeholder:text-muted-foreground"
                                    />
                                </div>
                                <div class="grid gap-3 sm:grid-cols-2">
                                    <div>
                                        <label id="hero-doctor-specialty-label" for="hero-doctor-specialty" class="mb-1.5 block text-xs font-medium text-secondary-foreground">Spesialisasi</label>
                                        <div class="relative" data-select-dropdown-root>
                                        <select id="hero-doctor-specialty" name="spesialisasi" data-select-dropdown class="h-11 w-full appearance-none rounded-xl border bg-surface px-3.5 pr-10 text-sm text-foreground shadow-sm outline-none transition-colors hover:border-primary/40 focus-visible:border-primary focus-visible:ring-2 focus-visible:ring-primary/20">
                                                <option value="">Semua spesialisasi</option>
                                                @foreach ($specialties as $spec)
                                                    <option value="{{ $spec }}">{{ $spec }}</option>
                                                @endforeach
                                            </select>
                                            <svg data-select-fallback-caret class="pointer-events-none absolute right-3 top-1/2 h-4 w-4 -translate-y-1/2 text-muted-foreground" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                                <path d="m7 10 5 5 5-5"/>
                                            </svg>
                                        </div>
                                    </div>
                                    <div class="flex items-end">
                                        <button type="submit" class="inline-flex h-11 w-full items-center justify-center rounded-lg bg-primary px-4 text-sm font-medium text-primary-foreground hover:bg-primary-hover ui-transition">
                                            Cari Dokter
                                        </button>
                                    </div>
                                </div>
                            </form>

                            <div class="mt-5 border-t pt-4">
                                <p class="text-xs leading-relaxed text-secondary-foreground">
                                    Jadwal dokter dapat berubah. Hubungi WhatsApp pendaftaran untuk informasi terbaru.
                                </p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <section class="theme-band mx-auto max-w-7xl px-4 py-12 sm:px-6 lg:px-8">
        <div class="grid gap-6 lg:grid-cols-12">
            <div class="flex flex-col justify-between rounded-xl border bg-surface p-6 lg:col-span-5">
                <div class="space-y-4">
                    <div class="flex items-center justify-between gap-3">
                        <span class="inline-flex items-center gap-2 text-xs font-medium text-emergency">
                            <span class="h-2 w-2 rounded-full bg-emergency" aria-hidden="true"></span>
                            Kesiapan Layanan Darurat & Akses Cepat
                        </span>
                        <span class="font-mono text-xs text-muted-foreground tabular-nums">24 Jam</span>
                    </div>

                    <div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-1">
                        <div class="flex min-h-14 items-center justify-between gap-3 rounded-lg border border-emergency/20 bg-emergency-soft px-4 py-3">
                            <div class="flex items-center gap-3">
                                <svg class="h-[18px] w-[18px] shrink-0 text-emergency" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                    <path d="M22 16.92v3a2 2 0 0 1-2.18 2 19.79 19.79 0 0 1-8.63-3.07 19.5 19.5 0 0 1-6-6 19.79 19.79 0 0 1-3.07-8.67A2 2 0 0 1 4.11 2h3a2 2 0 0 1 2 1.72c.127.96.361 1.903.7 2.81a2 2 0 0 1-.45 2.11L8.09 9.91a16 16 0 0 0 6 6l1.27-1.27a2 2 0 0 1 2.11-.45c.907.339 1.85.573 2.81.7A2 2 0 0 1 22 16.92z"/>
                                </svg>
                                <span class="text-sm font-medium text-foreground">IGD 24 Jam</span>
                            </div>
                            @if (!empty($hospital['emergency_phone']))
                                <span class="font-mono text-sm font-medium text-emergency tabular-nums">{{ $hospital['emergency_phone'] }}</span>
                            @else
                                <span class="text-xs text-secondary-foreground">Layanan tersedia 24 jam</span>
                            @endif
                        </div>

                        <a href="https://wa.me/{{ $hospital['whatsapp'] }}" target="_blank" rel="noopener noreferrer" class="flex min-h-14 items-center justify-between gap-3 rounded-lg border bg-background px-4 py-3 hover:border-primary/40 ui-transition">
                            <div class="flex items-center gap-3">
                                <svg class="h-[18px] w-[18px] shrink-0 text-accent-ink" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                    <path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"/>
                                </svg>
                                <span class="text-sm font-medium text-foreground">Daftar via WhatsApp</span>
                            </div>
                            <span class="font-mono text-xs text-secondary-foreground tabular-nums">{{ $hospital['whatsapp_display'] }}</span>
                        </a>
                    </div>
                </div>

                <div class="mt-4 flex flex-wrap items-center justify-between gap-3 border-t pt-4 text-xs">
                    <a href="{{ route('about.index') }}" class="inline-flex items-center gap-1.5 font-medium text-accent-ink hover:underline">
                        <span>Kontak resmi rumah sakit</span>
                    </a>
                    <a href="{{ route('registration.index') }}" class="font-medium text-primary hover:underline">
                        Panduan rawat jalan & inap
                    </a>
                </div>
            </div>

            <div class="grid overflow-hidden rounded-xl border bg-surface sm:grid-cols-2 lg:col-span-7 lg:grid-cols-3 divide-y sm:divide-y-0">
                @foreach ($stats as $index => $stat)
                    <div class="p-6 {{ $index % 2 === 1 ? 'sm:border-l' : '' }} {{ $index >= 2 ? 'sm:border-t lg:border-t-0 lg:border-l' : '' }}">
                        <p class="font-mono text-3xl font-medium tracking-tight text-foreground tabular-nums">{{ $stat['value'] }}</p>
                        <p class="mt-2 text-sm font-medium text-foreground">{{ $stat['label'] }}</p>
                        <p class="mt-1 text-xs text-muted-foreground">{{ $stat['note'] }}</p>
                    </div>
                @endforeach
            </div>
        </div>
    </section>

    <section class="mx-auto max-w-7xl px-4 py-12 sm:px-6 lg:px-8">
        <div class="mb-8 flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between">
            <div>
                <h2 class="font-display text-2xl font-medium text-foreground sm:text-3xl">Layanan Medis & Poliklinik</h2>
                <p class="mt-1.5 max-w-2xl text-sm text-secondary-foreground">
                    Penanganan medis dari poliklinik spesialis hingga unit kegawatdaruratan dan penunjang diagnostik terpadu.
                </p>
            </div>
            <a href="{{ route('services.index') }}" class="inline-flex h-10 items-center gap-1.5 text-sm font-medium text-primary hover:text-primary-hover ui-transition">
                <span>Semua layanan</span>
                <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <path d="M5 12h14M13 5l7 7-7 7"/>
                </svg>
            </a>
        </div>

        <div class="grid gap-6 md:grid-cols-2 lg:grid-cols-3">
            @foreach ($services as $service)
                <article class="flex flex-col justify-between overflow-hidden rounded-xl border bg-surface hover:border-primary/40 ui-transition">
                    @if (!empty($service['image']))
                        <img src="{{ asset('images/sakina-idaman/'.$service['image']) }}" alt="{{ $service['title'] }}" class="aspect-video w-full object-cover" loading="lazy" decoding="async">
                    @endif
                    <div class="flex flex-1 flex-col justify-between p-6">
                        <div>
                            <p class="text-xs font-medium text-accent-ink">{{ $service['category'] }}</p>
                            <h3 class="mt-2 text-lg font-medium tracking-tight text-foreground">
                                <a href="{{ route('services.show', $service['slug']) }}" class="hover:text-primary ui-transition">
                                    {{ $service['title'] }}
                                </a>
                            </h3>
                            <p class="mt-2 text-sm leading-relaxed text-secondary-foreground">
                                {{ $service['excerpt'] }}
                            </p>
                        </div>
                        <div class="mt-5 flex items-center justify-between gap-3 border-t pt-4 text-xs text-muted-foreground">
                            @if (!empty($service['schedule_summary']))
                                <span class="truncate">{{ $service['schedule_summary'] }}</span>
                            @endif
                            <a href="{{ route('services.show', $service['slug']) }}" class="shrink-0 font-medium text-primary hover:underline">
                                Detail
                            </a>
                        </div>
                    </div>
                </article>
            @endforeach
        </div>
    </section>

    <section class="border-y bg-surface py-16">
        <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
            <div class="mb-8 flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between">
                <div>
                    <h2 class="font-display text-2xl font-medium text-foreground sm:text-3xl">Tim Dokter Spesialis</h2>
                    <p class="mt-1.5 max-w-2xl text-sm text-secondary-foreground">
                        Jadwal praktik dapat berubah. Hubungi rumah sakit untuk informasi terbaru.
                    </p>
                </div>
                <a href="{{ route('doctors.index') }}" class="inline-flex h-10 items-center gap-1.5 text-sm font-medium text-primary hover:text-primary-hover ui-transition">
                    <span>Cari seluruh dokter</span>
                    <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M5 12h14M13 5l7 7-7 7"/>
                    </svg>
                </a>
            </div>

            <div class="grid gap-6 md:grid-cols-2 lg:grid-cols-3">
                @foreach ($doctors->take(6) as $doctor)
                    @php
                        $initials = collect(explode(' ', preg_replace('/^(dr\.|prof\.)\s*/i', '', $doctor['name'])))
                            ->filter()
                            ->take(2)
                            ->map(fn ($part) => mb_strtoupper(mb_substr($part, 0, 1)))
                            ->implode('');
                    @endphp
                    <article class="flex flex-col justify-between rounded-xl border bg-background p-6 hover:border-primary/40 ui-transition">
                        <div>
                            <div class="flex items-start gap-3.5">
                                @if (!empty($doctor['image']))
                                    <img src="{{ asset('images/sakina-idaman/'.$doctor['image']) }}" alt="{{ $doctor['name'] }}" class="h-11 w-11 shrink-0 rounded-lg object-cover" loading="lazy" decoding="async">
                                @else
                                    <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-lg bg-accent-soft text-sm font-medium text-accent-ink" aria-hidden="true">
                                        {{ $initials ?: 'DR' }}
                                    </span>
                                @endif
                                <div class="min-w-0">
                                    <h3 class="text-base font-medium leading-snug text-foreground">
                                        <a href="{{ route('doctors.show', $doctor['slug']) }}" class="hover:text-primary ui-transition">
                                            {{ $doctor['name'] }}
                                        </a>
                                    </h3>
                                    <p class="mt-0.5 text-xs font-medium text-accent-ink">{{ $doctor['specialty'] }}</p>
                                </div>
                            </div>
                            <p class="mt-3 text-sm leading-relaxed text-secondary-foreground line-clamp-2">
                                {{ $doctor['excerpt'] }}
                            </p>
                        </div>

                        <div class="mt-5 space-y-3 border-t pt-4">
                            @if ($doctor['practicing_today'] && !empty($doctor['today_slots']))
                                <div class="flex items-center justify-between text-xs">
                                    <span class="inline-flex items-center gap-1.5 font-medium text-positive">
                                        <span class="h-2 w-2 rounded-full bg-positive" aria-hidden="true"></span>
                                        Praktik hari ini
                                    </span>
                                    <span class="font-mono text-foreground tabular-nums">
                                        {{ $doctor['today_slots'][0]['start'] }}–{{ $doctor['today_slots'][0]['end'] }}
                                    </span>
                                </div>
                            @elseif (!empty($doctor['schedules']))
                                <div class="flex items-center justify-between text-xs text-muted-foreground">
                                    <span>Jadwal terdekat</span>
                                    <span class="font-mono tabular-nums">
                                        {{ $doctor['schedules'][0]['day'] }} · {{ $doctor['schedules'][0]['start'] }}–{{ $doctor['schedules'][0]['end'] }}
                                    </span>
                                </div>
                            @endif

                            <a href="{{ route('doctors.show', $doctor['slug']) }}" class="inline-flex items-center gap-1.5 text-xs font-medium text-primary hover:underline">
                                <span>Lihat profil dokter</span>
                            </a>
                        </div>
                    </article>
                @endforeach
            </div>
        </div>
    </section>

    <section class="mx-auto max-w-7xl px-4 py-16 sm:px-6 lg:px-8">
        <div class="mb-8 flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between">
            <div>
                <h2 class="font-display text-2xl font-medium text-foreground sm:text-3xl">Alur Pendaftaran Pasien</h2>
                <p class="mt-1.5 max-w-2xl text-sm text-secondary-foreground">
                    Tahapan kunjungan yang ringkas untuk pasien poliklinik rawat jalan maupun pasien rawat inap.
                </p>
            </div>
            <a href="{{ route('registration.index') }}" class="inline-flex h-10 items-center gap-1.5 text-sm font-medium text-primary hover:text-primary-hover ui-transition">
                <span>Panduan lengkap</span>
                <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <path d="M5 12h14M13 5l7 7-7 7"/>
                </svg>
            </a>
        </div>

        <div class="grid gap-6 lg:grid-cols-2">
            @foreach ($registrationFlows as $flow)
                <div class="rounded-xl border bg-surface p-6">
                    <div class="flex items-baseline justify-between gap-2 border-b pb-4">
                        <h3 class="text-lg font-medium text-foreground">{{ $flow['type'] }}</h3>
                        <span class="font-mono text-xs text-muted-foreground">{{ $flow['code'] }}</span>
                    </div>
                    <p class="mt-3 text-sm text-secondary-foreground">{{ $flow['summary'] }}</p>
                    <ol class="mt-5 space-y-4">
                        @foreach ($flow['steps'] as $idx => $step)
                            <li class="flex gap-3">
                                <span class="mt-0.5 flex h-6 w-6 shrink-0 items-center justify-center rounded-md bg-accent-soft font-mono text-xs font-medium text-accent-ink tabular-nums">
                                    0{{ $idx + 1 }}
                                </span>
                                <div>
                                    <p class="text-sm font-medium text-foreground">{{ $step['title'] }}</p>
                                    <p class="mt-0.5 text-xs leading-relaxed text-secondary-foreground">{{ $step['detail'] }}</p>
                                </div>
                            </li>
                        @endforeach
                    </ol>
                </div>
            @endforeach
        </div>
    </section>

    <section class="mx-auto max-w-7xl px-4 py-12 sm:px-6 lg:px-8">
        <div class="mb-8 flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between">
            <div>
                <h2 class="font-display text-2xl font-medium text-foreground sm:text-3xl">Informasi & Edukasi Kesehatan</h2>
                <p class="mt-1.5 text-sm text-secondary-foreground">
                    Artikel kesehatan dari tim medis dan pengumuman operasional layanan.
                </p>
            </div>
            <a href="{{ route('blog.index') }}" class="inline-flex h-10 items-center gap-1.5 text-sm font-medium text-primary hover:text-primary-hover ui-transition">
                <span>Semua artikel</span>
                <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <path d="M5 12h14M13 5l7 7-7 7"/>
                </svg>
            </a>
        </div>

        @include('themes.default.partials.post-card', ['posts' => $posts])

        <p class="mt-6 rounded-lg border bg-surface px-4 py-3 text-xs text-muted-foreground">
            Catatan edukasi: Seluruh artikel kesehatan disediakan sebagai informasi umum bagi masyarakat dan tidak menggantikan diagnosis maupun saran dokter secara langsung.
        </p>
    </section>

    @if ($testimonials->isNotEmpty())
        <section class="mx-auto max-w-7xl px-4 py-12 sm:px-6 lg:px-8">
            <div class="mb-8">
                <h2 class="font-display text-2xl font-medium text-foreground sm:text-3xl">Pengalaman Pasien</h2>
                <p class="mt-1.5 text-sm text-secondary-foreground">
                    Seluruh testimoni dipublikasikan secara terbatas atas persetujuan tertulis pasien atau keluarga.
                </p>
            </div>

            <div class="grid gap-6 md:grid-cols-3">
                @foreach ($testimonials as $item)
                    <figure class="flex flex-col justify-between rounded-xl border bg-surface p-6">
                        <blockquote class="text-sm leading-relaxed text-secondary-foreground">
                            {{ $item['quote'] }}
                        </blockquote>
                        <figcaption class="mt-5 border-t pt-4">
                            <p class="text-sm font-medium text-foreground">{{ $item['patient_label'] }}</p>
                            <p class="text-xs text-muted-foreground">{{ $item['service_name'] }}</p>
                        </figcaption>
                    </figure>
                @endforeach
            </div>
        </section>
    @endif

    <section class="mx-auto max-w-7xl px-4 pt-6 pb-4 sm:px-6 lg:px-8">
        <div class="overflow-hidden rounded-2xl border bg-surface">
            <div class="h-1 w-full satusehat-divider" aria-hidden="true"></div>
            <div class="p-8 sm:p-10">
                <div class="grid items-center gap-8 lg:grid-cols-12">
                    <div class="space-y-2 lg:col-span-7">
                        <h2 class="font-display text-2xl font-medium text-foreground sm:text-3xl">
                            Butuh informasi jadwal atau bantuan pendaftaran
                        </h2>
                        <p class="max-w-2xl text-sm leading-relaxed text-secondary-foreground">
                            Hubungi tim informasi pasien melalui WhatsApp pendaftaran, saluran telepon rumah sakit, atau kirim pertanyaan lewat formulir kontak.
                        </p>
                    </div>
                    <div class="flex flex-wrap gap-3 lg:col-span-5 lg:justify-end">
                        <a href="https://wa.me/{{ $hospital['whatsapp'] }}" target="_blank" rel="noopener noreferrer" class="inline-flex h-11 items-center rounded-lg bg-primary px-5 text-sm font-medium text-primary-foreground hover:bg-primary-hover ui-transition">
                            WhatsApp Pendaftaran
                        </a>
                        <a href="{{ route('about.index') }}#hubungi" class="inline-flex h-11 items-center rounded-lg border bg-surface px-5 text-sm font-medium text-foreground hover:bg-muted ui-transition">
                            Formulir Kontak
                        </a>
                        <a href="{{ route('careers-partners.index') }}" class="inline-flex h-11 items-center rounded-lg px-3 text-sm font-medium text-secondary-foreground hover:text-foreground ui-transition">
                            Karir & Mitra
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </section>
    @endif
@endsection
