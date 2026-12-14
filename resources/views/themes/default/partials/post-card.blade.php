@props(['posts'])

<div class="grid gap-6 md:grid-cols-2 lg:grid-cols-3">
    @forelse ($posts as $post)
        <article class="theme-card flex flex-col justify-between overflow-hidden rounded-xl border bg-surface hover:border-primary/40 ui-transition">
            @if (data_get($post->fields, 'image'))
                <img src="{{ asset('images/sakina-idaman/'.data_get($post->fields, 'image')) }}" alt="{{ $post->title }}" class="aspect-video w-full object-cover" loading="lazy" decoding="async">
            @endif
            <div class="flex flex-1 flex-col justify-between p-6">
                <div>
                    <div class="mb-3 flex flex-wrap items-center gap-2 text-xs text-muted-foreground">
                        <time datetime="{{ optional($post->published_at)->toDateString() }}" class="font-mono tabular-nums">
                            {{ optional($post->published_at)->format('d M Y') }}
                        </time>
                        @if ($post->relationLoaded('terms') && $post->terms->isNotEmpty())
                            <span aria-hidden="true">·</span>
                            <span class="font-medium text-accent-ink">{{ $post->terms->first()->name }}</span>
                        @endif
                    </div>
                    <h3 class="text-lg font-medium leading-snug tracking-tight text-foreground">
                        <a href="{{ route('blog.show', $post->slug) }}" class="hover:text-primary ui-transition">
                            {{ $post->title }}
                        </a>
                    </h3>
                    @if ($post->excerpt)
                        <p class="mt-2.5 text-sm leading-relaxed text-secondary-foreground line-clamp-3">
                            {{ $post->excerpt }}
                        </p>
                    @endif
                </div>
                <div class="mt-5 flex items-center justify-between border-t pt-4 text-xs text-muted-foreground">
                    <span>{{ $post->author?->name ?? 'Tim Medis' }}</span>
                    <a href="{{ route('blog.show', $post->slug) }}" class="inline-flex items-center gap-1.5 font-medium text-primary hover:text-primary-hover ui-transition">
                        <span>Baca artikel</span>
                        <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="M5 12h14M13 5l7 7-7 7"/>
                        </svg>
                    </a>
                </div>
            </div>
        </article>
    @empty
        <div class="col-span-full rounded-xl border bg-surface p-8 text-center">
            <p class="text-sm text-secondary-foreground">Belum ada artikel edukasi yang diterbitkan.</p>
            <a href="{{ route('services.index') }}" class="mt-3 inline-flex text-sm font-medium text-primary hover:underline">
                Lihat layanan medis kami
            </a>
        </div>
    @endforelse
</div>
