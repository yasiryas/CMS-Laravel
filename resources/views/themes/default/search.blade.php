@extends('themes.default.layouts.app')

@section('content')
    <section class="theme-hero border-b py-12">
        <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
            <nav aria-label="Breadcrumb" class="mb-4 flex items-center gap-2 text-xs text-muted-foreground">
                <a href="{{ route('home') }}" class="hover:text-foreground">Beranda</a>
                <span aria-hidden="true">/</span>
                <span class="text-foreground">Pencarian</span>
            </nav>
            <h1 class="font-display text-3xl font-medium text-foreground sm:text-4xl">Pencarian</h1>
            <p class="mt-2 text-sm text-secondary-foreground">Telusuri artikel edukasi, layanan poliklinik, atau nama dokter spesialis.</p>

            <form action="{{ route('search') }}" method="get" class="mt-6 flex max-w-xl gap-3">
                <label for="site-search-input" class="sr-only">Kata kunci pencarian</label>
                <input
                    id="site-search-input"
                    type="search"
                    name="q"
                    value="{{ $query }}"
                    placeholder="Ketik kata kunci pencarian"
                    class="h-11 w-full rounded-lg border bg-background px-4 text-sm text-foreground placeholder:text-muted-foreground"
                />
                <button type="submit" class="inline-flex h-11 shrink-0 items-center rounded-lg bg-primary px-5 text-sm font-medium text-primary-foreground hover:bg-primary-hover ui-transition">
                    Cari
                </button>
            </form>
        </div>
    </section>

    <section class="mx-auto max-w-7xl px-4 py-12 sm:px-6 lg:px-8 space-y-10">
        @if ($query !== '')
            @if (!empty($matchedDoctors) && $matchedDoctors->isNotEmpty())
                <div class="space-y-4">
                    <h2 class="text-lg font-semibold text-foreground">Dokter Terkait</h2>
                    <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                        @foreach ($matchedDoctors as $doc)
                            <a href="{{ route('doctors.show', $doc['slug']) }}" class="rounded-xl border bg-surface p-5 hover:border-primary/40 ui-transition">
                                <p class="text-sm font-semibold text-foreground">{{ $doc['name'] }}</p>
                                <p class="mt-1 text-xs font-medium text-accent-ink">{{ $doc['specialty'] }}</p>
                            </a>
                        @endforeach
                    </div>
                </div>
            @endif

            @if (!empty($matchedServices) && $matchedServices->isNotEmpty())
                <div class="space-y-4">
                    <h2 class="text-lg font-semibold text-foreground">Layanan Terkait</h2>
                    <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                        @foreach ($matchedServices as $srv)
                            <a href="{{ route('services.show', $srv['slug']) }}" class="rounded-xl border bg-surface p-5 hover:border-primary/40 ui-transition">
                                <p class="text-xs font-medium text-accent-ink">{{ $srv['category'] }}</p>
                                <p class="mt-1 text-sm font-semibold text-foreground">{{ $srv['title'] }}</p>
                            </a>
                        @endforeach
                    </div>
                </div>
            @endif

            <div class="space-y-4">
                <h2 class="text-lg font-semibold text-foreground">Artikel & Informasi</h2>
                @include('themes.default.partials.post-card', ['posts' => $posts])
                <div>{{ $posts->links() }}</div>
            </div>
        @else
            <div class="rounded-xl border bg-surface p-8 text-center">
                <p class="text-sm text-secondary-foreground">Masukkan kata kunci seperti nama poli, spesialisasi dokter, atau topik kesehatan.</p>
            </div>
        @endif
    </section>
@endsection
