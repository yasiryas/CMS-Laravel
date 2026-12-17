@extends('install.layout', ['step' => 1, 'title' => 'Instalasi'])

@section('content')
    <p class="text-sm text-muted-foreground">
        Selamat datang. Sebelum mulai, pastikan server memenuhi persyaratan berikut.
    </p>

    <h2 class="mt-6 text-lg font-semibold">Persyaratan</h2>

    <div class="mt-3 divide-y rounded-md border">
        @foreach ($checks as $check)
            <div class="flex items-start justify-between gap-4 px-3 py-2 text-sm">
                <div>
                    <p class="font-medium">{{ $check['label'] }}</p>
                    <p class="text-xs text-muted-foreground">{{ $check['hint'] }}</p>
                </div>
                <span class="shrink-0 font-medium {{ $check['ok'] ? 'text-green-700' : 'text-red-700' }}">
                    {{ $check['ok'] ? 'OK' : 'Gagal' }}
                </span>
            </div>
        @endforeach
    </div>

    <form method="post" action="{{ route('install.requirements') }}" class="mt-6">
        @csrf
        <button
            type="submit"
            class="rounded-md bg-primary px-4 py-2 text-sm font-medium text-primary-foreground disabled:cursor-not-allowed disabled:opacity-50"
            @if (! $passes) disabled @endif
        >
            Lanjut
        </button>
    </form>
@endsection
