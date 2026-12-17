<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $title ?? 'Instalasi' }} - {{ config('app.name') }}</title>
    @vite(['resources/css/app.css'])
</head>
<body class="min-h-screen bg-muted/40 text-foreground antialiased">
    <main class="mx-auto max-w-3xl px-4 py-10 sm:px-6">
        <div class="rounded-lg border bg-background p-6">
            <p class="text-sm font-medium text-muted-foreground">{{ config('app.name') }}</p>
            <h1 class="mt-1 text-2xl font-semibold tracking-tight">Instalasi</h1>

            <ol class="mt-5 flex flex-wrap gap-2 text-xs font-medium">
                @foreach ([1 => 'Persyaratan', 2 => 'Database', 3 => 'Situs & Admin', 4 => 'Selesai'] as $number => $label)
                    <li class="flex items-center gap-2 rounded-full border px-3 py-1 {{ ($step ?? 1) === $number ? 'border-primary bg-primary text-primary-foreground' : 'text-muted-foreground' }}">
                        <span>{{ $number }}.</span>
                        <span>{{ $label }}</span>
                    </li>
                @endforeach
            </ol>

            @if (session('status'))
                <div class="mt-4 rounded-md border border-green-200 bg-green-50 px-4 py-3 text-sm text-green-800">{{ session('status') }}</div>
            @endif

            @if ($errors->any())
                <div class="mt-4 rounded-md border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800">
                    <ul class="list-inside list-disc space-y-1">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <div class="mt-6">
                @yield('content')
            </div>
        </div>
    </main>
</body>
</html>
