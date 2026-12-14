<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>404 - {{ config('app.name') }}</title>
    @vite(['resources/css/app.css'])
</head>
<body class="min-h-screen bg-background text-foreground antialiased">
    <main class="mx-auto max-w-3xl px-4 py-16 sm:px-6">
        <p class="text-sm font-medium text-muted-foreground">404</p>
        <h1 class="mt-2 text-3xl font-semibold tracking-tight">Halaman tidak ditemukan</h1>
        <p class="mt-3 text-sm text-muted-foreground">Alamat yang Anda buka tidak tersedia.</p>
        <a href="/" class="mt-6 inline-flex rounded-md bg-primary px-4 py-2 text-sm font-medium text-primary-foreground">Kembali ke beranda</a>
    </main>
</body>
</html>
