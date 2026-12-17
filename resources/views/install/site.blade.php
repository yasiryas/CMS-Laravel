@extends('install.layout', ['step' => 3, 'title' => 'Situs & Admin'])

@section('content')
    <h2 class="text-lg font-semibold">Situs & Admin</h2>
    <p class="mt-1 text-sm text-muted-foreground">Isi identitas situs dan buat akun administrator pertama.</p>

    <form method="post" action="{{ route('install.run') }}" class="mt-5 space-y-5">
        @csrf

        <div>
            <label class="mb-1 block text-sm font-medium" for="site_name">Nama situs</label>
            <input id="site_name" name="site_name" value="{{ old('site_name', $values['site_name']) }}" class="w-full rounded-md border px-3 py-2 text-sm" required>
        </div>

        <div>
            <label class="mb-1 block text-sm font-medium" for="tagline">Tagline</label>
            <input id="tagline" name="tagline" value="{{ old('tagline', $values['tagline']) }}" class="w-full rounded-md border px-3 py-2 text-sm">
        </div>

        <div class="grid gap-4 sm:grid-cols-2">
            <div>
                <label class="mb-1 block text-sm font-medium" for="site_url">URL situs</label>
                <input id="site_url" name="site_url" type="url" value="{{ old('site_url', $values['site_url']) }}" class="w-full rounded-md border px-3 py-2 text-sm" required>
                <p class="mt-1 text-xs text-muted-foreground">Diawali http:// atau https://, tanpa garis miring di akhir.</p>
            </div>
            <div>
                <label class="mb-1 block text-sm font-medium" for="timezone">Zona waktu</label>
                <select id="timezone" name="timezone" class="w-full rounded-md border px-3 py-2 text-sm" required>
                    @foreach ($timezones as $timezone)
                        <option value="{{ $timezone }}" @selected(old('timezone', $values['timezone']) === $timezone)>{{ $timezone }}</option>
                    @endforeach
                </select>
            </div>
        </div>

        <label class="flex items-start gap-2 rounded-md border px-3 py-2 text-sm">
            <input type="checkbox" name="demo_content" value="1" class="mt-0.5" @checked(old('demo_content'))>
            <span>
                Impor konten contoh
                <span class="block text-xs text-muted-foreground">Mengisi layanan, dokter, artikel, dan halaman contoh.</span>
            </span>
        </label>

        <div class="border-t pt-5">
            <h3 class="text-base font-semibold">Akun admin</h3>
            <div class="mt-3 grid gap-4 sm:grid-cols-2">
                <div>
                    <label class="mb-1 block text-sm font-medium" for="admin_name">Nama admin</label>
                    <input id="admin_name" name="admin_name" value="{{ old('admin_name', $values['admin_name']) }}" class="w-full rounded-md border px-3 py-2 text-sm" required>
                </div>
                <div>
                    <label class="mb-1 block text-sm font-medium" for="admin_email">Email admin</label>
                    <input id="admin_email" name="admin_email" type="email" value="{{ old('admin_email', $values['admin_email']) }}" class="w-full rounded-md border px-3 py-2 text-sm" required>
                </div>
                <div>
                    <label class="mb-1 block text-sm font-medium" for="password">Password</label>
                    <input id="password" name="password" type="password" class="w-full rounded-md border px-3 py-2 text-sm" autocomplete="new-password" required>
                </div>
                <div>
                    <label class="mb-1 block text-sm font-medium" for="password_confirmation">Konfirmasi password</label>
                    <input id="password_confirmation" name="password_confirmation" type="password" class="w-full rounded-md border px-3 py-2 text-sm" autocomplete="new-password" required>
                </div>
            </div>
        </div>

        <button type="submit" class="rounded-md bg-primary px-4 py-2 text-sm font-medium text-primary-foreground">
            Pasang sekarang
        </button>
    </form>
@endsection
