<?php

declare(strict_types=1);

namespace App\Support;

use InvalidArgumentException;

final class ContentLayout
{
    public const TYPE = 'section-builder';

    public const VERSION = 1;

    public const COMMON_SECTION_TYPES = [
        'text',
        'image',
        'button',
        'columns',
        'cta',
        'list',
        'quote',
        'gallery',
        'stats',
        'video',
    ];

    public const HOME_SECTION_TYPES = [
        'home_hero',
        'home_stats',
        'home_services',
        'home_doctors',
        'home_registration',
        'home_posts',
        'home_testimonials',
        'home_cta',
    ];

    /**
     * @return array{type: string, version: int, sections: array<int, array<string, mixed>>}
     */
    public static function empty(): array
    {
        return [
            'type' => self::TYPE,
            'version' => self::VERSION,
            'sections' => [],
        ];
    }

    /**
     * @return array{type: string, version: int, sections: array<int, array<string, mixed>>}
     */
    public static function defaultHomepage(): array
    {
        $types = [
            'home_hero',
            'home_stats',
            'home_services',
            'home_doctors',
            'home_registration',
            'home_posts',
            'home_testimonials',
            'home_cta',
        ];

        return [
            'type' => self::TYPE,
            'version' => self::VERSION,
            'sections' => array_map(
                static fn (string $type): array => [
                    'id' => $type,
                    'type' => $type,
                    'data' => [],
                ],
                $types,
            ),
        ];
    }

    /**
     * @return array{type: string, version: int, sections: array<int, array<string, mixed>>}
     */
    public static function homepage(mixed $content): array
    {
        if (self::isBuilderContent($content)) {
            return self::normalize($content, true);
        }

        $layout = self::defaultHomepage();
        $legacyLayout = self::normalize($content);

        if ($legacyLayout['sections'] !== []) {
            array_splice($layout['sections'], 1, 0, $legacyLayout['sections']);
        }

        return $layout;
    }

    public static function isBuilderContent(mixed $content): bool
    {
        return is_array($content) && ($content['type'] ?? null) === self::TYPE;
    }

    /**
     * Convert legacy Tiptap content into independent blocks without changing its nodes.
     *
     * @return array{type: string, version: int, sections: array<int, array<string, mixed>>}
     */
    public static function normalize(mixed $content, bool $isHomepage = false): array
    {
        if ($content === null || $content === []) {
            return self::empty();
        }

        if (! is_array($content)) {
            throw new InvalidArgumentException('Entry content must be an array.');
        }

        if (($content['type'] ?? null) === self::TYPE) {
            if (($content['version'] ?? null) !== self::VERSION
                || ! self::hasOnlyKeys($content, ['type', 'version', 'sections'])
                || ! is_array($content['sections'] ?? null)
                || ! array_is_list($content['sections'])) {
                throw new InvalidArgumentException('The stored section-builder version is not supported.');
            }

            $sectionIds = [];
            foreach ($content['sections'] as $section) {
                if (! is_array($section)
                    || ! self::hasOnlyKeys($section, ['id', 'type', 'data'])
                    || ! is_string($section['id'] ?? null)
                    || ! is_string($section['type'] ?? null)
                    || (! in_array($section['type'], self::COMMON_SECTION_TYPES, true)
                        && ! in_array($section['type'], self::HOME_SECTION_TYPES, true))
                    || (! $isHomepage && in_array($section['type'], self::HOME_SECTION_TYPES, true))
                    || ! is_array($section['data'] ?? null)
                    || isset($sectionIds[$section['id']])) {
                    throw new InvalidArgumentException('The stored section-builder contains an unsupported section.');
                }

                $sectionIds[$section['id']] = true;
            }

            return $content;
        }

        if (($content['type'] ?? null) !== 'doc'
            || ! is_array($content['content'] ?? null)
            || ! array_is_list($content['content'])) {
            throw new InvalidArgumentException('Entry content is neither a supported layout nor a Tiptap document.');
        }

        $sections = [];

        foreach (array_values($content['content']) as $index => $node) {
            if (! is_array($node)) {
                throw new InvalidArgumentException('Tiptap document nodes must be arrays.');
            }

            if (($node['type'] ?? null) === 'image') {
                $attributes = is_array($node['attrs'] ?? null) ? $node['attrs'] : [];
                $sections[] = [
                    'id' => 'legacy-'.$index,
                    'type' => 'image',
                    'data' => [
                        'src' => (string) ($attributes['src'] ?? ''),
                        'alt' => (string) ($attributes['alt'] ?? ''),
                        'caption' => (string) ($attributes['title'] ?? ''),
                    ],
                ];

                continue;
            }

            $sections[] = [
                'id' => 'legacy-'.$index,
                'type' => 'text',
                'data' => [
                    'document' => [
                        'type' => 'doc',
                        'content' => [$node],
                    ],
                ],
            ];
        }

        return [
            'type' => self::TYPE,
            'version' => self::VERSION,
            'sections' => $sections,
        ];
    }

    public static function isSupportedVideoUrl(mixed $url): bool
    {
        if (! is_string($url) || filter_var($url, FILTER_VALIDATE_URL) === false) {
            return false;
        }

        $host = strtolower((string) parse_url($url, PHP_URL_HOST));
        $path = (string) parse_url($url, PHP_URL_PATH);

        if (in_array($host, ['vimeo.com', 'www.vimeo.com', 'player.vimeo.com'], true)) {
            return preg_match('/\A\/(?:video\/)?[0-9]+\z/', $path) === 1;
        }

        if (! in_array($host, ['youtube.com', 'www.youtube.com', 'm.youtube.com', 'youtu.be', 'youtube-nocookie.com', 'www.youtube-nocookie.com'], true)) {
            return false;
        }

        if ($host === 'youtu.be') {
            return preg_match('/\A\/[a-zA-Z0-9_-]{6,20}\z/', $path) === 1;
        }

        if (preg_match('/\A\/(?:embed|shorts)\/[a-zA-Z0-9_-]{6,20}\z/', $path) === 1) {
            return true;
        }

        parse_str((string) parse_url($url, PHP_URL_QUERY), $query);

        return preg_match('/\A[a-zA-Z0-9_-]{6,20}\z/', (string) ($query['v'] ?? '')) === 1;
    }

    public static function videoEmbedUrl(string $url): string
    {
        if (! self::isSupportedVideoUrl($url)) {
            throw new InvalidArgumentException('The video URL is not supported.');
        }

        $host = strtolower((string) parse_url($url, PHP_URL_HOST));
        $path = (string) parse_url($url, PHP_URL_PATH);

        if (in_array($host, ['vimeo.com', 'www.vimeo.com', 'player.vimeo.com'], true)) {
            preg_match('/([0-9]+)\z/', $path, $matches);

            return 'https://player.vimeo.com/video/'.$matches[1];
        }

        if ($host === 'youtu.be') {
            $videoId = ltrim($path, '/');
        } elseif (preg_match('/\A\/(?:embed|shorts)\/([a-zA-Z0-9_-]{6,20})\z/', $path, $matches) === 1) {
            $videoId = $matches[1];
        } else {
            parse_str((string) parse_url($url, PHP_URL_QUERY), $query);
            $videoId = (string) ($query['v'] ?? '');
        }

        return 'https://www.youtube-nocookie.com/embed/'.$videoId;
    }

    /**
     * @param  array<string, mixed>  $array
     * @param  array<int, string>  $keys
     */
    private static function hasOnlyKeys(array $array, array $keys): bool
    {
        return array_diff(array_keys($array), $keys) === [];
    }
}
