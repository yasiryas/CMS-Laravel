@extends('themes.default.layouts.app')

@section('content')
    <section class="theme-hero border-b py-12">
        <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
            <nav aria-label="Breadcrumb" class="mb-4 flex items-center gap-2 text-xs text-muted-foreground">
                <a href="{{ route('home') }}" class="hover:text-foreground">Beranda</a>
                <span aria-hidden="true">/</span>
                <span class="text-foreground">Tentang & Hubungi Kami</span>
            </nav>
            <h1 class="font-display text-3xl font-medium text-foreground sm:text-4xl">Tentang {{ $hospital['name'] }}</h1>
            <p class="mt-3 max-w-2xl text-base leading-relaxed text-secondary-foreground">
                {{ $hospital['tagline'] }}
            </p>
        </div>
    </section>

    <section class="mx-auto max-w-7xl px-4 py-12 sm:px-6 lg:px-8 space-y-12">
        <div class="grid gap-8 lg:grid-cols-12">
            <div class="space-y-6 lg:col-span-7">
                <div class="rounded-xl border bg-surface p-6 sm:p-8 space-y-4">
                    <h2 class="font-display text-2xl font-medium text-foreground">Sejarah & Komitmen Mutu</h2>
                    @foreach ($profile['history'] as $paragraph)
                        <p class="text-sm leading-relaxed text-secondary-foreground">{{ $paragraph }}</p>
                    @endforeach
                </div>

                <div class="grid gap-6 sm:grid-cols-2">
                    <div class="rounded-xl border bg-surface p-6">
                        <h3 class="text-base font-semibold text-foreground">Visi</h3>
                        <p class="mt-2 text-sm leading-relaxed text-secondary-foreground">
                            {{ $profile['vision'] }}
                        </p>
                    </div>
                    <div class="rounded-xl border bg-surface p-6">
                        <h3 class="text-base font-semibold text-foreground">Misi</h3>
                        <ul class="mt-2 space-y-1.5 text-sm text-secondary-foreground">
                            @foreach ($profile['mission'] as $mission)
                                <li>{{ $mission }}</li>
                            @endforeach
                            <li><strong>Motto:</strong> {{ $profile['motto'] }}</li>
                        </ul>
                    </div>
                </div>
            </div>

            <div class="space-y-4 lg:col-span-5">
                <div class="rounded-xl border bg-surface p-6 space-y-4">
                    <h2 class="text-lg font-semibold text-foreground">Lokasi & Saluran Resmi</h2>
                    <dl class="space-y-3 text-sm">
                        <div>
                            <dt class="text-xs text-muted-foreground">Alamat lengkap</dt>
                            <dd class="mt-0.5 text-foreground">{{ $hospital['address'] }}</dd>
                        </div>
                        <div class="border-t pt-3">
                            <dt class="text-xs text-muted-foreground">Jam operasional</dt>
                            <dd class="mt-0.5 text-foreground">{{ $hospital['hours'] }}</dd>
                        </div>
                        <div class="border-t pt-3">
                            <dt class="text-xs text-muted-foreground">Instalasi Gawat Darurat</dt>
                            <dd class="mt-0.5 font-medium text-emergency">Beroperasi 24 Jam</dd>
                        </div>
                        <div class="border-t pt-3">
                            <dt class="text-xs text-muted-foreground">Telepon Umum</dt>
                            <dd class="mt-0.5 font-mono font-medium text-foreground tabular-nums">
                                <a href="tel:{{ preg_replace('/[^0-9+]/', '', $hospital['phone']) }}" class="hover:text-primary">{{ $hospital['phone'] }}</a>
                                @if (!empty($hospital['phone_secondary']))
                                    <span> / </span>
                                    <a href="tel:{{ preg_replace('/[^0-9+]/', '', $hospital['phone_secondary']) }}" class="hover:text-primary">{{ $hospital['phone_secondary'] }}</a>
                                @endif
                            </dd>
                        </div>
                        <div class="border-t pt-3">
                            <dt class="text-xs text-muted-foreground">WhatsApp Pendaftaran</dt>
                            <dd class="mt-0.5">
                                <a href="https://wa.me/{{ $hospital['whatsapp'] }}" target="_blank" rel="noopener noreferrer" class="font-mono font-medium text-primary hover:underline tabular-nums">
                                    {{ $hospital['whatsapp_display'] }}
                                </a>
                            </dd>
                        </div>
                    </dl>
                </div>

                <div class="grid grid-cols-2 gap-4">
                    @foreach (array_slice($stats, 0, 2) as $stat)
                        <div class="rounded-xl border bg-surface p-5">
                            <p class="font-mono text-2xl font-medium text-foreground tabular-nums">{{ $stat['value'] }}</p>
                            <p class="mt-1 text-xs text-secondary-foreground">{{ $stat['label'] }}</p>
                        </div>
                    @endforeach
                </div>
            </div>
        </div>

        <div id="hubungi" class="theme-card scroll-mt-24 rounded-2xl border bg-surface p-6 sm:p-10">
            <div class="grid gap-8 lg:grid-cols-12">
                <div class="space-y-3 lg:col-span-5">
                    <h2 class="font-display text-2xl font-medium text-foreground">Formulir Kontak & Informasi</h2>
                    <p class="text-sm leading-relaxed text-secondary-foreground">
                        Sampaikan pertanyaan mengenai jadwal dokter, kelengkapan berkas penjaminan, kerja sama mitra, atau masukan peningkatan mutu layanan.
                    </p>
                    <p class="text-xs text-muted-foreground">
                        Data yang Anda kirim hanya digunakan oleh petugas layanan pasien untuk membalas pertanyaan Anda.
                    </p>
                </div>

                <div class="lg:col-span-7">
                    @if (session('contact_success'))
                        <div role="status" class="mb-6 rounded-xl border border-positive/30 bg-positive-soft px-4 py-3 text-sm text-positive">
                            {{ session('contact_success') }}
                        </div>
                    @endif

                    <form action="{{ route('contact.submit') }}" method="post" class="space-y-4">
                        @csrf
                        <div class="hidden" aria-hidden="true">
                            <label for="contact-website">Website</label>
                            <input id="contact-website" type="text" name="website" tabindex="-1" autocomplete="off">
                        </div>

                        <div class="grid gap-4 sm:grid-cols-2">
                            <div>
                                <label for="contact-name" class="mb-1.5 block text-sm font-medium text-foreground">Nama lengkap <span class="text-emergency">*</span></label>
                                <input
                                    id="contact-name"
                                    name="name"
                                    type="text"
                                    value="{{ old('name') }}"
                                    required
                                    autocomplete="name"
                                    aria-describedby="@error('name') contact-name-error @enderror"
                                    class="h-11 w-full rounded-lg border bg-background px-3.5 text-sm text-foreground"
                                />
                                @error('name')
                                    <p id="contact-name-error" class="mt-1 text-xs text-emergency">{{ $message }}</p>
                                @enderror
                            </div>

                            <div>
                                <label for="contact-phone" class="mb-1.5 block text-sm font-medium text-foreground">Nomor telepon / WhatsApp <span class="text-emergency">*</span></label>
                                <input
                                    id="contact-phone"
                                    name="phone"
                                    type="tel"
                                    value="{{ old('phone') }}"
                                    required
                                    autocomplete="tel"
                                    aria-describedby="@error('phone') contact-phone-error @enderror"
                                    class="h-11 w-full rounded-lg border bg-background px-3.5 text-sm text-foreground"
                                />
                                @error('phone')
                                    <p id="contact-phone-error" class="mt-1 text-xs text-emergency">{{ $message }}</p>
                                @enderror
                            </div>
                        </div>

                        <div class="grid gap-4 sm:grid-cols-2">
                            <div>
                                <label for="contact-email" class="mb-1.5 block text-sm font-medium text-foreground">Email</label>
                                <input
                                    id="contact-email"
                                    name="email"
                                    type="email"
                                    value="{{ old('email') }}"
                                    autocomplete="email"
                                    aria-describedby="@error('email') contact-email-error @enderror"
                                    class="h-11 w-full rounded-lg border bg-background px-3.5 text-sm text-foreground"
                                />
                                @error('email')
                                    <p id="contact-email-error" class="mt-1 text-xs text-emergency">{{ $message }}</p>
                                @enderror
                            </div>

                            <div>
                                <label id="contact-topic-label" for="contact-topic" class="mb-1.5 block text-sm font-medium text-foreground">Topik pesan <span class="text-emergency">*</span></label>
                                <div class="relative" data-select-dropdown-root>
                                    <select id="contact-topic" name="topic" required data-select-dropdown class="h-11 w-full appearance-none rounded-xl border bg-background px-3.5 pr-10 text-sm text-foreground shadow-sm outline-none transition-colors hover:border-primary/40 focus-visible:border-primary focus-visible:ring-2 focus-visible:ring-primary/20">
                                        <option value="pendaftaran" @selected(old('topic') === 'pendaftaran')>Informasi pendaftaran</option>
                                        <option value="jadwal-dokter" @selected(old('topic') === 'jadwal-dokter')>Jadwal dokter spesialis</option>
                                        <option value="layanan" @selected(old('topic') === 'layanan')>Layanan & penunjang medis</option>
                                        <option value="kritik-saran" @selected(old('topic') === 'kritik-saran')>Masukan & saran mutu</option>
                                        <option value="kerjasama" @selected(old('topic') === 'kerjasama')>Lamaran karir / kerja sama</option>
                                    </select>
                                    <svg data-select-fallback-caret class="pointer-events-none absolute right-3 top-1/2 h-4 w-4 -translate-y-1/2 text-muted-foreground" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                        <path d="m7 10 5 5 5-5"/>
                                    </svg>
                                </div>
                                @error('topic')
                                    <p class="mt-1 text-xs text-emergency">{{ $message }}</p>
                                @enderror
                            </div>
                        </div>

                        <div>
                            <label for="contact-message" class="mb-1.5 block text-sm font-medium text-foreground">Isi pesan <span class="text-emergency">*</span></label>
                            <textarea
                                id="contact-message"
                                name="message"
                                rows="4"
                                required
                                aria-describedby="@error('message') contact-message-error @enderror"
                                class="w-full rounded-lg border bg-background p-3.5 text-sm text-foreground"
                            >{{ old('message') }}</textarea>
                            @error('message')
                                <p id="contact-message-error" class="mt-1 text-xs text-emergency">{{ $message }}</p>
                            @enderror
                        </div>

                        <div>
                            <label class="flex items-start gap-2.5 text-xs leading-relaxed text-secondary-foreground">
                                <input type="checkbox" name="consent" value="1" @checked(old('consent')) required class="mt-0.5 h-4 w-4 rounded border text-primary" />
                                <span>Saya menyetujui data kontak di atas diproses untuk keperluan tindak lanjut pesan ini sesuai ketentuan perlindungan data pribadi.</span>
                            </label>
                            @error('consent')
                                <p class="mt-1 text-xs text-emergency">{{ $message }}</p>
                            @enderror
                        </div>

                        <button type="submit" class="inline-flex h-11 items-center rounded-lg bg-primary px-6 text-sm font-medium text-primary-foreground hover:bg-primary-hover ui-transition">
                            Kirim Pesan
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </section>
@endsection
