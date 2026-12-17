<?php

declare(strict_types=1);

namespace App\Support;

use Illuminate\Support\Str;

class SeoAnalyzer
{
    /**
     * @var array<int, string>
     */
    private const TRANSITION_WORDS = [
        'namun', 'tetapi', 'tapi', 'oleh karena itu', 'karena itu', 'selain itu',
        'di samping itu', 'sebagai contoh', 'misalnya', 'sehingga', 'karena',
        'meskipun', 'walaupun', 'jika', 'apabila', 'dengan demikian', 'sebaliknya',
        'bahkan', 'lebih lanjut', 'pertama', 'kedua', 'selanjutnya', 'kemudian',
        'akhirnya', 'oleh sebab itu', 'maka', 'sedangkan', 'sementara itu',
    ];

    /**
     * @var array<int, string>
     */
    private const SKIP_TEXT_KEYS = [
        'url', 'href', 'link', 'links', 'src', 'image', 'images', 'image_url',
        'image_alt', 'og_image', 'twitter_image', 'icon', 'variant', 'style',
        'alignment', 'layout', 'size', 'position', 'target', 'type', 'id',
        'background', 'background_image', 'video', 'embed', 'button_url',
        'cta_url', 'link_url', 'slug', 'anchor', 'html', 'class',
    ];

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    public function analyze(array $data): array
    {
        $title = trim((string) ($data['title'] ?? ''));
        $slug = trim((string) ($data['slug'] ?? ''));
        $excerpt = trim((string) ($data['excerpt'] ?? ''));
        $content = $data['content'] ?? null;
        $focusKeyword = trim((string) ($data['focus_keyword'] ?? ''));
        $seoTitle = trim((string) ($data['meta_title'] ?? '')) ?: $title;
        $metaDescription = trim((string) ($data['meta_description'] ?? '')) ?: $excerpt;

        $blocks = $this->extractBlocks($content);
        $text = implode("\n\n", array_column($blocks, 'text'));
        $headings = array_values(array_filter($blocks, fn (array $block): bool => $block['type'] === 'heading'));
        $paragraphs = array_values(array_filter($blocks, fn (array $block): bool => $block['type'] === 'paragraph'));
        $links = $this->extractLinks($content);
        $images = $this->extractImages($content);

        $wordCount = $this->wordCount($text);
        $keyphrase = mb_strtolower($focusKeyword);
        $keyphraseSlug = Str::slug($focusKeyword);
        $keyphraseWordCount = max(1, $this->wordCount($keyphrase));
        $occurrences = $keyphrase !== '' ? mb_substr_count(mb_strtolower($text), $keyphrase) : 0;
        $density = $wordCount > 0 && $keyphrase !== ''
            ? round(($occurrences * $keyphraseWordCount / $wordCount) * 100, 1)
            : 0.0;

        $seoResults = [
            $this->keyphraseSetResult($keyphrase),
            $this->keyphraseInTitleResult($keyphrase, $seoTitle),
            $this->keyphraseInDescriptionResult($keyphrase, $metaDescription),
            $this->keyphraseInSlugResult($keyphrase, $keyphraseSlug, $slug),
            $this->keyphraseInIntroResult($keyphrase, $text, $paragraphs, $wordCount),
            $this->keyphraseInSubheadingsResult($keyphrase, $headings),
            $this->keyphraseDensityResult($keyphrase, $density, $occurrences),
            $this->titleLengthResult($seoTitle),
            $this->descriptionLengthResult($metaDescription),
            $this->contentLengthResult($wordCount),
            $this->imageAltResult($keyphrase, $images),
            $this->internalLinkResult($links),
        ];

        $sentences = $this->splitSentences($text);
        $readabilityResults = [
            $this->textPresenceResult($wordCount),
            $this->sentenceLengthResult($sentences),
            $this->paragraphLengthResult($paragraphs),
            $this->subheadingDistributionResult($wordCount, $headings),
            $this->transitionWordsResult($sentences),
            $this->consecutiveSentencesResult($sentences),
        ];

        return [
            'seo' => $this->summary($seoResults),
            'readability' => $this->summary($readabilityResults),
            'keyphrase_density' => $density,
            'keyphrase_count' => $occurrences,
            'word_count' => $wordCount,
            'seo_title_length' => mb_strlen($seoTitle),
            'meta_description_length' => mb_strlen($metaDescription),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function keyphraseSetResult(string $keyphrase): array
    {
        return $this->result(
            'keyphrase_set',
            'Kata kunci fokus',
            $keyphrase !== '' ? 'good' : 'bad',
            $keyphrase !== '' ? 'Kata kunci fokus sudah diatur.' : 'Kata kunci fokus belum diatur.',
        );
    }

    /**
     * @return array<string, mixed>
     */
    private function keyphraseInTitleResult(string $keyphrase, string $seoTitle): array
    {
        if ($keyphrase === '') {
            return $this->missingKeyphrase('keyphrase_in_title', 'Kata kunci fokus di judul SEO');
        }

        $isGood = $seoTitle !== '' && str_contains(mb_strtolower($seoTitle), $keyphrase);

        return $this->result(
            'keyphrase_in_title',
            'Kata kunci fokus di judul SEO',
            $isGood ? 'good' : 'bad',
            $isGood ? 'Kata kunci fokus muncul di judul SEO.' : 'Judul SEO belum memuat kata kunci fokus.',
        );
    }

    /**
     * @return array<string, mixed>
     */
    private function keyphraseInDescriptionResult(string $keyphrase, string $metaDescription): array
    {
        if ($keyphrase === '') {
            return $this->missingKeyphrase('keyphrase_in_description', 'Kata kunci fokus di deskripsi meta');
        }

        if ($metaDescription === '') {
            return $this->result('keyphrase_in_description', 'Kata kunci fokus di deskripsi meta', 'bad', 'Deskripsi meta belum diisi.');
        }

        $isGood = str_contains(mb_strtolower($metaDescription), $keyphrase);

        return $this->result(
            'keyphrase_in_description',
            'Kata kunci fokus di deskripsi meta',
            $isGood ? 'good' : 'bad',
            $isGood ? 'Kata kunci fokus muncul di deskripsi meta.' : 'Deskripsi meta belum memuat kata kunci fokus.',
        );
    }

    /**
     * @return array<string, mixed>
     */
    private function keyphraseInSlugResult(string $keyphrase, string $keyphraseSlug, string $slug): array
    {
        if ($keyphrase === '') {
            return $this->missingKeyphrase('keyphrase_in_slug', 'Kata kunci fokus di slug');
        }

        $isGood = $slug !== '' && $keyphraseSlug !== '' && str_contains(mb_strtolower($slug), $keyphraseSlug);

        return $this->result(
            'keyphrase_in_slug',
            'Kata kunci fokus di slug',
            $isGood ? 'good' : 'bad',
            $isGood ? 'Slug memuat kata kunci fokus.' : 'Slug belum memuat kata kunci fokus.',
        );
    }

    /**
     * @param  array<int, array{type: string, text: string}>  $paragraphs
     * @return array<string, mixed>
     */
    private function keyphraseInIntroResult(string $keyphrase, string $text, array $paragraphs, int $wordCount): array
    {
        if ($wordCount === 0) {
            return $this->result('keyphrase_in_intro', 'Kata kunci fokus di paragraf pembuka', 'bad', 'Konten masih kosong.');
        }

        if ($keyphrase === '') {
            return $this->missingKeyphrase('keyphrase_in_intro', 'Kata kunci fokus di paragraf pembuka');
        }

        $introSource = $paragraphs !== []
            ? (string) ($paragraphs[0]['text'] ?? '')
            : implode(' ', array_slice(preg_split('/\s+/u', $text, -1, PREG_SPLIT_NO_EMPTY) ?: [], 0, 100));
        $introSource = implode(' ', array_slice(preg_split('/\s+/u', $introSource, -1, PREG_SPLIT_NO_EMPTY) ?: [], 0, 100));
        $isGood = str_contains(mb_strtolower($introSource), $keyphrase);

        return $this->result(
            'keyphrase_in_intro',
            'Kata kunci fokus di paragraf pembuka',
            $isGood ? 'good' : 'bad',
            $isGood ? 'Kata kunci fokus muncul di paragraf pembuka.' : 'Sebutkan kata kunci fokus di paragraf pembuka.',
        );
    }

    /**
     * @param  array<int, array{type: string, text: string}>  $headings
     * @return array<string, mixed>
     */
    private function keyphraseInSubheadingsResult(string $keyphrase, array $headings): array
    {
        if ($headings === []) {
            return $this->result('keyphrase_in_subheadings', 'Kata kunci fokus di subjudul', 'bad', 'Belum ada subjudul (H2/H3) di konten.');
        }

        if ($keyphrase === '') {
            return $this->missingKeyphrase('keyphrase_in_subheadings', 'Kata kunci fokus di subjudul');
        }

        foreach ($headings as $heading) {
            if (str_contains(mb_strtolower($heading['text']), $keyphrase)) {
                return $this->result('keyphrase_in_subheadings', 'Kata kunci fokus di subjudul', 'good', 'Kata kunci fokus muncul di salah satu subjudul.');
            }
        }

        return $this->result('keyphrase_in_subheadings', 'Kata kunci fokus di subjudul', 'ok', 'Tambahkan kata kunci fokus pada minimal satu subjudul.');
    }

    /**
     * @return array<string, mixed>
     */
    private function keyphraseDensityResult(string $keyphrase, float $density, int $occurrences): array
    {
        if ($keyphrase === '') {
            return $this->missingKeyphrase('keyphrase_density', 'Kepadatan kata kunci fokus');
        }

        if ($occurrences === 0) {
            return $this->result('keyphrase_density', 'Kepadatan kata kunci fokus', 'bad', 'Kata kunci fokus belum muncul di konten.');
        }

        if ($density >= 0.5 && $density <= 3.0) {
            return $this->result('keyphrase_density', 'Kepadatan kata kunci fokus', 'good', "Kepadatan kata kunci fokus {$density}% (ideal 0,5–3%).");
        }

        $message = $density < 0.5
            ? "Kepadatan kata kunci fokus {$density}% terlalu rendah (ideal 0,5–3%)."
            : "Kepadatan kata kunci fokus {$density}% terlalu tinggi (ideal 0,5–3%).";

        return $this->result('keyphrase_density', 'Kepadatan kata kunci fokus', 'ok', $message);
    }

    /**
     * @return array<string, mixed>
     */
    private function titleLengthResult(string $seoTitle): array
    {
        $length = mb_strlen($seoTitle);

        if ($length === 0) {
            return $this->result('title_length', 'Panjang judul SEO', 'bad', 'Judul SEO belum diisi.');
        }

        if ($length >= 30 && $length <= 60) {
            return $this->result('title_length', 'Panjang judul SEO', 'good', "Panjang judul SEO {$length} karakter (ideal 30–60).");
        }

        if ($length > 70) {
            return $this->result('title_length', 'Panjang judul SEO', 'bad', "Panjang judul SEO {$length} karakter, terlalu panjang.");
        }

        return $this->result('title_length', 'Panjang judul SEO', 'ok', "Panjang judul SEO {$length} karakter (ideal 30–60).");
    }

    /**
     * @return array<string, mixed>
     */
    private function descriptionLengthResult(string $metaDescription): array
    {
        $length = mb_strlen($metaDescription);

        if ($length === 0) {
            return $this->result('description_length', 'Panjang deskripsi meta', 'bad', 'Deskripsi meta belum diisi.');
        }

        if ($length >= 120 && $length <= 156) {
            return $this->result('description_length', 'Panjang deskripsi meta', 'good', "Panjang deskripsi meta {$length} karakter (ideal 120–156).");
        }

        if ($length > 156) {
            return $this->result('description_length', 'Panjang deskripsi meta', 'bad', "Panjang deskripsi meta {$length} karakter, terlalu panjang.");
        }

        return $this->result('description_length', 'Panjang deskripsi meta', 'ok', "Panjang deskripsi meta {$length} karakter (ideal 120–156).");
    }

    /**
     * @return array<string, mixed>
     */
    private function contentLengthResult(int $wordCount): array
    {
        if ($wordCount >= 300) {
            return $this->result('content_length', 'Panjang konten', 'good', "Konten berisi {$wordCount} kata.");
        }

        if ($wordCount >= 150) {
            return $this->result('content_length', 'Panjang konten', 'ok', "Konten berisi {$wordCount} kata; tambahkan hingga minimal 300 kata.");
        }

        return $this->result('content_length', 'Panjang konten', 'bad', "Konten hanya {$wordCount} kata; minimal disarankan 300 kata.");
    }

    /**
     * @param  array<int, array{src: string, alt: string}>  $images
     * @return array<string, mixed>
     */
    private function imageAltResult(string $keyphrase, array $images): array
    {
        if ($images === []) {
            return $this->result('image_alt', 'Kata kunci fokus di ALT gambar', 'ok', 'Belum ada gambar di konten. Tambahkan gambar dengan teks ALT.');
        }

        $missingAlt = array_filter($images, fn (array $image): bool => trim($image['alt']) === '');
        if ($missingAlt !== []) {
            return $this->result('image_alt', 'Kata kunci fokus di ALT gambar', 'bad', 'Masih ada gambar tanpa teks ALT.');
        }

        if ($keyphrase === '') {
            return $this->missingKeyphrase('image_alt', 'Kata kunci fokus di ALT gambar');
        }

        foreach ($images as $image) {
            if (str_contains(mb_strtolower($image['alt']), $keyphrase)) {
                return $this->result('image_alt', 'Kata kunci fokus di ALT gambar', 'good', 'Teks ALT gambar memuat kata kunci fokus.');
            }
        }

        return $this->result('image_alt', 'Kata kunci fokus di ALT gambar', 'ok', 'Teks ALT gambar ada, tetapi belum memuat kata kunci fokus.');
    }

    /**
     * @param  array<int, string>  $links
     * @return array<string, mixed>
     */
    private function internalLinkResult(array $links): array
    {
        $internal = $this->internalLinks($links);

        if ($internal > 0) {
            return $this->result('internal_links', 'Tautan internal', 'good', "Ada {$internal} tautan internal di konten.");
        }

        return $this->result('internal_links', 'Tautan internal', 'bad', 'Belum ada tautan internal. Tambahkan tautan ke konten lain di situs.');
    }

    /**
     * @return array<string, mixed>
     */
    private function textPresenceResult(int $wordCount): array
    {
        return $this->result(
            'text_present',
            'Teks konten',
            $wordCount > 0 ? 'good' : 'bad',
            $wordCount > 0 ? 'Konten memiliki teks yang bisa dibaca.' : 'Konten masih kosong.',
        );
    }

    /**
     * @param  array<int, string>  $sentences
     * @return array<string, mixed>
     */
    private function sentenceLengthResult(array $sentences): array
    {
        if ($sentences === []) {
            return $this->result('sentence_length', 'Panjang kalimat', 'ok', 'Belum ada kalimat untuk dianalisis.');
        }

        $longSentences = array_filter($sentences, fn (string $sentence): bool => $this->wordCount($sentence) > 20);
        $percentage = round((count($longSentences) / count($sentences)) * 100, 1);

        if ($percentage <= 25) {
            return $this->result('sentence_length', 'Panjang kalimat', 'good', "{$percentage}% kalimat lebih dari 20 kata.");
        }

        if ($percentage <= 50) {
            return $this->result('sentence_length', 'Panjang kalimat', 'ok', "{$percentage}% kalimat lebih dari 20 kata; persingkat beberapa kalimat.");
        }

        return $this->result('sentence_length', 'Panjang kalimat', 'bad', "{$percentage}% kalimat lebih dari 20 kata; banyak kalimat terlalu panjang.");
    }

    /**
     * @param  array<int, array{type: string, text: string}>  $paragraphs
     * @return array<string, mixed>
     */
    private function paragraphLengthResult(array $paragraphs): array
    {
        if ($paragraphs === []) {
            return $this->result('paragraph_length', 'Panjang paragraf', 'ok', 'Belum ada paragraf untuk dianalisis.');
        }

        $longParagraphs = array_filter($paragraphs, fn (array $paragraph): bool => $this->wordCount($paragraph['text']) > 150);
        $percentage = round((count($longParagraphs) / count($paragraphs)) * 100, 1);

        if ($percentage <= 25) {
            return $this->result('paragraph_length', 'Panjang paragraf', 'good', "{$percentage}% paragraf lebih dari 150 kata.");
        }

        if ($percentage <= 50) {
            return $this->result('paragraph_length', 'Panjang paragraf', 'ok', "{$percentage}% paragraf lebih dari 150 kata; pecah beberapa paragraf.");
        }

        return $this->result('paragraph_length', 'Panjang paragraf', 'bad', "{$percentage}% paragraf lebih dari 150 kata; terlalu banyak paragraf panjang.");
    }

    /**
     * @param  array<int, array{type: string, text: string}>  $headings
     * @return array<string, mixed>
     */
    private function subheadingDistributionResult(int $wordCount, array $headings): array
    {
        if ($wordCount <= 300) {
            return $this->result('subheading_distribution', 'Distribusi subjudul', 'good', 'Konten cukup pendek sehingga belum wajib memakai subjudul.');
        }

        if ($headings !== []) {
            return $this->result('subheading_distribution', 'Distribusi subjudul', 'good', 'Konten panjang sudah memiliki subjudul.');
        }

        return $this->result('subheading_distribution', 'Distribusi subjudul', 'bad', 'Konten lebih dari 300 kata tetapi belum memiliki subjudul.');
    }

    /**
     * @param  array<int, string>  $sentences
     * @return array<string, mixed>
     */
    private function transitionWordsResult(array $sentences): array
    {
        if ($sentences === []) {
            return $this->result('transition_words', 'Kata transisi', 'ok', 'Belum ada kalimat untuk dianalisis.');
        }

        $withTransition = array_filter($sentences, function (string $sentence): bool {
            $lower = mb_strtolower($sentence);

            foreach (self::TRANSITION_WORDS as $word) {
                if (preg_match('/\b'.preg_quote($word, '/').'\b/u', $lower) === 1) {
                    return true;
                }
            }

            return false;
        });

        $percentage = round((count($withTransition) / count($sentences)) * 100, 1);

        if ($percentage >= 30) {
            return $this->result('transition_words', 'Kata transisi', 'good', "{$percentage}% kalimat memakai kata transisi.");
        }

        if ($percentage > 0) {
            return $this->result('transition_words', 'Kata transisi', 'ok', "{$percentage}% kalimat memakai kata transisi; tambahkan beberapa kata transisi.");
        }

        return $this->result('transition_words', 'Kata transisi', 'bad', 'Belum ada kata transisi. Gunakan kata seperti "namun", "sehingga", atau "selain itu".');
    }

    /**
     * @param  array<int, string>  $sentences
     * @return array<string, mixed>
     */
    private function consecutiveSentencesResult(array $sentences): array
    {
        $duplicates = 0;
        $previousStart = null;

        foreach ($sentences as $sentence) {
            $words = preg_split('/\s+/u', trim($sentence), -1, PREG_SPLIT_NO_EMPTY) ?: [];
            $firstWord = mb_strtolower((string) ($words[0] ?? ''));
            $firstWord = trim($firstWord, " \t\n\r\0\x0B\"'“”‘’.,;:!?()[]{}");

            if ($firstWord !== '' && mb_strlen($firstWord) > 2 && $previousStart === $firstWord) {
                $duplicates++;
            }

            $previousStart = $firstWord;
        }

        if ($duplicates === 0) {
            return $this->result('consecutive_sentences', 'Awal kalimat berulang', 'good', 'Tidak ada kalimat berurutan dengan kata pembuka yang sama.');
        }

        return $this->result('consecutive_sentences', 'Awal kalimat berulang', $duplicates > 2 ? 'bad' : 'ok', "{$duplicates} pasang kalimat berurutan dimulai dengan kata yang sama.");
    }

    /**
     * @return array<string, mixed>
     */
    private function missingKeyphrase(string $id, string $label): array
    {
        return $this->result($id, $label, 'bad', 'Atur kata kunci fokus terlebih dahulu.');
    }

    /**
     * @return array{id: string, label: string, status: string, message: string}
     */
    private function result(string $id, string $label, string $status, string $message): array
    {
        return [
            'id' => $id,
            'label' => $label,
            'status' => $status,
            'message' => $message,
        ];
    }

    /**
     * @param  array<int, array<string, mixed>>  $results
     * @return array{score: int, rating: string, results: array<int, array<string, mixed>>}
     */
    private function summary(array $results): array
    {
        $points = 0.0;

        foreach ($results as $result) {
            $points += match ($result['status']) {
                'good' => 1.0,
                'ok' => 0.5,
                default => 0.0,
            };
        }

        $score = $results === [] ? 0 : (int) round(($points / count($results)) * 100);

        return [
            'score' => $score,
            'rating' => $score >= 81 ? 'good' : ($score >= 41 ? 'ok' : 'bad'),
            'results' => $results,
        ];
    }

    /**
     * @return array<int, array{type: string, text: string}>
     */
    private function extractBlocks(mixed $content): array
    {
        if (is_string($content)) {
            $text = $this->cleanText($content);

            return $text === '' ? [] : [['type' => 'paragraph', 'text' => $text]];
        }

        if (! is_array($content)) {
            return [];
        }

        return $this->blocksFromArray($content);
    }

    /**
     * @param  array<mixed>  $value
     * @return array<int, array{type: string, text: string}>
     */
    private function blocksFromArray(array $value): array
    {
        $blocks = [];

        if (isset($value['type']) && is_string($value['type'])) {
            $type = $value['type'];

            if ($type === 'doc' || $type === 'section-builder') {
                $children = $type === 'doc' ? ($value['content'] ?? []) : ($value['sections'] ?? []);
                if (is_array($children)) {
                    $blocks = array_merge($blocks, $this->blocksFromList($children));
                }

                return $blocks;
            }

            if ($type === 'paragraph' || $type === 'heading') {
                $text = $this->cleanText($this->inlineText($value));

                return $text === '' ? [] : [['type' => $type, 'text' => $text]];
            }

            if (in_array($type, ['bulletList', 'orderedList', 'taskList', 'listItem', 'blockquote'], true)) {
                $children = $value['content'] ?? [];

                return is_array($children) ? $this->blocksFromList($children) : [];
            }

            if ($type === 'codeBlock') {
                $text = $this->cleanText($this->inlineText($value));

                return $text === '' ? [] : [['type' => 'paragraph', 'text' => $text]];
            }

            if (isset($value['data']) && is_array($value['data'])) {
                return $this->blocksFromData($value['data']);
            }

            if (isset($value['sections']) && is_array($value['sections'])) {
                return $this->blocksFromList($value['sections']);
            }

            return [];
        }

        if (isset($value['data']) && is_array($value['data'])) {
            return $this->blocksFromData($value['data']);
        }

        return $this->blocksFromData($value);
    }

    /**
     * @param  array<mixed>  $items
     * @return array<int, array{type: string, text: string}>
     */
    private function blocksFromList(array $items): array
    {
        $blocks = [];

        foreach ($items as $item) {
            if (is_array($item)) {
                $blocks = array_merge($blocks, $this->blocksFromArray($item));
            } elseif (is_string($item)) {
                $text = $this->cleanText($item);
                if ($text !== '') {
                    $blocks[] = ['type' => 'paragraph', 'text' => $text];
                }
            }
        }

        return $blocks;
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<int, array{type: string, text: string}>
     */
    private function blocksFromData(array $data): array
    {
        $blocks = [];

        foreach ($data as $key => $value) {
            if (is_string($key) && in_array(strtolower($key), self::SKIP_TEXT_KEYS, true)) {
                continue;
            }

            $contextKey = is_string($key) ? strtolower($key) : '';

            if (is_string($value) || is_int($value) || is_float($value)) {
                $text = $this->cleanText((string) $value);
                if ($text === '') {
                    continue;
                }

                $type = str_contains($contextKey, 'title') || str_contains($contextKey, 'heading') || str_contains($contextKey, 'subtitle')
                    ? 'heading'
                    : 'paragraph';
                $blocks[] = ['type' => $type, 'text' => $text];
            } elseif (is_array($value)) {
                if ($this->isTiptapLike($value)) {
                    $blocks = array_merge($blocks, $this->blocksFromArray($value));
                } elseif (isset($value['type']) && is_string($value['type']) && in_array($value['type'], ['text', 'heading', 'paragraph'], true)) {
                    $blocks = array_merge($blocks, $this->blocksFromArray($value));
                } else {
                    $blocks = array_merge($blocks, $this->blocksFromData($value));
                }
            }
        }

        return $blocks;
    }

    /**
     * @param  array<mixed>  $value
     */
    private function isTiptapLike(array $value): bool
    {
        return isset($value['type']) && is_string($value['type'])
            && in_array($value['type'], ['doc', 'paragraph', 'heading', 'bulletList', 'orderedList', 'taskList', 'listItem', 'blockquote', 'codeBlock'], true);
    }

    /**
     * @param  array<string, mixed>  $node
     */
    private function inlineText(array $node): string
    {
        $text = '';

        if (isset($node['text']) && is_string($node['text'])) {
            $text .= $node['text'];
        }

        if (($node['type'] ?? null) === 'hardBreak') {
            $text .= ' ';
        }

        if (isset($node['content']) && is_array($node['content'])) {
            foreach ($node['content'] as $child) {
                if (is_array($child)) {
                    $text .= $this->inlineText($child);
                }
            }
        }

        return $text;
    }

    /**
     * @return array<int, string>
     */
    private function extractLinks(mixed $value): array
    {
        $links = [];
        $this->collectLinks($value, $links, '');

        return array_values(array_unique(array_filter($links, fn (string $link): bool => $link !== '#')));
    }

    /**
     * @param  array<int, string>  $links
     */
    private function collectLinks(mixed $value, array &$links, string $keyContext): void
    {
        if (! is_array($value)) {
            return;
        }

        foreach ($value as $key => $item) {
            if (is_string($key)) {
                $lowerKey = strtolower($key);

                if (in_array($lowerKey, ['href', 'url', 'link', 'link_url', 'button_url', 'cta_url'], true) && is_string($item)) {
                    $candidate = trim($item);
                    if ($candidate !== '' && $candidate !== '#' && ! str_starts_with($candidate, 'mailto:') && ! str_starts_with($candidate, 'tel:') && ! str_starts_with($candidate, 'javascript:')) {
                        $links[] = $candidate;
                    }
                }

                if (in_array($lowerKey, ['src', 'image', 'image_url', 'icon', 'og_image', 'twitter_image'], true) || str_contains($lowerKey, 'image') || in_array($lowerKey, ['canonical_url'], true)) {
                    continue;
                }
            }

            if (is_array($item)) {
                $this->collectLinks($item, $links, is_string($key) ? strtolower($key) : $keyContext);
            }
        }
    }

    /**
     * @return array<int, string>
     */
    private function internalLinks(array $links): int
    {
        $appHost = parse_url((string) config('app.url', ''), PHP_URL_HOST);
        $count = 0;

        foreach ($links as $link) {
            if (str_starts_with($link, '/')) {
                $count++;

                continue;
            }

            $host = parse_url($link, PHP_URL_HOST);
            if (is_string($host) && is_string($appHost) && $host === $appHost) {
                $count++;
            }
        }

        return $count;
    }

    /**
     * @return array<int, array{src: string, alt: string}>
     */
    private function extractImages(mixed $value): array
    {
        $images = [];
        $this->collectImages($value, $images);

        return $images;
    }

    /**
     * @param  array<int, array{src: string, alt: string}>  $images
     */
    private function collectImages(mixed $value, array &$images): void
    {
        if (! is_array($value)) {
            return;
        }

        if (isset($value['type']) && $value['type'] === 'image' && is_array($value['attrs'] ?? null)) {
            $src = (string) ($value['attrs']['src'] ?? '');
            if ($src !== '') {
                $images[] = [
                    'src' => $src,
                    'alt' => (string) ($value['attrs']['alt'] ?? $value['attrs']['title'] ?? ''),
                ];
            }

            return;
        }

        $alt = '';
        foreach ($value as $key => $item) {
            if (is_string($key) && strtolower($key) === 'alt' && is_string($item)) {
                $alt = $item;
            }
        }

        foreach ($value as $key => $item) {
            if (is_string($key)) {
                $lowerKey = strtolower($key);
                if (in_array($lowerKey, ['src', 'image', 'image_url', 'background_image'], true) && is_string($item) && $item !== '') {
                    $images[] = ['src' => $item, 'alt' => $alt];

                    continue;
                }
            }

            if (is_array($item)) {
                $this->collectImages($item, $images);
            }
        }
    }

    private function cleanText(string $text): string
    {
        $decoded = html_entity_decode($text, ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $stripped = strip_tags($decoded);
        $normalized = preg_replace('/[ \t\x{00A0}]+/u', ' ', $stripped) ?? $stripped;

        return trim($normalized);
    }

    private function wordCount(string $text): int
    {
        $words = preg_split('/\s+/u', trim($text), -1, PREG_SPLIT_NO_EMPTY);

        return is_array($words) ? count($words) : 0;
    }

    /**
     * @return array<int, string>
     */
    private function splitSentences(string $text): array
    {
        $normalized = preg_replace('/\R+/u', '. ', $text) ?? $text;
        $parts = preg_split('/[.!?…]+/u', $normalized, -1, PREG_SPLIT_NO_EMPTY) ?: [];

        return array_values(array_filter(
            array_map(fn (string $part): string => trim($part), $parts),
            fn (string $part): bool => $part !== '' && $this->wordCount($part) > 0,
        ));
    }
}
