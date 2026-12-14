<?php

declare(strict_types=1);

use App\Models\ContentType;
use App\Models\Entry;
use App\Models\User;
use Database\Seeders\ContentTypeSeeder;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Support\Carbon;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function (): void {
    $this->seed(RolePermissionSeeder::class);
    $this->seed(ContentTypeSeeder::class);
});

test('editor can create and update an entry', function (): void {
    $editor = User::factory()->create();
    $editor->assignRole('Editor');

    $postType = ContentType::query()->where('handle', 'post')->firstOrFail();

    $this->actingAs($editor)
        ->post(route('admin.entries.store'), [
            'content_type_id' => $postType->id,
            'title' => 'Halo Dunia',
            'slug' => '',
            'excerpt' => 'Ringkasan',
            'content_text' => "Paragraf satu.\n\nParagraf dua.",
            'status' => 'draft',
            'published_at' => null,
            'scheduled_at' => null,
            'term_ids' => [],
        ])
        ->assertRedirect(route('admin.entries.index', ['type' => 'post']));

    $entry = Entry::query()->firstOrFail();
    expect($entry->slug)->toBe('halo-dunia')
        ->and($entry->content['content'][1]['content'][0]['text'])->toBe('Paragraf dua.');

    $this->actingAs($editor)
        ->put(route('admin.entries.update', $entry), [
            'content_type_id' => $postType->id,
            'title' => 'Halo Dunia Revisi',
            'slug' => 'halo-dunia',
            'excerpt' => 'Ringkasan',
            'content_text' => 'Isi baru',
            'status' => 'published',
            'published_at' => null,
            'scheduled_at' => null,
            'term_ids' => [],
        ])
        ->assertRedirect(route('admin.entries.index', ['type' => 'post']));

    expect($entry->refresh()->status->value)->toBe('published')
        ->and($entry->published_at)->not->toBeNull();
});

test('autosave updates entry without creating a revision', function (): void {
    $editor = User::factory()->create();
    $editor->assignRole('Editor');
    $postType = ContentType::query()->where('handle', 'post')->firstOrFail();
    $entry = Entry::query()->create([
        'content_type_id' => $postType->id,
        'author_id' => $editor->id,
        'title' => 'Draft Awal',
        'slug' => 'draft-awal',
        'content' => ['type' => 'doc', 'content' => [['type' => 'paragraph', 'content' => [['type' => 'text', 'text' => 'Awal']]]]],
        'status' => 'draft',
    ]);

    $this->actingAs($editor)
        ->put(route('admin.entries.autosave', $entry), [
            'content_type_id' => $postType->id,
            'title' => 'Draft Tersimpan',
            'slug' => 'draft-awal',
            'excerpt' => null,
            'content' => ['type' => 'doc', 'content' => [['type' => 'paragraph', 'content' => [['type' => 'text', 'text' => 'Tersimpan']]]]],
            'status' => 'draft',
            'published_at' => null,
            'scheduled_at' => null,
            'term_ids' => [],
        ])
        ->assertNoContent();

    $entry->refresh();

    expect($entry->title)->toBe('Draft Tersimpan')
        ->and($entry->revisions()->count())->toBe(0);
});

test('editor can save a versioned section-builder layout', function (): void {
    $editor = User::factory()->create();
    $editor->assignRole('Editor');
    $postType = ContentType::query()->where('handle', 'post')->firstOrFail();
    $layout = [
        'type' => 'section-builder',
        'version' => 1,
        'sections' => [
            [
                'id' => 'intro',
                'type' => 'text',
                'data' => [
                    'document' => [
                        'type' => 'doc',
                        'content' => [
                            ['type' => 'paragraph', 'content' => [['type' => 'text', 'text' => 'Konten terstruktur']]],
                        ],
                    ],
                ],
            ],
        ],
    ];

    $this->actingAs($editor)
        ->post(route('admin.entries.store'), [
            'content_type_id' => $postType->id,
            'title' => 'Layout Baru',
            'content' => $layout,
            'status' => 'draft',
            'term_ids' => [],
        ])
        ->assertRedirect(route('admin.entries.index', ['type' => 'post']));

    expect(Entry::query()->where('slug', 'layout-baru')->value('content'))->toBe($layout);
});

