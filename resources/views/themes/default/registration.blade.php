@extends('themes.default.layouts.app')

@section('content')
    <section class="theme-hero border-b py-12">
        <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
            <nav aria-label="Breadcrumb" class="mb-4 flex items-center gap-2 text-xs text-muted-foreground">
                <a href="{{ route('home') }}" class="hover:text-foreground">Beranda</a>
                <span aria-hidden="true">/</span>
                <span class="text-foreground">Alur Pendaftaran</span>
            </nav>
            <h1 class="font-display text-3xl font-medium text-foreground sm:text-4xl">Alur Pendaftaran Pasien</h1>
            <p class="mt-3 max-w-2xl text-base text-secondary-foreground">
                Langkah persiapan sebelum berkunjung untuk layanan poliklinik rawat jalan maupun perawatan rawat inap.
            </p>
        </div>
    </section>

    <section class="mx-auto max-w-7xl px-4 py-12 sm:px-6 lg:px-8">
        <div class="grid gap-8 lg:grid-cols-2">
            @foreach ($flows as $flow)
                <div class="theme-card rounded-2xl border bg-surface p-6 sm:p-8">
                    <div class="flex items-baseline justify-between gap-2 border-b pb-4">
                        <h2 class="font-display text-2xl font-medium text-foreground">{{ $flow['type'] }}</h2>
                        <span class="font-mono text-xs text-muted-foreground">{{ $flow['code'] }}</span>
                    </div>
                    <p class="mt-3 text-sm leading-relaxed text-secondary-foreground">{{ $flow['summary'] }}</p>

                    <ol class="mt-6 space-y-5">
                        @foreach ($flow['steps'] as $idx => $step)
                            <li class="flex gap-4">
                                <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg bg-accent-soft font-mono text-xs font-semibold text-accent-ink tabular-nums">
                                    0{{ $idx + 1 }}
                                </span>
                                <div>
                                    <h3 class="text-base font-semibold text-foreground">{{ $step['title'] }}</h3>
                                    <p class="mt-1 text-sm leading-relaxed text-secondary-foreground">{{ $step['detail'] }}</p>
                                </div>
                            </li>
                        @endforeach
                    </ol>
                </div>
            @endforeach
        </div>

        <div class="mt-10 grid gap-6 lg:grid-cols-12">
            <div class="rounded-xl border bg-surface p-6 lg:col-span-7">
                <h2 class="text-lg font-semibold text-foreground">Dokumen yang Perlu Disiapkan</h2>
                <ul class="mt-4 grid gap-3 text-sm text-secondary-foreground sm:grid-cols-2">
                    <li class="flex items-start gap-2.5">
                        <span class="mt-2 h-1.5 w-1.5 shrink-0 rounded-full bg-primary" aria-hidden="true"></span>
                        <span>Kartu identitas asli (KTP / KIA / paspor)</span>
                    </li>
                    <li class="flex items-start gap-2.5">
                        <span class="mt-2 h-1.5 w-1.5 shrink-0 rounded-full bg-primary" aria-hidden="true"></span>
                        <span>Kartu peserta BPJS Kesehatan atau asuransi swasta</span>
                    </li>
                    <li class="flex items-start gap-2.5">
                        <span class="mt-2 h-1.5 w-1.5 shrink-0 rounded-full bg-primary" aria-hidden="true"></span>
                        <span>Surat rujukan aktif faskes tingkat pertama (khusus peserta BPJS)</span>
                    </li>
                    <li class="flex items-start gap-2.5">
                        <span class="mt-2 h-1.5 w-1.5 shrink-0 rounded-full bg-primary" aria-hidden="true"></span>
                        <span>Hasil pemeriksaan penunjang atau daftar obat rutin sebelumnya</span>
                    </li>
                </ul>
            </div>

            <div class="rounded-xl border bg-surface p-6 lg:col-span-5 flex flex-col justify-between">
                <div>
                    <h2 class="text-lg font-semibold text-foreground">Bantuan Pendaftaran Langsung</h2>
                    <p class="mt-2 text-sm text-secondary-foreground">
                        Untuk kondisi gawat darurat, langsung menuju IGD tanpa antrean loket rawat jalan.
                    </p>
                </div>
                <div class="mt-5 flex flex-wrap gap-3">
                    <a href="https://wa.me/{{ $hospital['whatsapp'] }}" target="_blank" rel="noopener noreferrer" class="inline-flex h-10 items-center rounded-lg bg-primary px-4 text-sm font-medium text-primary-foreground hover:bg-primary-hover ui-transition">
                        WhatsApp Pendaftaran
                    </a>
                    <a href="{{ route('doctors.index') }}" class="inline-flex h-10 items-center rounded-lg border bg-background px-4 text-sm font-medium text-foreground hover:bg-muted ui-transition">
                        Cek Jadwal Dokter
                    </a>
                </div>
            </div>
        </div>
    </section>
@endsection
