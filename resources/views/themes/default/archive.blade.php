@extends('themes.default.layouts.app')

@section('content')
    <section class="theme-hero border-b py-12">
        <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
            <nav aria-label="Breadcrumb" class="mb-4 flex items-center gap-2 text-xs text-muted-foreground">
                <a href="{{ route('home') }}" class="hover:text-foreground">Beranda</a>
                <span aria-hidden="true">/</span>
                <span class="text-foreground">Informasi</span>
            </nav>
            <h1 class="font-display text-3xl font-medium text-foreground sm:text-4xl">{{ $heading ?? 'Informasi & Edukasi Kesehatan' }}</h1>
            <p class="mt-3 max-w-2xl text-base text-secondary-foreground">
                Artikel edukasi pasien yang disusun tim medis dan pengumuman terbaru seputar layanan {{ $hospital['name'] }}.
            </p>
        </div>
    </section>

    <section class="mx-auto max-w-7xl px-4 py-12 sm:px-6 lg:px-8 space-y-8">
        @include('themes.default.partials.post-card', ['posts' => $posts])

        <div>{{ $posts->links() }}</div>

        <p class="rounded-lg border bg-surface px-4 py-3 text-xs text-muted-foreground">
            Catatan edukasi: Konten kesehatan bersifat informatif umum dan tidak menggantikan konsultasi langsung dengan dokter.
        </p>
    </section>
@endsection
