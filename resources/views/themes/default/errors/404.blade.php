@extends('themes.default.layouts.app')

@section('content')
    <section class="theme-hero mx-auto max-w-3xl rounded-2xl px-6 py-20 sm:px-10 lg:px-12">
        <p class="font-mono text-sm font-medium text-muted-foreground">404</p>
        <h1 class="mt-3 font-display text-3xl font-medium text-foreground sm:text-4xl">Halaman tidak ditemukan</h1>
        <p class="mt-3 text-base text-secondary-foreground">
            Alamat halaman yang Anda buka tidak tersedia atau telah dipindahkan.
        </p>
        <div class="mt-8 flex flex-wrap gap-3">
            <a href="{{ route('home') }}" class="inline-flex h-11 items-center rounded-lg bg-primary px-5 text-sm font-medium text-primary-foreground hover:bg-primary-hover ui-transition">
                Kembali ke Beranda
            </a>
            <a href="{{ route('doctors.index') }}" class="inline-flex h-11 items-center rounded-lg border bg-surface px-5 text-sm font-medium text-foreground hover:bg-muted ui-transition">
                Lihat Jadwal Dokter
            </a>
        </div>
    </section>
@endsection
