<?php

declare(strict_types=1);

namespace App\Rules;

use App\Models\ContentType;
use App\Support\ContentLayout;
use Closure;
use Illuminate\Contracts\Validation\DataAwareRule;
use Illuminate\Contracts\Validation\ValidationRule;

final class ValidEntryContent implements DataAwareRule, ValidationRule
{
    private array $data = [];

    /**
     * @param  array<string, mixed>  $data
     */
    public function setData(array $data): static
    {
        $this->data = $data;

        return $this;
    }

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if ($value === null) {
            return;
        }

        if (! is_array($value)) {
            $fail('Konten harus berupa dokumen atau layout builder.');

            return;
        }

        if (($value['type'] ?? null) === 'doc') {
            if (! $this->isDocument($value)) {
                $fail('Dokumen konten lama memiliki struktur yang tidak valid.');
            }

            return;
        }

        if (($value['type'] ?? null) !== 'section-builder') {
            $fail('Format konten tidak dikenali.');

            return;
        }

        if (($value['version'] ?? null) !== 1) {
            $fail('Versi layout konten tidak didukung.');

            return;
        }

        if (! $this->hasOnlyKeys($value, ['type', 'version', 'sections'])
            || ! is_array($value['sections'] ?? null)
            || ! array_is_list($value['sections'])
            || count($value['sections']) > 100) {
            $fail('Daftar section konten tidak valid.');

            return;
        }

        $isHomePage = $this->isHomePage();
        $seenIds = [];
        $seenHomeSections = [];

