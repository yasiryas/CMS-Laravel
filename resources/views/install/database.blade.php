@extends('install.layout', ['step' => 2, 'title' => 'Database'])

@section('content')
    <h2 class="text-lg font-semibold">Database</h2>
    <p class="mt-1 text-sm text-muted-foreground">
        Masukkan kredensial MySQL. Database harus sudah ada atau bisa dibuat dari halaman ini.
    </p>

    @if ($probe && ! $probe->connected && $probe->error)
        <div class="mt-4 rounded-md border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800">
            {{ $probe->error }}
        </div>
    @endif

    @if ($showDropConfirmation)
        <div class="mt-4 rounded-md border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-900">
            Database ini sudah berisi {{ $probe?->tableCount ?? 0 }} tabel tanpa user. Centang opsi di bawah jika tabel lama boleh dihapus.
        </div>
    @endif

    <form method="post" action="{{ route('install.database.store') }}" class="mt-5 space-y-4">
        @csrf

        <div class="grid gap-4 sm:grid-cols-2">
            <div>
                <label class="mb-1 block text-sm font-medium" for="host">Host</label>
                <input id="host" name="host" value="{{ old('host', $values['host']) }}" class="w-full rounded-md border px-3 py-2 text-sm" required>
            </div>
            <div>
                <label class="mb-1 block text-sm font-medium" for="port">Port</label>
                <input id="port" name="port" value="{{ old('port', $values['port']) }}" class="w-full rounded-md border px-3 py-2 text-sm" required>
            </div>
        </div>

        <div>
            <label class="mb-1 block text-sm font-medium" for="database">Nama database</label>
            <input id="database" name="database" value="{{ old('database', $values['database']) }}" class="w-full rounded-md border px-3 py-2 text-sm" required>
            <p class="mt-1 text-xs text-muted-foreground">Hanya huruf, angka, dan garis bawah.</p>
        </div>

        <div class="grid gap-4 sm:grid-cols-2">
            <div>
                <label class="mb-1 block text-sm font-medium" for="username">Username</label>
                <input id="username" name="username" value="{{ old('username', $values['username']) }}" class="w-full rounded-md border px-3 py-2 text-sm" required>
            </div>
            <div>
                <label class="mb-1 block text-sm font-medium" for="password">Password</label>
                <input id="password" name="password" type="password" value="" class="w-full rounded-md border px-3 py-2 text-sm" autocomplete="new-password">
            </div>
        </div>

        @if ($showDropConfirmation)
            <label class="flex items-start gap-2 rounded-md border px-3 py-2 text-sm">
                <input type="checkbox" name="drop_existing" value="1" class="mt-0.5" @checked(old('drop_existing'))>
                <span>Hapus tabel lama di database ini sebelum instalasi.</span>
            </label>
        @endif

        <button type="submit" class="rounded-md bg-primary px-4 py-2 text-sm font-medium text-primary-foreground">
            Tes koneksi & lanjut
        </button>
    </form>

    @if ($probe?->databaseMissing)
        <div class="mt-8 border-t pt-6">
            <h3 class="text-base font-semibold">Buat database</h3>
            <p class="mt-1 text-sm text-muted-foreground">
                Database belum ada. Buat sekarang dengan kredensial yang sama.
            </p>
            <form method="post" action="{{ route('install.database.create') }}" class="mt-4 space-y-4">
                @csrf
                <input type="hidden" name="host" value="{{ $values['host'] }}">
                <input type="hidden" name="port" value="{{ $values['port'] }}">
                <input type="hidden" name="database" value="{{ $values['database'] }}">
                <input type="hidden" name="username" value="{{ $values['username'] }}">
                <div>
                    <label class="mb-1 block text-sm font-medium" for="create_database_password">Password database</label>
                    <input id="create_database_password" name="password" type="password" value="" class="w-full rounded-md border px-3 py-2 text-sm" autocomplete="new-password">
                </div>
                <button type="submit" class="rounded-md border px-4 py-2 text-sm font-medium">
                    Buat database
                </button>
            </form>
        </div>
    @endif
@endsection
