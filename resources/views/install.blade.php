<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Install - {{ config('app.name') }}</title>
    @vite(['resources/css/app.css'])
</head>
<body class="min-h-screen bg-muted/40 text-foreground antialiased">
    <main class="mx-auto max-w-3xl px-4 py-10 sm:px-6">
        <div class="rounded-lg border bg-background p-6">
            <p class="text-sm font-medium text-muted-foreground">{{ config('app.name') }}</p>
            <h1 class="mt-2 text-2xl font-semibold tracking-tight">Instalasi</h1>
            <p class="mt-2 text-sm text-muted-foreground">Cek requirement, lalu buat akun admin pertama.</p>

            <div class="mt-6 grid gap-2 sm:grid-cols-2">
                @foreach ($checks as $name => $ok)
                    <div class="flex items-center justify-between rounded-md border px-3 py-2 text-sm">
                        <span>{{ $name }}</span>
                        <span class="{{ $ok ? 'text-green-700' : 'text-red-700' }}">{{ $ok ? 'OK' : 'Gagal' }}</span>
                    </div>
                @endforeach
            </div>

            @if ($errors->any())
                <div class="mt-4 rounded-md border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800">{{ $errors->first() }}</div>
            @endif

            <form method="post" action="{{ route('install.store') }}" class="mt-6 space-y-4">
                @csrf
                <div>
                    <label class="mb-1 block text-sm font-medium" for="site_name">Nama situs</label>
                    <input id="site_name" name="site_name" value="{{ old('site_name', config('app.name')) }}" class="w-full rounded-md border px-3 py-2 text-sm" required>
                </div>
                <div>
                    <label class="mb-1 block text-sm font-medium" for="name">Nama admin</label>
                    <input id="name" name="name" value="{{ old('name') }}" class="w-full rounded-md border px-3 py-2 text-sm" required>
                </div>
                <div>
                    <label class="mb-1 block text-sm font-medium" for="email">Email admin</label>
                    <input id="email" name="email" type="email" value="{{ old('email') }}" class="w-full rounded-md border px-3 py-2 text-sm" required>
                </div>
                <div>
                    <label class="mb-1 block text-sm font-medium" for="password">Password</label>
                    <input id="password" name="password" type="password" class="w-full rounded-md border px-3 py-2 text-sm" required>
                </div>
                <div>
                    <label class="mb-1 block text-sm font-medium" for="password_confirmation">Konfirmasi password</label>
                    <input id="password_confirmation" name="password_confirmation" type="password" class="w-full rounded-md border px-3 py-2 text-sm" required>
                </div>
                <button class="rounded-md bg-primary px-4 py-2 text-sm font-medium text-primary-foreground">Pasang</button>
            </form>
        </div>
    </main>
</body>
</html>
