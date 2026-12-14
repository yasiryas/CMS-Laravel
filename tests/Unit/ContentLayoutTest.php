<?php

use App\Support\ContentLayout;

test('legacy tiptap documents normalize into independently sortable text sections', function (): void {
    $document = [
        'type' => 'doc',
        'content' => [
            [
                'type' => 'heading',
                'attrs' => ['level' => 2],
                'content' => [['type' => 'text', 'text' => 'Perawatan']],
            ],
            [
                'type' => 'paragraph',
                'content' => [['type' => 'text', 'text' => 'Informasi layanan.']],
            ],
        ],
    ];

    expect(ContentLayout::normalize($document))->toBe([
        'type' => 'section-builder',
        'version' => 1,
        'sections' => [
            [
                'id' => 'legacy-0',
                'type' => 'text',
                'data' => [
                    'document' => [
                        'type' => 'doc',
                        'content' => [$document['content'][0]],
                    ],
                ],
            ],
            [
                'id' => 'legacy-1',
                'type' => 'text',
                'data' => [
                    'document' => [
                        'type' => 'doc',
                        'content' => [$document['content'][1]],
                    ],
                ],
            ],
        ],
    ]);
});

test('unknown stored layout versions fail explicitly instead of becoming empty layouts', function (): void {
    expect(fn () => ContentLayout::normalize([
        'type' => 'section-builder',
        'version' => 2,
        'sections' => [],
    ]))->toThrow(InvalidArgumentException::class);
});

test('unknown stored section types fail explicitly instead of being dropped', function (): void {
    expect(fn () => ContentLayout::normalize([
        'type' => 'section-builder',
        'version' => 1,
        'sections' => [
            ['id' => 'custom', 'type' => 'raw-html', 'data' => []],
        ],
    ]))->toThrow(InvalidArgumentException::class);
});
