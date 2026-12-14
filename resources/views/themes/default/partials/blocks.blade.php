@props(['content'])

@php
    $blocks = data_get($content, 'content', []);
    $renderNodes = function (array $nodes): string {
        $html = '';
        foreach ($nodes as $node) {
            if (($node['type'] ?? '') === 'hardBreak') {
                $html .= '<br>';
                continue;
            }
            $text = e((string) ($node['text'] ?? ''));
            foreach (($node['marks'] ?? []) as $mark) {
                $markType = $mark['type'] ?? '';
                if ($markType === 'bold') {
                    $text = '<strong>'.$text.'</strong>';
                } elseif ($markType === 'italic') {
                    $text = '<em>'.$text.'</em>';
                } elseif ($markType === 'code') {
                    $text = '<code class="rounded bg-muted px-1.5 py-0.5 font-mono text-sm">'.$text.'</code>';
                } elseif ($markType === 'link') {
                    $href = (string) ($mark['attrs']['href'] ?? '#');
                    $safeHref = str_starts_with($href, 'http://') || str_starts_with($href, 'https://') || str_starts_with($href, '/') || str_starts_with($href, 'mailto:') || str_starts_with($href, 'tel:')
                        ? e($href)
                        : '#';
                    $text = '<a href="'.$safeHref.'" class="font-medium text-primary underline underline-offset-4 hover:text-primary-hover">'.$text.'</a>';
                }
            }
            $html .= $text;
        }
        return $html;
    };
@endphp

<div class="prose-clinical">
    @foreach ($blocks as $block)
        @php $type = $block['type'] ?? 'paragraph'; @endphp
        @if ($type === 'heading')
            @php $level = (int) ($block['attrs']['level'] ?? 2); @endphp
            @if ($level === 3)
                <h3>{!! $renderNodes($block['content'] ?? []) !!}</h3>
            @elseif ($level === 4)
                <h4>{!! $renderNodes($block['content'] ?? []) !!}</h4>
            @else
                <h2>{!! $renderNodes($block['content'] ?? []) !!}</h2>
            @endif
        @elseif ($type === 'bulletList')
            <ul>
                @foreach (($block['content'] ?? []) as $item)
                    <li>{!! $renderNodes(data_get($item, 'content.0.content', [])) !!}</li>
                @endforeach
            </ul>
        @elseif ($type === 'orderedList')
            <ol>
                @foreach (($block['content'] ?? []) as $item)
                    <li>{!! $renderNodes(data_get($item, 'content.0.content', [])) !!}</li>
                @endforeach
            </ol>
        @elseif ($type === 'blockquote')
            <blockquote>{!! $renderNodes(data_get($block, 'content.0.content', [])) !!}</blockquote>
        @elseif ($type === 'codeBlock')
            <pre><code>{{ collect($block['content'] ?? [])->pluck('text')->implode('') }}</code></pre>
        @elseif ($type === 'image')
            <figure class="my-6">
                <img
                    src="{{ $block['attrs']['src'] ?? '' }}"
                    alt="{{ $block['attrs']['alt'] ?? 'Ilustrasi artikel' }}"
                    loading="lazy"
                    class="w-full rounded-xl border bg-muted object-cover"
                />
                @if (!empty($block['attrs']['title']))
                    <figcaption class="mt-2 text-xs text-muted-foreground">{{ $block['attrs']['title'] }}</figcaption>
                @endif
            </figure>
        @elseif ($type === 'horizontalRule')
            <hr />
        @else
            @php $paragraphHtml = $renderNodes($block['content'] ?? []); @endphp
            @if (trim(strip_tags($paragraphHtml)) !== '')
                <p>{!! $paragraphHtml !!}</p>
            @endif
        @endif
    @endforeach
</div>