test('page editor normalizes legacy content and supplies movable homepage sections', function (): void {
    $editor = User::factory()->create();
    $editor->assignRole('Editor');
    $pageType = ContentType::query()->where('handle', 'page')->firstOrFail();
    $home = Entry::query()->create([
        'content_type_id' => $pageType->id,
        'author_id' => $editor->id,
        'title' => 'Beranda',
        'slug' => 'home',
        'content' => [
            'type' => 'doc',
            'content' => [
                ['type' => 'paragraph', 'content' => [['type' => 'text', 'text' => 'Konten lama']]],
            ],
        ],
        'status' => 'draft',
    ]);

    $this->actingAs($editor)
        ->get(route('admin.entries.edit', $home))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('admin/entries/form')
            ->where('entry.type_handle', 'page')
            ->where('entry.content.type', 'section-builder')
            ->where('entry.content.sections.0.type', 'home_hero')
            ->where('entry.content.sections.1.type', 'text')
            ->where('entry.content.sections.1.data.document.content.0.content.0.text', 'Konten lama')
            ->where('entry.content.sections.2.type', 'home_stats'));
});

test('editor can preview an unpublished entry but another author cannot preview it', function (): void {
    $editor = User::factory()->create();
    $editor->assignRole('Editor');
    $otherAuthor = User::factory()->create();
    $otherAuthor->assignRole('Author');
    $postType = ContentType::query()->where('handle', 'post')->firstOrFail();
    $entry = Entry::query()->create([
        'content_type_id' => $postType->id,
        'author_id' => $editor->id,
        'title' => 'Draf Rahasia',
        'slug' => 'draf-rahasia',
        'content' => [
            'type' => 'section-builder',
            'version' => 1,
            'sections' => [
                [
                    'id' => 'intro',
                    'type' => 'text',
                    'data' => [
                        'document' => [
                            'type' => 'doc',
                            'content' => [
                                ['type' => 'paragraph', 'content' => [['type' => 'text', 'text' => 'Pratinjau privat']]],
                            ],
                        ],
                    ],
                ],
            ],
        ],
        'status' => 'draft',
    ]);

    $this->actingAs($editor)
        ->get('/admin/entries/'.$entry->id.'/preview')
        ->assertOk()
        ->assertSee('Pratinjau privat')
        ->assertSee('<meta name="robots" content="noindex,follow">', false);

    $this->actingAs($otherAuthor)
        ->get('/admin/entries/'.$entry->id.'/preview')
        ->assertForbidden();
});

test('editor cannot save unknown section-builder versions or section types', function (): void {
    $editor = User::factory()->create();
    $editor->assignRole('Editor');
    $postType = ContentType::query()->where('handle', 'post')->firstOrFail();
    $base = [
        'content_type_id' => $postType->id,
        'title' => 'Layout Tidak Valid',
        'status' => 'draft',
        'term_ids' => [],
    ];

    foreach ([
        ['type' => 'section-builder', 'version' => 2, 'sections' => []],
        ['type' => 'section-builder', 'version' => 1, 'sections' => [['id' => 'unknown', 'type' => 'arbitrary-html', 'data' => []]]],
    ] as $content) {
        $this->actingAs($editor)
            ->post(route('admin.entries.store'), [...$base, 'content' => $content])
            ->assertSessionHasErrors('content');
    }

    expect(Entry::query()->count())->toBe(0);
});

test('section-builder columns and video embeds are restricted to safe supported values', function (): void {
    $editor = User::factory()->create();
    $editor->assignRole('Editor');
    $postType = ContentType::query()->where('handle', 'post')->firstOrFail();

    foreach ([
        [
            'id' => 'columns',
            'type' => 'columns',
            'data' => ['columns' => [['heading' => 'Satu', 'text' => 'Isi']]],
        ],
        [
            'id' => 'video',
            'type' => 'video',
            'data' => ['url' => 'https://youtube.com.evil.example/watch?v=abc123', 'title' => 'Video'],
        ],
    ] as $section) {
        $this->actingAs($editor)
            ->post(route('admin.entries.store'), [
                'content_type_id' => $postType->id,
                'title' => 'Layout Tidak Valid',
                'content' => ['type' => 'section-builder', 'version' => 1, 'sections' => [$section]],
                'status' => 'draft',
                'term_ids' => [],
            ])
            ->assertSessionHasErrors('content');
    }

    expect(Entry::query()->count())->toBe(0);
});

test('publish scheduled command publishes due entries', function (): void {
    $editor = User::factory()->create();
    $editor->assignRole('Editor');
    $postType = ContentType::query()->where('handle', 'post')->firstOrFail();

    $entry = Entry::query()->create([
        'content_type_id' => $postType->id,
        'author_id' => $editor->id,
        'title' => 'Terjadwal',
        'slug' => 'terjadwal',
        'content' => ['type' => 'doc', 'content' => []],
        'status' => 'scheduled',
        'scheduled_at' => Carbon::now()->subMinute(),
    ]);

    $this->artisan('cms:publish-scheduled')->assertSuccessful();

    $entry->refresh();

    expect($entry->status->value)->toBe('published')
        ->and($entry->published_at)->not->toBeNull()
        ->and($entry->scheduled_at)->toBeNull();
});
