@extends('themes.default.layouts.app')

@section('content')
    <section class="theme-hero border-b py-12">
        <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
            <nav aria-label="Breadcrumb" class="mb-4 flex items-center gap-2 text-xs text-muted-foreground">
                <a href="{{ route('home') }}" class="hover:text-foreground">Beranda</a>
                <span aria-hidden="true">/</span>
                <span class="text-foreground">Layanan Medis</span>
            </nav>
            <h1 class="font-display text-3xl font-medium text-foreground sm:text-4xl">Layanan Medis & Poliklinik</h1>
            <p class="mt-3 max-w-2xl text-base text-secondary-foreground">
                Daftar layanan kegawatdaruratan, poliklinik spesialis, kamar bedah, dan unit diagnostik di {{ $hospital['name'] }}.
            </p>

            @if ($categories->isNotEmpty())
                <div class="mt-6 flex flex-wrap gap-2" role="navigation" aria-label="Filter kategori layanan">
                    <a
                        href="{{ route('services.index') }}"
                        class="inline-flex h-9 items-center rounded-lg border px-3.5 text-xs font-medium ui-transition {{ $activeCategory === '' ? 'border-primary bg-primary text-primary-foreground' : 'bg-background text-secondary-foreground hover:bg-muted hover:text-foreground' }}"
                    >
                        Semua layanan
                    </a>
                    @foreach ($categories as $cat)
                        <a
                            href="{{ route('services.index', ['kategori' => $cat]) }}"
                            class="inline-flex h-9 items-center rounded-lg border px-3.5 text-xs font-medium ui-transition {{ mb_strtolower($activeCategory) === mb_strtolower($cat) ? 'border-primary bg-primary text-primary-foreground' : 'bg-background text-secondary-foreground hover:bg-muted hover:text-foreground' }}"
                        >
                            {{ $cat }}
                        </a>
                    @endforeach
                </div>
            @endif
        </div>
    </section>

    <section class="mx-auto max-w-7xl px-4 py-12 sm:px-6 lg:px-8">
        <div class="grid gap-6 md:grid-cols-2 lg:grid-cols-3">
            @forelse ($services as $service)
                <article class="theme-card flex flex-col justify-between overflow-hidden rounded-xl border bg-surface hover:border-primary/40 ui-transition">
                    @if (!empty($service['image']))
                        <img src="{{ asset('images/sakina-idaman/'.$service['image']) }}" alt="{{ $service['title'] }}" class="aspect-video w-full object-cover" loading="lazy" decoding="async">
                    @endif
                    <div class="flex flex-1 flex-col justify-between p-6">
                        <div>
                            <p class="text-xs font-medium text-accent-ink">{{ $service['category'] }}</p>
                            <h2 class="mt-2 text-xl font-medium tracking-tight text-foreground">
                                <a href="{{ route('services.show', $service['slug']) }}" class="hover:text-primary ui-transition">
                                    {{ $service['title'] }}
                                </a>
                            </h2>
                            <p class="mt-2.5 text-sm leading-relaxed text-secondary-foreground">
                                {{ $service['excerpt'] }}
                            </p>

                            @if (!empty($service['highlights']))
                                <ul class="mt-4 space-y-1.5 border-t pt-4 text-xs text-secondary-foreground">
                                    @foreach (array_slice($service['highlights'], 0, 3) as $item)
                                        <li class="flex items-start gap-2">
                                            <span class="mt-1.5 h-1.5 w-1.5 shrink-0 rounded-full bg-primary" aria-hidden="true"></span>
                                            <span>{{ $item }}</span>
                                        </li>
                                    @endforeach
                                </ul>
                            @endif
                        </div>

                        <div class="mt-6 flex items-center justify-between border-t pt-4 text-xs text-muted-foreground">
                            @if (!empty($service['schedule_summary']))
                                <span class="truncate">{{ $service['schedule_summary'] }}</span>
                            @elseif (!empty($service['location']))
                                <span class="truncate">{{ $service['location'] }}</span>
                            @endif
                            <a href="{{ route('services.show', $service['slug']) }}" class="inline-flex shrink-0 items-center gap-1.5 font-medium text-primary hover:underline">
                                <span>Detail layanan</span>
                                <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                    <path d="M5 12h14M13 5l7 7-7 7"/>
                                </svg>
                            </a>
                        </div>
                    </div>
                </article>
            @empty
                <div class="col-span-full rounded-xl border bg-surface p-8 text-center">
                    <p class="text-sm text-secondary-foreground">Tidak ada layanan pada kategori ini.</p>
                    <a href="{{ route('services.index') }}" class="mt-3 inline-flex text-sm font-medium text-primary hover:underline">Tampilkan semua layanan</a>
                </div>
            @endforelse
        </div>
    </section>
@endsection