        foreach ($value['sections'] as $section) {
            if (! is_array($section)
                || ! $this->hasOnlyKeys($section, ['id', 'type', 'data'])
                || ! is_string($section['id'] ?? null)
                || ! preg_match('/\A[a-zA-Z0-9][a-zA-Z0-9_-]{0,63}\z/', $section['id'])
                || isset($seenIds[$section['id']])
                || ! is_string($section['type'] ?? null)
                || ! is_array($section['data'] ?? null)) {
                $fail('Section konten memiliki struktur yang tidak valid.');

                return;
            }

            $seenIds[$section['id']] = true;
            $sectionType = $section['type'];

            if (in_array($sectionType, ContentLayout::HOME_SECTION_TYPES, true)) {
                if (! $isHomePage) {
                    $fail('Section dinamis beranda hanya dapat digunakan pada halaman home.');

                    return;
                }

                if (isset($seenHomeSections[$sectionType])) {
                    $fail('Setiap section dinamis beranda hanya dapat digunakan satu kali.');

                    return;
                }

                $seenHomeSections[$sectionType] = true;
            }

            if (! $this->isValidSectionData($sectionType, $section['data'])) {
                $fail($this->sectionError($sectionType));

                return;
            }
        }
    }

    /**
     * @param  array<string, mixed>  $document
     */
    private function isDocument(array $document): bool
    {
        if (! $this->hasOnlyKeys($document, ['type', 'content'])
            || ! is_array($document['content'] ?? null)
            || ! array_is_list($document['content'])
            || count($document['content']) > 300) {
            return false;
        }

        foreach ($document['content'] as $node) {
            if (! $this->isDocumentNode($node, 0)) {
                return false;
            }
        }

        return true;
    }

    private function isDocumentNode(mixed $node, int $depth): bool
    {
        $nodeTypes = [
            'paragraph', 'heading', 'text', 'hardBreak', 'bulletList', 'orderedList',
            'listItem', 'blockquote', 'codeBlock', 'image', 'horizontalRule',
        ];

        if (! is_array($node)
            || $depth > 8
            || ! is_string($node['type'] ?? null)
            || ! in_array($node['type'], $nodeTypes, true)) {
            return false;
        }

        if (isset($node['text']) && (! is_string($node['text']) || mb_strlen($node['text']) > 20000)) {
            return false;
        }

        if (isset($node['attrs']) && ! is_array($node['attrs'])) {
            return false;
        }

        if (($node['type'] ?? null) === 'image') {
            $attributes = $node['attrs'] ?? [];
            if (! is_array($attributes) || ! $this->isSafeImageUrl($attributes['src'] ?? null)) {
                return false;
            }
        }

        if (isset($node['marks'])) {
            if (! is_array($node['marks']) || ! array_is_list($node['marks'])) {
                return false;
            }

            foreach ($node['marks'] as $mark) {
                if (! is_array($mark)
                    || ! in_array($mark['type'] ?? null, ['bold', 'italic', 'underline', 'strike', 'code', 'link'], true)) {
                    return false;
                }

                if (($mark['type'] ?? null) === 'link'
                    && ! $this->isSafeLink($mark['attrs']['href'] ?? null)) {
                    return false;
                }
            }
        }

        if (isset($node['content'])) {
            if (! is_array($node['content']) || ! array_is_list($node['content']) || count($node['content']) > 300) {
                return false;
            }

            foreach ($node['content'] as $child) {
                if (! $this->isDocumentNode($child, $depth + 1)) {
                    return false;
                }
            }
        }

        return true;
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function isValidSectionData(string $type, array $data): bool
    {
        return match ($type) {
            'text' => $this->hasOnlyKeys($data, ['document'])
                && is_array($data['document'] ?? null)
                && $this->isDocument($data['document']),
            'image' => $this->hasOnlyKeys($data, ['src', 'alt', 'caption'])
                && $this->isSafeImageUrl($data['src'] ?? null)
                && $this->isString($data['alt'] ?? null, 500)
                && $this->isString($data['caption'] ?? null, 1000),
            'button' => $this->hasOnlyKeys($data, ['label', 'url'])
                && $this->isString($data['label'] ?? null, 120)
                && $this->isSafeLink($data['url'] ?? null),
            'columns' => $this->hasOnlyKeys($data, ['columns'])
                && is_array($data['columns'] ?? null)
                && array_is_list($data['columns'])
                && count($data['columns']) >= 2
                && count($data['columns']) <= 3
                && $this->areColumnsValid($data['columns']),
            'cta' => $this->hasOnlyKeys($data, ['title', 'text', 'button_label', 'button_url'])
                && $this->isString($data['title'] ?? null, 160)
                && $this->isString($data['text'] ?? null, 2000)
                && $this->isString($data['button_label'] ?? null, 120)
                && $this->isSafeLink($data['button_url'] ?? null),
            'list' => $this->hasOnlyKeys($data, ['title', 'variant', 'items'])
                && $this->isString($data['title'] ?? null, 160)
                && in_array($data['variant'] ?? null, ['bullets', 'steps'], true)
                && $this->areStringsValid($data['items'] ?? null, 30, 500),
            'quote' => $this->hasOnlyKeys($data, ['quote', 'attribution', 'role'])
                && $this->isString($data['quote'] ?? null, 2000)
                && $this->isString($data['attribution'] ?? null, 160)
                && $this->isString($data['role'] ?? null, 160),
            'gallery' => $this->hasOnlyKeys($data, ['images'])
                && $this->areImagesValid($data['images'] ?? null, 12),
            'stats' => $this->hasOnlyKeys($data, ['title', 'items'])
                && $this->isString($data['title'] ?? null, 160)
                && $this->areStatsValid($data['items'] ?? null),
            'video' => $this->hasOnlyKeys($data, ['url', 'title'])
                && $this->isString($data['title'] ?? null, 160)
                && ContentLayout::isSupportedVideoUrl($data['url'] ?? null),
            default => in_array($type, ContentLayout::HOME_SECTION_TYPES, true)
                && $this->hasOnlyKeys($data, ['heading', 'limit'])
                && (! array_key_exists('heading', $data) || $this->isString($data['heading'], 160))
                && (! array_key_exists('limit', $data) || (is_int($data['limit']) && $data['limit'] >= 1 && $data['limit'] <= 12)),
        };
    }

    /**
     * @param  array<int, mixed>  $columns
     */
    private function areColumnsValid(array $columns): bool
    {
        foreach ($columns as $column) {
            if (! is_array($column)
                || ! $this->hasOnlyKeys($column, ['title', 'text'])
                || ! $this->isString($column['title'] ?? null, 160)
                || ! $this->isString($column['text'] ?? null, 2000)) {
                return false;
            }
        }

        return true;
    }

    private function areStringsValid(mixed $items, int $limit, int $maxLength): bool
    {
        if (! is_array($items) || ! array_is_list($items) || count($items) < 1 || count($items) > $limit) {
            return false;
        }

        foreach ($items as $item) {
            if (! $this->isString($item, $maxLength)) {
                return false;
            }
        }

        return true;
    }

    private function areImagesValid(mixed $images, int $limit): bool
    {
        if (! is_array($images) || ! array_is_list($images) || count($images) < 1 || count($images) > $limit) {
            return false;
        }

        foreach ($images as $image) {
            if (! is_array($image)
                || ! $this->hasOnlyKeys($image, ['src', 'alt'])
                || ! $this->isSafeImageUrl($image['src'] ?? null)
                || ! $this->isString($image['alt'] ?? null, 500)) {
                return false;
            }
        }

        return true;
    }

    private function areStatsValid(mixed $items): bool
    {
        if (! is_array($items) || ! array_is_list($items) || count($items) < 1 || count($items) > 12) {
            return false;
        }

        foreach ($items as $item) {
            if (! is_array($item)
                || ! $this->hasOnlyKeys($item, ['value', 'label', 'note'])
                || ! $this->isString($item['value'] ?? null, 80)
                || ! $this->isString($item['label'] ?? null, 160)
                || ! $this->isString($item['note'] ?? null, 300)) {
                return false;
            }
        }

        return true;
    }

    private function isString(mixed $value, int $maxLength): bool
    {
        return is_string($value) && mb_strlen($value) <= $maxLength;
    }

    private function isSafeImageUrl(mixed $value): bool
    {
        if (! is_string($value) || $value === '' || str_starts_with($value, '//')) {
            return false;
        }

        if (str_starts_with($value, '/')) {
            return true;
        }

        return $this->hasHttpSchemeAndHost($value);
    }

    private function isSafeLink(mixed $value): bool
    {
        if (! is_string($value) || $value === '' || str_starts_with($value, '//')) {
            return false;
        }

        if (str_starts_with($value, '/') || str_starts_with($value, '#')) {
            return true;
        }

        if (preg_match('/\A(?:mailto|tel):[^\s]+\z/i', $value)) {
            return true;
        }

        return $this->hasHttpSchemeAndHost($value);
    }

    private function hasHttpSchemeAndHost(string $value): bool
    {
        $scheme = strtolower((string) parse_url($value, PHP_URL_SCHEME));
        $host = parse_url($value, PHP_URL_HOST);

        return in_array($scheme, ['http', 'https'], true)
            && is_string($host)
            && $host !== ''
            && filter_var($value, FILTER_VALIDATE_URL) !== false;
    }

    /**
     * @param  array<string, mixed>  $array
     * @param  array<int, string>  $keys
     */
    private function hasOnlyKeys(array $array, array $keys): bool
    {
        return array_diff(array_keys($array), $keys) === [];
    }

    private function isHomePage(): bool
    {
        $contentTypeId = filter_var($this->data['content_type_id'] ?? null, FILTER_VALIDATE_INT);

        return ($this->data['slug'] ?? null) === 'home'
            && $contentTypeId !== false
            && ContentType::query()->whereKey($contentTypeId)->where('handle', 'page')->exists();
    }

    private function sectionError(string $type): string
    {
        return match ($type) {
            'video' => 'URL video hanya boleh menggunakan tautan video YouTube atau Vimeo yang valid.',
            'columns' => 'Blok kolom harus memiliki dua atau tiga kolom tanpa blok bersarang.',
            default => 'Jenis blok atau nilai section konten tidak valid.',
        };
    }
}
