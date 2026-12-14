@foreach ($sections as $section)
    @php
        $sectionType = $section['type'];
        $sectionData = $section['data'];
        $homeHeading = $sectionData['heading'] ?? null;
        $itemLimit = $sectionData['limit'] ?? 6;
    @endphp

    @switch($sectionType)
        @case('text')
            <section data-builder-section="text" data-builder-section-id="{{ $section['id'] }}" class="mx-auto max-w-4xl px-4 py-8 sm:px-6 lg:px-8">
                @include('themes.default.partials.blocks', ['content' => $sectionData['document']])
            </section>
            @break

        @case('image')
            <section data-builder-section="image" data-builder-section-id="{{ $section['id'] }}" class="mx-auto max-w-5xl px-4 py-8 sm:px-6 lg:px-8">
                <figure>
                    <img src="{{ $sectionData['src'] }}" alt="{{ $sectionData['alt'] }}" class="aspect-video w-full rounded-xl border bg-muted object-cover" loading="lazy" decoding="async">
                    @if ($sectionData['caption'] !== '')
                        <figcaption class="mt-2 text-sm text-muted-foreground">{{ $sectionData['caption'] }}</figcaption>
                    @endif
                </figure>
            </section>
            @break

        @case('button')
            <section data-builder-section="button" data-builder-section-id="{{ $section['id'] }}" class="mx-auto max-w-7xl px-4 py-6 sm:px-6 lg:px-8">
                <a href="{{ $sectionData['url'] }}" class="inline-flex min-h-11 items-center rounded-lg bg-primary px-5 text-sm font-medium text-primary-foreground hover:bg-primary-hover ui-transition">
                    {{ $sectionData['label'] }}
                </a>
            </section>
            @break

        @case('columns')
            <section data-builder-section="columns" data-builder-section-id="{{ $section['id'] }}" class="mx-auto max-w-7xl px-4 py-8 sm:px-6 lg:px-8">
                <div class="grid gap-5 md:grid-cols-2 {{ count($sectionData['columns']) === 3 ? 'lg:grid-cols-3' : '' }}">
                    @foreach ($sectionData['columns'] as $column)
                        <article class="rounded-xl border bg-surface p-6">
                            <h2 class="text-lg font-medium text-foreground">{{ $column['title'] }}</h2>
                            <p class="mt-2 text-sm leading-relaxed text-secondary-foreground">{{ $column['text'] }}</p>
                        </article>
                    @endforeach
                </div>
            </section>
            @break

        @case('cta')
            <section data-builder-section="cta" data-builder-section-id="{{ $section['id'] }}" class="mx-auto max-w-7xl px-4 py-8 sm:px-6 lg:px-8">
                <div class="rounded-2xl border bg-surface p-7 sm:p-9">
                    <div class="max-w-3xl">
                        <h2 class="font-display text-2xl font-medium text-foreground sm:text-3xl">{{ $sectionData['title'] }}</h2>
                        <p class="mt-3 text-sm leading-relaxed text-secondary-foreground">{{ $sectionData['text'] }}</p>
                        <a href="{{ $sectionData['button_url'] }}" class="mt-5 inline-flex min-h-11 items-center rounded-lg bg-primary px-5 text-sm font-medium text-primary-foreground hover:bg-primary-hover ui-transition">
                            {{ $sectionData['button_label'] }}
                        </a>
                    </div>
                </div>
            </section>
            @break

        @case('list')
            <section data-builder-section="list" data-builder-section-id="{{ $section['id'] }}" class="mx-auto max-w-4xl px-4 py-8 sm:px-6 lg:px-8">
                <div class="rounded-xl border bg-surface p-6 sm:p-8">
                    <h2 class="font-display text-2xl font-medium text-foreground">{{ $sectionData['title'] }}</h2>
                    @if ($sectionData['variant'] === 'steps')
                        <ol class="mt-5 space-y-3">
                            @foreach ($sectionData['items'] as $item)
                                <li class="flex gap-3 text-sm leading-relaxed text-secondary-foreground">
                                    <span class="flex h-7 w-7 shrink-0 items-center justify-center rounded-md bg-accent-soft text-xs font-medium text-accent-ink" aria-hidden="true">{{ $loop->iteration }}</span>
                                    <span class="pt-1">{{ $item }}</span>
                                </li>
                            @endforeach
                        </ol>
                    @else
                        <ul class="mt-5 list-disc space-y-2 pl-5 text-sm leading-relaxed text-secondary-foreground">
                            @foreach ($sectionData['items'] as $item)
                                <li>{{ $item }}</li>
                            @endforeach
                        </ul>
                    @endif
                </div>
            </section>
            @break

        @case('quote')
            <section data-builder-section="quote" data-builder-section-id="{{ $section['id'] }}" class="mx-auto max-w-4xl px-4 py-8 sm:px-6 lg:px-8">
                <figure class="rounded-xl border bg-surface p-6 sm:p-8">
                    <blockquote class="text-lg leading-relaxed text-foreground">{{ $sectionData['quote'] }}</blockquote>
                    @if ($sectionData['attribution'] !== '' || $sectionData['role'] !== '')
                        <figcaption class="mt-5 border-t pt-4">
                            @if ($sectionData['attribution'] !== '')
                                <p class="text-sm font-medium text-foreground">{{ $sectionData['attribution'] }}</p>
                            @endif
                            @if ($sectionData['role'] !== '')
                                <p class="mt-1 text-xs text-muted-foreground">{{ $sectionData['role'] }}</p>
                            @endif
                        </figcaption>
                    @endif
                </figure>
            </section>
            @break

        @case('gallery')
            <section data-builder-section="gallery" data-builder-section-id="{{ $section['id'] }}" class="mx-auto max-w-7xl px-4 py-8 sm:px-6 lg:px-8">
                <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                    @foreach ($sectionData['images'] as $image)
                        <figure>
                            <img src="{{ $image['src'] }}" alt="{{ $image['alt'] }}" class="aspect-[4/3] w-full rounded-xl border object-cover" loading="lazy" decoding="async">
                            @if ($image['alt'] !== '')
                                <figcaption class="mt-2 text-sm text-muted-foreground">{{ $image['alt'] }}</figcaption>
                            @endif
                        </figure>
                    @endforeach
                </div>
            </section>
            @break

        @case('stats')
            <section data-builder-section="stats" data-builder-section-id="{{ $section['id'] }}" class="mx-auto max-w-7xl px-4 py-8 sm:px-6 lg:px-8">
                @if ($sectionData['title'] !== '')
                    <h2 class="mb-5 font-display text-2xl font-medium text-foreground">{{ $sectionData['title'] }}</h2>
                @endif
                <div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
                    @foreach ($sectionData['items'] as $item)
                        <div class="rounded-xl border bg-surface p-5">
                            <p class="font-mono text-2xl font-medium tabular-nums text-foreground">{{ $item['value'] }}</p>
                            <p class="mt-2 text-sm font-medium text-foreground">{{ $item['label'] }}</p>
                            @if ($item['note'] !== '')
                                <p class="mt-1 text-xs text-muted-foreground">{{ $item['note'] }}</p>
                            @endif
                        </div>
                    @endforeach
                </div>
            </section>
            @break

        @case('video')
            <section data-builder-section="video" data-builder-section-id="{{ $section['id'] }}" class="mx-auto max-w-5xl px-4 py-8 sm:px-6 lg:px-8">
                <figure>
                    <div class="aspect-video overflow-hidden rounded-xl border bg-foreground">
                        <iframe
                            src="{{ \App\Support\ContentLayout::videoEmbedUrl($sectionData['url']) }}"
                            title="{{ $sectionData['title'] }}"
                            class="h-full w-full"
                            loading="lazy"
                            referrerpolicy="strict-origin-when-cross-origin"
                            allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture; web-share"
                            allowfullscreen
                        ></iframe>
                    </div>
                    @if ($sectionData['title'] !== '')
                        <figcaption class="mt-2 text-sm text-muted-foreground">{{ $sectionData['title'] }}</figcaption>
                    @endif
                </figure>
            </section>
            @break

        @case('home_hero')
            <section data-builder-section="home_hero" data-builder-section-id="{{ $section['id'] }}" class="theme-hero mx-4 mt-0 overflow-hidden border sm:mx-6 lg:mx-auto lg:max-w-7xl">
                <div class="mx-auto grid max-w-7xl items-center gap-8 px-4 py-10 sm:px-6 lg:grid-cols-2 lg:px-8 lg:py-16">
                    <div class="space-y-5">
                        <p class="text-sm font-medium text-accent-ink">{{ $hospital['tagline'] }}</p>
                        <h1 class="font-display text-4xl font-semibold leading-tight text-foreground sm:text-5xl">{{ $page?->title ?? $hospital['name'] }}</h1>
                        <p class="max-w-xl text-base leading-relaxed text-secondary-foreground">{{ $page?->excerpt ?? $hospital['tagline'] }}</p>
                        <div class="flex flex-wrap gap-3">
                            <a href="{{ route('doctors.index') }}" class="inline-flex min-h-11 items-center rounded-lg bg-primary px-5 text-sm font-medium text-primary-foreground hover:bg-primary-hover ui-transition">Cari Dokter</a>
                            <a href="{{ route('registration.index') }}" class="inline-flex min-h-11 items-center rounded-lg border bg-surface px-5 text-sm font-medium text-foreground hover:bg-muted ui-transition">Alur Pendaftaran</a>
                        </div>
                    </div>
                    <div class="overflow-hidden rounded-xl border bg-surface">
                        <form action="{{ route('doctors.index') }}" method="get" class="space-y-3 p-5">
                            <label for="builder-doctor-q" class="block text-sm font-medium text-foreground">Cari dokter spesialis</label>
                            <input id="builder-doctor-q" name="q" type="search" placeholder="Nama dokter atau spesialisasi" class="h-11 w-full rounded-lg border bg-background px-3 text-sm">
                            <div>
                                <label id="builder-doctor-specialty-label" for="builder-doctor-specialty" class="mb-1 block text-xs font-medium text-secondary-foreground">Spesialisasi</label>
                                <select id="builder-doctor-specialty" name="spesialisasi" data-select-dropdown aria-labelledby="builder-doctor-specialty-label" class="h-11 w-full rounded-lg border bg-background px-3 text-sm">
                                    <option value="">Semua spesialisasi</option>
                                    @foreach ($specialties as $specialty)
                                        <option value="{{ $specialty }}">{{ $specialty }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <button type="submit" class="inline-flex min-h-11 w-full items-center justify-center rounded-lg bg-primary px-4 text-sm font-medium text-primary-foreground hover:bg-primary-hover ui-transition">Cari Dokter</button>
                        </form>
                    </div>
                </div>
            </section>
            @break

        @case('home_stats')
            <section data-builder-section="home_stats" data-builder-section-id="{{ $section['id'] }}" class="theme-band mx-auto max-w-7xl px-4 py-10 sm:px-6 lg:px-8">
                @if ($homeHeading)
                    <h2 class="mb-5 font-display text-2xl font-medium text-foreground">{{ $homeHeading }}</h2>
                @endif
                <div class="grid gap-5 lg:grid-cols-12">
                    <div class="rounded-xl border bg-surface p-5 lg:col-span-4">
                        <p class="text-xs font-medium text-emergency">IGD 24 Jam</p>
                        <p class="mt-2 text-sm text-secondary-foreground">{{ $hospital['emergency_phone'] ?: 'Layanan gawat darurat tersedia sepanjang hari.' }}</p>
                        <a href="{{ route('about.index') }}#hubungi" class="mt-4 inline-flex min-h-10 items-center text-sm font-medium text-primary hover:underline">Informasi kontak</a>
                    </div>
                    <div class="grid overflow-hidden rounded-xl border bg-surface sm:grid-cols-2 lg:col-span-8 lg:grid-cols-3">
                        @foreach (array_slice($stats, 0, $itemLimit) as $stat)
                            <div class="border-b p-5 last:border-b-0 sm:border-r">
                                <p class="font-mono text-2xl font-medium tabular-nums text-foreground">{{ $stat['value'] }}</p>
                                <p class="mt-2 text-sm font-medium text-foreground">{{ $stat['label'] }}</p>
                                <p class="mt-1 text-xs text-muted-foreground">{{ $stat['note'] }}</p>
                            </div>
                        @endforeach
                    </div>
                </div>
            </section>
            @break

        @case('home_services')
            <section data-builder-section="home_services" data-builder-section-id="{{ $section['id'] }}" class="mx-auto max-w-7xl px-4 py-10 sm:px-6 lg:px-8">
                <div class="mb-6 flex flex-wrap items-end justify-between gap-3">
                    <h2 class="font-display text-2xl font-medium text-foreground sm:text-3xl">{{ $homeHeading ?: 'Layanan Medis & Poliklinik' }}</h2>
                    <a href="{{ route('services.index') }}" class="inline-flex min-h-10 items-center text-sm font-medium text-primary hover:underline">Semua layanan</a>
                </div>
                <div class="grid gap-5 md:grid-cols-2 lg:grid-cols-3">
                    @foreach ($services->take($itemLimit) as $service)
                        <article class="overflow-hidden rounded-xl border bg-surface">
                            @if (! empty($service['image']))
                                <img src="{{ asset('images/sakina-idaman/'.$service['image']) }}" alt="{{ $service['title'] }}" class="aspect-video w-full object-cover" loading="lazy" decoding="async">
                            @endif
                            <div class="p-5">
                                <p class="text-xs font-medium text-accent-ink">{{ $service['category'] }}</p>
                                <h3 class="mt-2 text-base font-medium text-foreground"><a href="{{ route('services.show', $service['slug']) }}" class="hover:text-primary">{{ $service['title'] }}</a></h3>
                                <p class="mt-2 text-sm leading-relaxed text-secondary-foreground">{{ $service['excerpt'] }}</p>
                            </div>
                        </article>
                    @endforeach
                </div>
            </section>
            @break

        @case('home_doctors')
            <section data-builder-section="home_doctors" data-builder-section-id="{{ $section['id'] }}" class="border-y bg-surface py-10">
                <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
                    <div class="mb-6 flex flex-wrap items-end justify-between gap-3">
                        <h2 class="font-display text-2xl font-medium text-foreground sm:text-3xl">{{ $homeHeading ?: 'Tim Dokter Spesialis' }}</h2>
                        <a href="{{ route('doctors.index') }}" class="inline-flex min-h-10 items-center text-sm font-medium text-primary hover:underline">Cari seluruh dokter</a>
                    </div>
                    <div class="grid gap-5 md:grid-cols-2 lg:grid-cols-3">
                        @foreach ($doctors->take($itemLimit) as $doctor)
                            <article class="flex items-start gap-3 rounded-xl border bg-background p-5">
                                @if (! empty($doctor['image']))
                                    <img src="{{ asset('images/sakina-idaman/'.$doctor['image']) }}" alt="{{ $doctor['name'] }}" class="h-12 w-12 shrink-0 rounded-lg object-cover" loading="lazy" decoding="async">
                                @endif
                                <div class="min-w-0">
                                    <h3 class="text-sm font-medium text-foreground"><a href="{{ route('doctors.show', $doctor['slug']) }}" class="hover:text-primary">{{ $doctor['name'] }}</a></h3>
                                    <p class="mt-1 text-xs font-medium text-accent-ink">{{ $doctor['specialty'] }}</p>
                                    <p class="mt-2 line-clamp-2 text-xs leading-relaxed text-secondary-foreground">{{ $doctor['excerpt'] }}</p>
                                </div>
                            </article>
                        @endforeach
                    </div>
                </div>
            </section>
            @break

        @case('home_registration')
            <section data-builder-section="home_registration" data-builder-section-id="{{ $section['id'] }}" class="mx-auto max-w-7xl px-4 py-10 sm:px-6 lg:px-8">
                <div class="mb-6 flex flex-wrap items-end justify-between gap-3">
                    <h2 class="font-display text-2xl font-medium text-foreground sm:text-3xl">{{ $homeHeading ?: 'Alur Pendaftaran Pasien' }}</h2>
                    <a href="{{ route('registration.index') }}" class="inline-flex min-h-10 items-center text-sm font-medium text-primary hover:underline">Panduan lengkap</a>
                </div>
                <div class="grid gap-5 lg:grid-cols-2">
                    @foreach ($registrationFlows as $flow)
                        <article class="rounded-xl border bg-surface p-5">
                            <h3 class="text-base font-medium text-foreground">{{ $flow['type'] }}</h3>
                            <p class="mt-2 text-sm text-secondary-foreground">{{ $flow['summary'] }}</p>
                            <ol class="mt-4 space-y-3">
                                @foreach (array_slice($flow['steps'], 0, $itemLimit) as $step)
                                    <li class="flex gap-3">
                                        <span class="flex h-6 w-6 shrink-0 items-center justify-center rounded-md bg-accent-soft text-xs font-medium text-accent-ink" aria-hidden="true">{{ $loop->iteration }}</span>
                                        <span class="text-sm leading-relaxed text-secondary-foreground"><strong class="font-medium text-foreground">{{ $step['title'] }}</strong><br>{{ $step['detail'] }}</span>
                                    </li>
                                @endforeach
                            </ol>
                        </article>
                    @endforeach
                </div>
            </section>
            @break

        @case('home_posts')
            <section data-builder-section="home_posts" data-builder-section-id="{{ $section['id'] }}" class="mx-auto max-w-7xl px-4 py-10 sm:px-6 lg:px-8">
                <div class="mb-6 flex flex-wrap items-end justify-between gap-3">
                    <h2 class="font-display text-2xl font-medium text-foreground sm:text-3xl">{{ $homeHeading ?: 'Informasi & Edukasi Kesehatan' }}</h2>
                    <a href="{{ route('blog.index') }}" class="inline-flex min-h-10 items-center text-sm font-medium text-primary hover:underline">Semua artikel</a>
                </div>
                @include('themes.default.partials.post-card', ['posts' => $posts->take($itemLimit)])
            </section>
            @break

        @case('home_testimonials')
            @if ($testimonials->isNotEmpty())
                <section data-builder-section="home_testimonials" data-builder-section-id="{{ $section['id'] }}" class="mx-auto max-w-7xl px-4 py-10 sm:px-6 lg:px-8">
                    <h2 class="mb-6 font-display text-2xl font-medium text-foreground sm:text-3xl">{{ $homeHeading ?: 'Pengalaman Pasien' }}</h2>
                    <div class="grid gap-5 md:grid-cols-3">
                        @foreach ($testimonials->take($itemLimit) as $item)
                            <figure class="rounded-xl border bg-surface p-5">
                                <blockquote class="text-sm leading-relaxed text-secondary-foreground">{{ $item['quote'] }}</blockquote>
                                <figcaption class="mt-4 border-t pt-3">
                                    <p class="text-sm font-medium text-foreground">{{ $item['patient_label'] }}</p>
                                    <p class="mt-1 text-xs text-muted-foreground">{{ $item['service_name'] }}</p>
                                </figcaption>
                            </figure>
                        @endforeach
                    </div>
                </section>
            @endif
            @break

        @case('home_cta')
            <section data-builder-section="home_cta" data-builder-section-id="{{ $section['id'] }}" class="mx-auto max-w-7xl px-4 py-8 sm:px-6 lg:px-8">
                <div class="rounded-2xl border bg-surface p-7 sm:p-9">
                    <div class="grid gap-5 sm:grid-cols-[minmax(0,1fr)_auto] sm:items-center">
                        <div>
                            <h2 class="font-display text-2xl font-medium text-foreground">{{ $homeHeading ?: 'Butuh informasi jadwal atau bantuan pendaftaran?' }}</h2>
                            <p class="mt-2 max-w-2xl text-sm leading-relaxed text-secondary-foreground">Hubungi tim informasi pasien melalui WhatsApp pendaftaran atau formulir kontak.</p>
                        </div>
                        <div class="flex flex-wrap gap-3">
                            <a href="https://wa.me/{{ $hospital['whatsapp'] }}" target="_blank" rel="noopener noreferrer" class="inline-flex min-h-11 items-center rounded-lg bg-primary px-5 text-sm font-medium text-primary-foreground hover:bg-primary-hover ui-transition">WhatsApp Pendaftaran</a>
                            <a href="{{ route('about.index') }}#hubungi" class="inline-flex min-h-11 items-center rounded-lg border px-5 text-sm font-medium text-foreground hover:bg-muted ui-transition">Formulir Kontak</a>
                        </div>
                    </div>
                </div>
            </section>
            @break
    @endswitch
@endforeach
