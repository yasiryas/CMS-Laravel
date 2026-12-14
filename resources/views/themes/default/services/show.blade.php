@extends('themes.default.layouts.app')

@section('content')
    <section class="theme-hero border-b py-12">
        <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
            <nav aria-label="Breadcrumb" class="mb-4 flex items-center gap-2 text-xs text-muted-foreground">
                <a href="{{ route('home') }}" class="hover:text-foreground">Beranda</a>
                <span aria-hidden="true">/</span>
                <a href="{{ route('services.index') }}" class="hover:text-foreground">Layanan Medis</a>
                <span aria-hidden="true">/</span>
                <span class="truncate text-foreground">{{ $service['title'] }}</span>
            </nav>

            <div class="grid gap-8 lg:grid-cols-12">
                <div class="space-y-4 lg:col-span-8">
                    <p class="text-xs font-medium text-accent-ink">{{ $service['category'] }}</p>
                    <h1 class="font-display text-3xl font-medium text-foreground sm:text-4xl">{{ $service['title'] }}</h1>
                    <p class="max-w-2xl text-base leading-relaxed text-secondary-foreground">{{ $service['excerpt'] }}</p>
                    @if (!empty($service['image']))
                        <img src="{{ asset('images/sakina-idaman/'.$service['image']) }}" alt="{{ $service['title'] }}" class="aspect-video w-full rounded-xl border object-cover" fetchpriority="high" decoding="async">
                    @endif
                </div>

                <div class="lg:col-span-4">
                    <dl class="space-y-3 rounded-xl border bg-background p-5 text-sm">
                        @if (!empty($service['schedule_summary']))
                            <div>
                                <dt class="text-xs text-muted-foreground">Jam operasional</dt>
                                <dd class="mt-0.5 font-medium text-foreground">{{ $service['schedule_summary'] }}</dd>
                            </div>
                        @endif
                        @if (!empty($service['location']))
                            <div class="border-t pt-3">
                                <dt class="text-xs text-muted-foreground">Lokasi unit</dt>
                                <dd class="mt-0.5 font-medium text-foreground">{{ $service['location'] }}</dd>
                            </div>
                        @endif
                        <div class="{{ !empty($service['schedule_summary']) || !empty($service['location']) ? 'border-t pt-3' : '' }} flex flex-wrap gap-2">
                            <a href="{{ route('doctors.index') }}" class="inline-flex h-10 items-center rounded-lg bg-primary px-4 text-xs font-medium text-primary-foreground hover:bg-primary-hover ui-transition">
                                Cari Dokter Terkait
                            </a>
                            <a href="{{ route('registration.index') }}" class="inline-flex h-10 items-center rounded-lg border bg-surface px-4 text-xs font-medium text-foreground hover:bg-muted ui-transition">
                                Alur Pendaftaran
                            </a>
                        </div>
                    </dl>
                </div>
            </div>
        </div>
    </section>

    <section class="mx-auto max-w-7xl px-4 py-12 sm:px-6 lg:px-8">
        <div class="grid gap-10 lg:grid-cols-12">
            <div class="space-y-8 lg:col-span-8">
                @if (!empty($service['gallery']))
                    <div class="grid gap-4 sm:grid-cols-2">
                        @foreach ($service['gallery'] as $image)
                            <img src="{{ asset('images/sakina-idaman/'.$image) }}" alt="{{ $service['title'] }}" class="aspect-video w-full rounded-xl border object-cover" loading="lazy" decoding="async">
                        @endforeach
                    </div>
                @endif

                @if (!empty($service['content']))
                    @include('themes.default.partials.blocks', ['content' => $service['content']])
                @endif

                @if (!empty($service['highlights']))
                    <div class="rounded-xl border bg-surface p-6">
                        <h2 class="text-lg font-semibold text-foreground">Cakupan Tindakan & Fasilitas</h2>
                        <ul class="mt-4 space-y-2.5 text-sm text-secondary-foreground">
                            @foreach ($service['highlights'] as $item)
                                <li class="flex items-start gap-2.5">
                                    <span class="mt-2 h-1.5 w-1.5 shrink-0 rounded-full bg-primary" aria-hidden="true"></span>
                                    <span>{{ $item }}</span>
                                </li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                <p class="rounded-lg border bg-surface px-4 py-3 text-xs text-muted-foreground">
                    Catatan edukasi: Ketersediaan tindakan spesifik disesuaikan dengan hasil pemeriksaan awal oleh dokter penanggung jawab.
                </p>
            </div>

            <aside class="space-y-4 lg:col-span-4">
                <h2 class="text-base font-semibold text-foreground">Layanan Lainnya</h2>
                <div class="space-y-3">
                    @foreach ($relatedServices as $other)
                        <a href="{{ route('services.show', $other['slug']) }}" class="block rounded-xl border bg-surface p-4 hover:border-primary/40 ui-transition">
                            <p class="text-xs font-medium text-accent-ink">{{ $other['category'] }}</p>
                            <p class="mt-1 text-sm font-semibold text-foreground">{{ $other['title'] }}</p>
                            @if (!empty($other['schedule_summary']))
                                <p class="mt-1 text-xs text-muted-foreground">{{ $other['schedule_summary'] }}</p>
                            @endif
                        </a>
                    @endforeach
                </div>
            </aside>
        </div>
    </section>
@endsection
