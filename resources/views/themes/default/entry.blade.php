@extends('themes.default.layouts.app')

@php
    $isPost = ($entry->contentType?->handle ?? 'post') === 'post';
    $ogType = $isPost ? 'article' : 'website';
@endphp

@push('head')
@if ($isPost)
    @php
        $articleSchema = [
            '@context' => 'https://schema.org',
            '@type' => 'Article',
            'headline' => $entry->title,
            'description' => $metaDescription ?: $entry->excerpt,
            'datePublished' => optional($entry->published_at)->toIso8601String(),
            'dateModified' => optional($entry->updated_at)->toIso8601String(),
            'author' => [
                '@type' => 'Person',
                'name' => $entry->author?->name ?? 'Tim Medis',
            ],
            'publisher' => [
                '@type' => 'Organization',
                'name' => $hospital['name'],
            ],
        ];
    @endphp
    <script type="application/ld+json">{!! json_encode($articleSchema, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) !!}</script>
@endif
@endpush

@section('content')
    <article class="mx-auto max-w-4xl px-4 py-12 sm:px-6 lg:px-8">
        <nav aria-label="Breadcrumb" class="mb-6 flex items-center gap-2 text-xs text-muted-foreground">
            <a href="{{ route('home') }}" class="hover:text-foreground">Beranda</a>
            <span aria-hidden="true">/</span>
            @if ($isPost)
                <a href="{{ route('blog.index') }}" class="hover:text-foreground">Informasi</a>
                <span aria-hidden="true">/</span>
            @endif
            <span class="truncate text-foreground">{{ $entry->title }}</span>
        </nav>

        <header class="theme-hero mb-8 rounded-2xl border px-6 py-8 sm:px-8">
            <div class="mb-3 flex flex-wrap items-center gap-2 text-xs text-muted-foreground">
                @if ($entry->published_at)
                    <time datetime="{{ $entry->published_at->toDateString() }}" class="font-mono tabular-nums">
                        {{ $entry->published_at->format('d M Y') }}
                    </time>
                @endif
                @if ($entry->author?->name)
                    <span aria-hidden="true">·</span>
                    <span>{{ $entry->author->name }}</span>
                @endif
                @if ($entry->relationLoaded('terms') && $entry->terms->isNotEmpty())
                    <span aria-hidden="true">·</span>
                    <span class="font-medium text-accent-ink">{{ $entry->terms->pluck('name')->implode(', ') }}</span>
                @endif
            </div>

            <h1 class="font-display text-3xl font-medium leading-tight text-foreground sm:text-4xl">
                {{ $entry->title }}
            </h1>

            @if (data_get($entry->fields, 'image'))
                <img
                    src="{{ asset('images/sakina-idaman/'.data_get($entry->fields, 'image')) }}"
                    alt="{{ $entry->title }}"
                    class="mt-6 aspect-video w-full rounded-xl border object-cover"
                    fetchpriority="high"
                    decoding="async"
                >
            @endif

            @if ($entry->excerpt)
                <p class="mt-4 max-w-3xl text-lg leading-relaxed text-secondary-foreground">
                    {{ $entry->excerpt }}
                </p>
            @endif
        </header>

        @if ($contentLayout !== null)
            @include('themes.default.partials.section-builder', ['sections' => $contentLayout['sections']])
        @else
            @include('themes.default.partials.blocks', ['content' => $entry->content])
        @endif

        @if ($isPost)
            <aside class="mt-10 rounded-xl border bg-surface p-5 text-xs leading-relaxed text-secondary-foreground">
                <strong class="font-semibold text-foreground">Disclaimer Edukasi Kesehatan:</strong>
                Informasi pada artikel ini disusun untuk tujuan edukasi pasien dan tidak menggantikan pemeriksaan fisik, diagnosis, maupun resep dari dokter yang memeriksa Anda secara langsung.
            </aside>
        @endif

        <div class="mt-10 flex flex-wrap items-center justify-between gap-4 border-t pt-6">
            <a href="{{ $isPost ? route('blog.index') : route('home') }}" class="inline-flex items-center gap-2 text-sm font-medium text-primary hover:underline">
                <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <path d="M19 12H5M12 19l-7-7 7-7"/>
                </svg>
                <span>{{ $isPost ? 'Kembali ke daftar informasi' : 'Kembali ke beranda' }}</span>
            </a>
            <a href="{{ route('doctors.index') }}" class="inline-flex h-10 items-center rounded-lg bg-primary px-4 text-sm font-medium text-primary-foreground hover:bg-primary-hover ui-transition">
                Lihat Jadwal Dokter
            </a>
        </div>
    </article>
@endsection
