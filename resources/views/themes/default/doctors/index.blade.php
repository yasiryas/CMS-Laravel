@extends('themes.default.layouts.app')

@section('content')
    <section class="theme-hero border-b py-12">
        <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
            <nav aria-label="Breadcrumb" class="mb-4 flex items-center gap-2 text-xs text-muted-foreground">
                <a href="{{ route('home') }}" class="hover:text-foreground">Beranda</a>
                <span aria-hidden="true">/</span>
                <span class="text-foreground">Dokter</span>
            </nav>

            <div class="flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between">
                <div>
                    <h1 class="font-display text-3xl font-medium text-foreground sm:text-4xl">Dokter Spesialis</h1>
                    <p class="mt-2 max-w-2xl text-base text-secondary-foreground">
                        Cari dokter berdasarkan nama atau spesialisasi. Hubungi rumah sakit untuk informasi jadwal praktik terbaru.
                    </p>
                </div>
                <span class="font-mono text-xs text-muted-foreground tabular-nums">{{ $doctors->count() }} dokter ditampilkan</span>
            </div>

            <form action="{{ route('doctors.index') }}" method="get" class="mt-6 grid gap-3 rounded-xl border bg-background p-4 sm:grid-cols-12">
                <div class="sm:col-span-6">
                    <label for="doctor-q" class="mb-1 block text-xs font-medium text-secondary-foreground">Nama dokter</label>
                    <input
                        id="doctor-q"
                        name="q"
                        type="search"
                        value="{{ $filters['q'] }}"
                        placeholder="Ketik nama dokter atau keahlian"
                        class="h-11 w-full rounded-lg border bg-surface px-3.5 text-sm text-foreground placeholder:text-muted-foreground"
                    />
                </div>
                <div class="sm:col-span-3">
                    <label id="doctor-specialty-label" for="doctor-specialty" class="mb-1 block text-xs font-medium text-secondary-foreground">Spesialisasi</label>
                    <div class="relative" data-select-dropdown-root>
                        <select id="doctor-specialty" name="spesialisasi" data-select-dropdown class="h-11 w-full appearance-none rounded-xl border bg-surface px-3.5 pr-10 text-sm text-foreground shadow-sm outline-none transition-colors hover:border-primary/40 focus-visible:border-primary focus-visible:ring-2 focus-visible:ring-primary/20">
                            <option value="">Semua spesialisasi</option>
                            @foreach ($specialties as $spec)
                                <option value="{{ $spec }}" @selected(mb_strtolower($filters['spesialisasi']) === mb_strtolower($spec))>{{ $spec }}</option>
                            @endforeach
                        </select>
                        <svg data-select-fallback-caret class="pointer-events-none absolute right-3 top-1/2 h-4 w-4 -translate-y-1/2 text-muted-foreground" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="m7 10 5 5 5-5"/>
                        </svg>
                    </div>
                </div>
                <div class="flex items-end gap-2 sm:col-span-3">
                    <button type="submit" class="inline-flex h-11 w-full items-center justify-center rounded-lg bg-primary px-4 text-sm font-medium text-primary-foreground hover:bg-primary-hover ui-transition">
                        Filter
                    </button>
                </div>
            </form>
        </div>
    </section>

    <section class="mx-auto max-w-7xl px-4 py-12 sm:px-6 lg:px-8">
        <div class="grid gap-6 md:grid-cols-2 lg:grid-cols-3">
            @forelse ($doctors as $doctor)
                @php
                    $initials = collect(explode(' ', preg_replace('/^(dr\.|prof\.)\s*/i', '', $doctor['name'])))
                        ->filter()
                        ->take(2)
                        ->map(fn ($part) => mb_strtoupper(mb_substr($part, 0, 1)))
                        ->implode('');
                @endphp
                <article class="theme-card flex flex-col justify-between rounded-xl border bg-surface p-6 hover:border-primary/40 ui-transition">
                    <div>
                        <div class="flex items-start gap-3.5">
                            @if (!empty($doctor['image']))
                                <img src="{{ asset('images/sakina-idaman/'.$doctor['image']) }}" alt="{{ $doctor['name'] }}" class="h-12 w-12 shrink-0 rounded-lg object-cover" loading="lazy" decoding="async">
                            @else
                                <span class="flex h-12 w-12 shrink-0 items-center justify-center rounded-lg bg-accent-soft text-sm font-semibold text-accent-ink" aria-hidden="true">
                                    {{ $initials ?: 'DR' }}
                                </span>
                            @endif
                            <div class="min-w-0">
                                <h2 class="text-base font-semibold leading-snug text-foreground">
                                    <a href="{{ route('doctors.show', $doctor['slug']) }}" class="hover:text-primary ui-transition">
                                        {{ $doctor['name'] }}
                                    </a>
                                </h2>
                                <p class="mt-0.5 text-xs font-medium text-accent-ink">{{ $doctor['specialty'] }}</p>
                                @if (!empty($doctor['experience_years']))
                                    <p class="mt-1 text-xs text-muted-foreground tabular-nums">{{ $doctor['experience_years'] }} tahun pengalaman</p>
                                @endif
                            </div>
                        </div>

                        <p class="mt-4 text-sm leading-relaxed text-secondary-foreground">
                            {{ $doctor['excerpt'] }}
                        </p>

                        @if (!empty($doctor['schedules']))
                            <div class="mt-4 space-y-1.5 border-t pt-4">
                                @foreach (array_slice($doctor['schedules'], 0, 3) as $slot)
                                    @php $isTodaySlot = mb_strtolower((string) ($slot['day'] ?? '')) === mb_strtolower($hospital['today']); @endphp
                                    <div class="flex items-center justify-between text-xs {{ $isTodaySlot ? 'font-medium text-foreground' : 'text-muted-foreground' }}">
                                        <span class="inline-flex items-center gap-1.5">
                                            @if ($isTodaySlot)
                                                <span class="h-1.5 w-1.5 rounded-full bg-positive" aria-hidden="true"></span>
                                            @endif
                                            <span>{{ $slot['day'] }}</span>
                                        </span>
                                        <span class="font-mono tabular-nums">{{ $slot['start'] }}–{{ $slot['end'] }}</span>
                                    </div>
                                @endforeach
                            </div>
                        @endif
                    </div>

                    <div class="mt-5 flex items-center justify-between border-t pt-4">
                        @if ($doctor['practicing_today'])
                            <span class="inline-flex items-center gap-1.5 rounded-md bg-positive-soft px-2 py-1 text-xs font-medium text-positive">
                                <span class="h-1.5 w-1.5 rounded-full bg-positive" aria-hidden="true"></span>
                                Praktik hari ini
                            </span>
                        @else
                            <span class="text-xs text-muted-foreground">Jadwal melalui pendaftaran</span>
                        @endif

                        <a href="{{ route('doctors.show', $doctor['slug']) }}" class="text-xs font-medium text-primary hover:underline">
                            Profil dokter
                        </a>
                    </div>
                </article>
            @empty
                <div class="col-span-full rounded-xl border bg-surface p-10 text-center">
                    <p class="text-sm font-medium text-foreground">Tidak ditemukan dokter dengan kriteria tersebut</p>
                    <p class="mt-1 text-xs text-secondary-foreground">Coba ubah kata kunci atau reset filter spesialisasi.</p>
                    <a href="{{ route('doctors.index') }}" class="mt-4 inline-flex h-10 items-center rounded-lg border bg-background px-4 text-xs font-medium text-foreground hover:bg-muted">
                        Reset filter
                    </a>
                </div>
            @endforelse
        </div>
    </section>
@endsection
