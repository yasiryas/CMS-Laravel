<?php

declare(strict_types=1);

namespace App\Support;

use App\Models\Setting;

class SeoMeta
{
    /**
     * @var array<int, string>
     */
    public const SCHEMA_TYPES = [
        'WebPage',
        'Article',
        'BlogPosting',
        'NewsArticle',
        'CollectionPage',
        'MedicalWebPage',
        'AboutPage',
        'ContactPage',
        'FAQPage',
        'ItemList',
    ];

    /**
     * @param  array<string, mixed>  $organization
     * @param  array<string, mixed>  $page
     * @param  array<int, array{name: string, url?: string|null}>  $breadcrumbs
     * @param  array<int, array<string, mixed>>  $extraNodes
     * @return array<string, mixed>
     */
    public static function jsonLd(array $organization, array $page, array $breadcrumbs = [], array $extraNodes = []): array
    {
        $siteUrl = rtrim(url('/'), '/');
        $siteName = (string) ($page['siteName'] ?? $organization['name'] ?? config('app.name'));
        $organizationType = (string) Setting::getValue('seo_organization_type', 'MedicalOrganization');
        $organizationId = $siteUrl.'/#organization';
        $websiteId = $siteUrl.'/#website';
        $pageUrl = (string) ($page['url'] ?? $siteUrl);
        $schemaType = (string) ($page['schemaType'] ?? 'WebPage');
        if (! in_array($schemaType, self::SCHEMA_TYPES, true)) {
            $schemaType = 'WebPage';
        }
        $title = (string) ($page['title'] ?? $siteName);
        $description = (string) ($page['description'] ?? '');
        $image = (string) ($page['image'] ?? '');
        $tagline = (string) ($page['tagline'] ?? ($organization['tagline'] ?? ''));

        $graph = [];

        $organizationNode = array_filter([
            '@type' => $organizationType !== '' ? $organizationType : 'MedicalOrganization',
            '@id' => $organizationId,
            'name' => $siteName,
            'url' => $siteUrl.'/',
            'description' => $tagline,
            'telephone' => $organization['phone'] ?? null,
            'email' => $organization['email'] ?? null,
            'address' => ! empty($organization['address'])
                ? ['@type' => 'PostalAddress', 'streetAddress' => (string) $organization['address']]
                : null,
            'logo' => [
                '@type' => 'ImageObject',
                '@id' => $siteUrl.'/#logo',
                'url' => asset('images/sakina-idaman/logo-sakina.png'),
                'contentUrl' => asset('images/sakina-idaman/logo-sakina.png'),
            ],
            'sameAs' => self::socialProfiles() !== [] ? self::socialProfiles() : null,
        ], fn (mixed $value): bool => $value !== null && $value !== '' && $value !== []);

        $graph[] = $organizationNode;

        $websiteNode = array_filter([
            '@type' => 'WebSite',
            '@id' => $websiteId,
            'url' => $siteUrl.'/',
            'name' => $siteName,
            'description' => $tagline,
            'publisher' => ['@id' => $organizationId],
            'inLanguage' => app()->getLocale(),
            'potentialAction' => [
                '@type' => 'SearchAction',
                'target' => [
                    '@type' => 'EntryPoint',
                    'urlTemplate' => route('search').'?q={search_term_string}',
                ],
                'query-input' => 'required name=search_term_string',
            ],
        ], fn (mixed $value): bool => $value !== null && $value !== '' && $value !== []);

        $graph[] = $websiteNode;

        $webPage = array_filter([
            '@type' => $schemaType !== '' ? $schemaType : 'WebPage',
            '@id' => $pageUrl.'#webpage',
            'url' => $pageUrl,
            'name' => $title,
            'isPartOf' => ['@id' => $websiteId],
            'description' => $description,
            'inLanguage' => app()->getLocale(),
            'breadcrumb' => $breadcrumbs !== [] ? ['@id' => $siteUrl.'/#breadcrumb'] : null,
        ], fn (mixed $value): bool => $value !== null && $value !== '' && $value !== []);

        if (in_array($schemaType, ['Article', 'BlogPosting', 'NewsArticle'], true)) {
            $webPage['headline'] = $title;
            $webPage['publisher'] = ['@id' => $organizationId];

            if (! empty($page['datePublished'])) {
                $webPage['datePublished'] = (string) $page['datePublished'];
            }

            if (! empty($page['dateModified'])) {
                $webPage['dateModified'] = (string) $page['dateModified'];
            }

            if (! empty($page['authorName'])) {
                $webPage['author'] = [
                    '@type' => 'Person',
                    'name' => (string) $page['authorName'],
                ];
            }
        }

        if ($image !== '') {
            $webPage['image'] = ['@type' => 'ImageObject', 'url' => $image];
            $webPage['primaryImageOfPage'] = ['@type' => 'ImageObject', 'url' => $image];
        }

        $graph[] = $webPage;

        if ($extraNodes !== []) {
            $graph = array_merge($graph, $extraNodes);
        }

        if ($breadcrumbs !== []) {
            $items = [];
            $position = 1;

            foreach ($breadcrumbs as $crumb) {
                $items[] = array_filter([
                    '@type' => 'ListItem',
                    'position' => $position++,
                    'name' => (string) ($crumb['name'] ?? ''),
                    'item' => ! empty($crumb['url']) ? (string) $crumb['url'] : null,
                ], fn (mixed $value): bool => $value !== null && $value !== '');
            }

            $graph[] = [
                '@type' => 'BreadcrumbList',
                '@id' => $siteUrl.'/#breadcrumb',
                'itemListElement' => $items,
            ];
        }

        return [
            '@context' => 'https://schema.org',
            '@graph' => $graph,
        ];
    }

    /**
     * @return array<int, string>
     */
    public static function socialProfiles(): array
    {
        $raw = trim((string) Setting::getValue('seo_social_profiles', ''));

        if ($raw === '') {
            return [];
        }

        $parts = preg_split('/[\r\n,]+/', $raw) ?: [];

        return array_values(array_filter(
            array_map(static fn (string $value): string => trim($value), $parts),
            static fn (string $value): bool => $value !== '' && filter_var($value, FILTER_VALIDATE_URL) !== false,
        ));
    }

    /**
     * @param  array<string, mixed>  $advanced
     */
    public static function robots(bool $noindex, bool $nofollow = false, array $advanced = []): string
    {
        $parts = [$noindex ? 'noindex' : 'index', $nofollow ? 'nofollow' : 'follow'];

        foreach (['noarchive', 'nosnippet', 'noimageindex'] as $directive) {
            if (! empty($advanced[$directive])) {
                $parts[] = $directive;
            }
        }

        return implode(',', $parts);
    }
}
