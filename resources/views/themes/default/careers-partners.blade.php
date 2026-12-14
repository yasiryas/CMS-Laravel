@extends('themes.default.layouts.app')

@section('content')
    <section class="theme-hero border-b py-12">
        <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
            <nav aria-label="Breadcrumb" class="mb-4 flex items-center gap-2 text-xs text-muted-foreground">
                <a href="{{ route('home') }}" class="hover:text-foreground">Beranda</a>
                <span aria-hidden="true">/</span>
                <span class="text-foreground">Karir & Mitra</span>
            </nav>
            <h1 class="font-display text-3xl font-medium text-foreground sm:text-4xl">Karir & Mitra Institusi</h1>
            <p class="mt-3 max-w-2xl text-base text-secondary-foreground">
                Peluang bergabung bersama tim klinis dan operasional {{ $hospital['name'] }}, serta daftar mitra penjaminan dan rujukan resmi.
            </p>
        </div>
    </section>

    <section class="mx-auto max-w-7xl px-4 py-12 sm:px-6 lg:px-8 space-y-14">
        <div>
            <div class="mb-6 flex flex-col gap-2 sm:flex-row sm:items-end sm:justify-between">
                <div>
                    <h2 class="font-display text-2xl font-medium text-foreground">Lowongan Tersedia</h2>
                    <p class="mt-1 text-sm text-secondary-foreground">Kirim lamaran beserta berkas STR/kompetensi ke alamat email SDM atau melalui formulir kontak.</p>
                </div>
                <span class="font-mono text-xs text-muted-foreground tabular-nums">{{ $jobs->count() }} posisi terbuka</span>
            </div>

            <div class="grid gap-6 md:grid-cols-2 lg:grid-cols-3">
                @forelse ($jobs as $job)
                    <article id="{{ $job['slug'] }}" class="theme-card flex flex-col justify-between rounded-xl border bg-surface p-6">
                        <div>
                            <p class="text-xs font-medium text-accent-ink">{{ $job['department'] }}</p>
                            <h3 class="mt-2 text-lg font-semibold text-foreground">{{ $job['title'] }}</h3>
                            <p class="mt-2 text-sm leading-relaxed text-secondary-foreground">{{ $job['excerpt'] }}</p>
                        </div>

                        <div class="mt-5 space-y-3 border-t pt-4 text-xs">
                            <div class="flex items-center justify-between text-muted-foreground">
                                <span>{{ $job['employment_type'] }}</span>
                                <span class="font-mono tabular-nums">Batas: {{ $job['deadline'] }}</span>
                            </div>
                            <a href="{{ route('about.index') }}#hubungi" class="inline-flex text-xs font-medium text-primary hover:underline">
                                Ajukan lamaran
                            </a>
                        </div>
                    </article>
                @empty
                    <div class="col-span-full rounded-xl border bg-surface p-8 text-center text-sm text-secondary-foreground">
                        Saat ini belum ada lowongan terbuka.
                    </div>
                @endforelse
            </div>
        </div>

        <div class="border-t pt-12">
            <div class="mb-6">
                <h2 class="font-display text-2xl font-medium text-foreground">Jaminan Asuransi Swasta</h2>
                <p class="mt-1 text-sm text-secondary-foreground">Nama penjamin dan mitra mengikuti informasi resmi rumah sakit. Konfirmasi manfaat dan cakupan polis kepada penjamin masing-masing.</p>
            </div>

            <figure class="mb-6 w-fit max-w-full rounded-xl border bg-white p-3">
                <img
                    src="{{ asset('images/sakina-idaman/melayani-jaminan.jpg') }}"
                    alt="Mitra penjaminan swasta: AdMedika, AA International Indonesia, Prudential, Mandiri Inhealth, BNI Life, dan Allianz"
                    class="h-auto w-full max-w-md"
                    loading="lazy"
                    decoding="async"
                >
            </figure>

            <div class="grid gap-4 md:grid-cols-2">
                @foreach ($partners as $partner)
                    <div class="rounded-xl border bg-surface p-6">
                        <p class="text-xs font-medium text-accent-ink">{{ $partner['partner_type'] }}</p>
                        <h3 class="mt-1.5 text-base font-semibold text-foreground">{{ $partner['name'] }}</h3>
                        <p class="mt-2 text-sm leading-relaxed text-secondary-foreground">{{ $partner['coverage'] }}</p>
                    </div>
                @endforeach
            </div>
        </div>
    </section>
@endsection
