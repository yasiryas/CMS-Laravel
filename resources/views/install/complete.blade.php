@extends('install.layout', ['step' => 4, 'title' => 'Instalasi selesai'])

@section('content')
    <h2 class="text-lg font-semibold">Instalasi selesai</h2>
    <p class="mt-2 text-sm text-muted-foreground">
        <strong class="text-foreground">{{ $siteName }}</strong> berhasil terpasang. Installer sudah dikunci dan tidak dapat dijalankan ulang.
    </p>

    <div class="mt-6 flex flex-wrap gap-3">
        <a href="{{ route('login') }}" class="rounded-md bg-primary px-4 py-2 text-sm font-medium text-primary-foreground">
            Masuk ke dashboard
        </a>
        <a href="{{ route('home') }}" class="rounded-md border px-4 py-2 text-sm font-medium">
            Buka situs
        </a>
    </div>
@endsection
