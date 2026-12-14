@extends('themes.default.layouts.app')

@push('head')
@php
    $physicianSchema = [
        '@context' => 'https://schema.org',
        '@type' => 'Physician',
        'name' => $doctor['name'],
        'medicalSpecialty' => $doctor['specialty'],
        'description' => $metaDescription ?: $doctor['excerpt'],
        'url' => route('doctors.show', $doctor['slug']),
        'worksFor' => [
            '@type' => 'Hospital',
            'name' => $hospital['name'],
        ],
    ];
@endphp
<script type="application/ld+json">{!! json_encode($physicianSchema, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) !!}</script>
@endpush

@section('content')
    @php
        $initials = collect(explode(' ', preg_replace('/^(dr\.|prof\.)\s*/i', '', $doctor['name'])))
            ->filter()
            ->take(2)
            ->map(fn ($part) => mb_strtoupper(mb_substr($part, 0, 1)))
            ->implode('');
    @endphp

    <section class="theme-hero border-b py-12">
        <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
            <nav aria-label="Breadcrumb" class="mb-6 flex items-center gap-2 text-xs text-muted-foreground">
                <a href="{{ route('home') }}" class="hover:text-foreground">Beranda</a>
                <span aria-hidden="true">/</span>
                <a href="{{ route('doctors.index') }}" class="hover:text-foreground">Dokter</a>
                <span aria-hidden="true">/</span>
                <span class="truncate text-foreground">{{ $doctor['name'] }}</span>
            </nav>

            <div class="grid gap-8 lg:grid-cols-12">
                <div class="flex flex-col gap-5 sm:flex-row sm:items-start lg:col-span-8">
                    @if (!empty($doctor['image']))
                        <img src="{{ asset('images/sakina-idaman/'.$doctor['image']) }}" alt="{{ $doctor['name'] }}" class="h-20 w-20 shrink-0 rounded-2xl object-cover">
                    @else
                        <span class="flex h-20 w-20 shrink-0 items-center justify-center rounded-2xl bg-accent-soft text-xl font-semibold text-accent-ink" aria-hidden="true">
                            {{ $initials ?: 'DR' }}
                        </span>
                    @endif
                    <div class="space-y-3">
                        <div class="flex flex-wrap items-center gap-2.5">
                            <span class="text-xs font-medium text-accent-ink">{{ $doctor['specialty'] }}</span>
                            @if ($doctor['practicing_today'])
                                <span class="inline-flex items-center gap-1.5 rounded-md bg-positive-soft px-2.5 py-0.5 text-xs font-medium text-positive">
                                    <span class="h-1.5 w-1.5 rounded-full bg-positive" aria-hidden="true"></span>
                                    Praktik hari ini ({{ $hospital['today'] }})
                                </span>
                            @endif
                        </div>

                        <h1 class="font-display text-3xl font-medium text-foreground sm:text-4xl">{{ $doctor['name'] }}</h1>
                        <p class="max-w-2xl text-base leading-relaxed text-secondary-foreground">{{ $doctor['excerpt'] }}</p>

                        <dl class="grid gap-4 pt-2 text-xs sm:grid-cols-3">
                            @if (!empty($doctor['education']))
                                <div>
                                    <dt class="text-muted-foreground">Pendidikan</dt>
                                    <dd class="mt-0.5 font-medium text-foreground">{{ $doctor['education'] }}</dd>
                                </div>
                            @endif
                            @if (!empty($doctor['experience_years']))
                                <div>
                                    <dt class="text-muted-foreground">Pengalaman</dt>
                                    <dd class="mt-0.5 font-medium text-foreground tabular-nums">{{ $doctor['experience_years'] }} tahun</dd>
                                </div>
                            @endif
                            @if (!empty($doctor['str_number']))
                                <div>
                                    <dt class="text-muted-foreground">Registrasi praktik</dt>
                                    <dd class="mt-0.5 font-mono font-medium text-foreground">{{ $doctor['str_number'] }}</dd>
                                </div>
                            @endif
                        </dl>
                    </div>
                </div>

                <div class="lg:col-span-4">
                    <div class="rounded-xl border bg-background p-5 space-y-4">
                        <h2 class="text-sm font-semibold text-foreground">Pendaftaran Konsultasi</h2>
                        <p class="text-xs leading-relaxed text-secondary-foreground">
                            Siapkan kartu identitas dan surat rujukan bila menggunakan jaminan kesehatan.
                        </p>
                        <div class="space-y-2">
                            <a
                                href="https://wa.me/{{ $hospital['whatsapp'] }}?text={{ urlencode('Halo, saya ingin mendaftar konsultasi dengan '.$doctor['name']) }}"
                                target="_blank"
                                rel="noopener noreferrer"
                                class="flex h-11 w-full items-center justify-center rounded-lg bg-primary px-4 text-sm font-medium text-primary-foreground hover:bg-primary-hover ui-transition"
                            >
                                Daftar via WhatsApp
                            </a>
                            <a href="{{ route('registration.index') }}" class="flex h-11 w-full items-center justify-center rounded-lg border bg-surface px-4 text-sm font-medium text-foreground hover:bg-muted ui-transition">
                                Baca Alur Pendaftaran
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <section class="mx-auto max-w-7xl px-4 py-12 sm:px-6 lg:px-8">
        <div class="grid gap-10 lg:grid-cols-12">
            <div class="lg:col-span-7">
                <h2 class="font-display text-2xl font-medium text-foreground">Jadwal Praktik</h2>
                <p class="mt-1 text-xs text-muted-foreground">Jadwal dapat berubah sewaktu-waktu. Hubungi pendaftaran untuk informasi terbaru.</p>

                <div class="mt-5 overflow-hidden rounded-xl border bg-surface">
                    <table class="w-full text-left text-sm">
                        <thead class="border-b bg-background text-xs text-muted-foreground">
                            <tr>
                                <th class="px-5 py-3 font-medium">Hari</th>
                                <th class="px-5 py-3 font-medium">Jam Praktik</th>
                                <th class="px-5 py-3 font-medium">Ruang Poliklinik</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y">
                            @forelse ($doctor['schedules'] as $slot)
                                @php $isTodaySlot = mb_strtolower((string) ($slot['day'] ?? '')) === mb_strtolower($hospital['today']); @endphp
                                <tr class="{{ $isTodaySlot ? 'bg-positive-soft/60' : '' }}">
                                    <td class="px-5 py-3.5 font-medium text-foreground">
                                        <span class="inline-flex items-center gap-2">
                                            @if ($isTodaySlot)
                                                <span class="h-2 w-2 rounded-full bg-positive" aria-hidden="true"></span>
                                            @endif
                                            <span>{{ $slot['day'] ?? '-' }}</span>
                                            @if ($isTodaySlot)
                                                <span class="text-xs font-medium text-positive">(Hari ini)</span>
                                            @endif
                                        </span>
                                    </td>
                                    <td class="px-5 py-3.5 font-mono text-foreground tabular-nums">
                                        {{ $slot['start'] ?? '' }}–{{ $slot['end'] ?? '' }}
                                    </td>
                                    <td class="px-5 py-3.5 text-secondary-foreground">{{ $slot['room'] ?? '-' }}</td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="3" class="px-5 py-6 text-center text-sm text-muted-foreground">
                                        Hubungi loket pendaftaran untuk jadwal praktik terbaru.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>

            <div class="space-y-6 lg:col-span-5">
                <h2 class="font-display text-2xl font-medium text-foreground">Profil Klinis</h2>
                @if (!empty($doctor['content']))
                    @include('themes.default.partials.blocks', ['content' => $doctor['content']])
                @else
                    <p class="text-sm leading-relaxed text-secondary-foreground">{{ $doctor['excerpt'] }}</p>
                @endif
            </div>
        </div>
    </section>
@endsection
