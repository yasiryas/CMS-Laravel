<?php

declare(strict_types=1);

use App\Models\ContentType;
use App\Models\Entry;
use App\Models\Redirect;
use App\Models\Setting;
use App\Models\User;
use Database\Seeders\ContentTypeSeeder;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function (): void {
    $this->seed(RolePermissionSeeder::class);
    $this->seed(ContentTypeSeeder::class);
});

test('sitemap and robots are served', function (): void {
    $author = User::factory()->create();
    $postType = ContentType::query()->where('handle', 'post')->firstOrFail();

    Entry::query()->create([
        'content_type_id' => $postType->id,
        'author_id' => $author->id,
        'title' => 'SEO Post',
        'slug' => 'seo-post',
        'content' => ['type' => 'doc', 'content' => []],
        'status' => 'published',
        'published_at' => Carbon::now()->subHour(),
    ]);

    $this->get('/sitemap.xml')->assertOk()->assertSee('seo-post');
    $this->get('/robots.txt')->assertOk()->assertSee('Sitemap:');
});

test('redirect manager redirects and counts hits', function (): void {
    Redirect::query()->create([
        'from_path' => '/lama',
        'to_path' => '/baru',
        'status_code' => 301,
        'is_active' => true,
    ]);

    $this->get('/lama')->assertRedirect('/baru');

    expect(Redirect::query()->firstOrFail()->hits)->toBe(1);
});

test('entry seo meta renders', function (): void {
    $author = User::factory()->create();
    $postType = ContentType::query()->where('handle', 'post')->firstOrFail();

    Entry::query()->create([
        'content_type_id' => $postType->id,
        'author_id' => $author->id,
        'title' => 'Judul',
        'slug' => 'judul',
        'excerpt' => 'Excerpt',
        'content' => ['type' => 'doc', 'content' => [['type' => 'paragraph', 'content' => [['type' => 'text', 'text' => 'Isi']]]]],
        'status' => 'published',
        'published_at' => Carbon::now()->subHour(),
        'meta_title' => 'Meta Judul',
        'meta_description' => 'Meta Deskripsi',
        'noindex' => true,
    ]);

    $this->get(route('blog.show', 'judul'))
        ->assertOk()
        ->assertSee('Meta Judul', false)
        ->assertSee('Meta Deskripsi', false)
        ->assertSee('noindex,follow', false);
});

test('entry renders yoast seo meta schema and breadcrumb title', function (): void {
    $author = User::factory()->create();
    $postType = ContentType::query()->where('handle', 'post')->firstOrFail();

    Entry::query()->create([
        'content_type_id' => $postType->id,
        'author_id' => $author->id,
        'title' => 'Judul Jantung',
        'slug' => 'judul-jantung',
        'excerpt' => 'Excerpt jantung',
        'focus_keyword' => 'jantung sehat',
        'content' => ['type' => 'doc', 'content' => [['type' => 'paragraph', 'content' => [['type' => 'text', 'text' => 'Isi konten jantung sehat.']]]]],
        'status' => 'published',
        'published_at' => Carbon::now()->subHour(),
        'meta_title' => 'Judul SEO Jantung',
        'meta_description' => 'Deskripsi SEO jantung',
        'og_title' => 'OG Judul Jantung',
        'og_description' => 'OG Deskripsi Jantung',
        'og_image' => 'https://example.test/og.jpg',
        'twitter_title' => 'Twitter Judul Jantung',
        'twitter_description' => 'Twitter Deskripsi Jantung',
        'twitter_image' => 'https://example.test/twitter.jpg',
        'schema_type' => 'Article',
        'breadcrumb_title' => 'Remah Jantung',
        'robots_nofollow' => true,
        'robots_advanced' => ['noarchive' => true],
        'noindex' => true,
    ]);

    $this->get(route('blog.show', 'judul-jantung'))
        ->assertOk()
        ->assertSee('<meta property="og:type" content="article">', false)
        ->assertSee('<meta property="og:title" content="OG Judul Jantung">', false)
        ->assertSee('<meta property="og:description" content="OG Deskripsi Jantung">', false)
        ->assertSee('<meta property="og:image" content="https://example.test/og.jpg">', false)
        ->assertSee('<meta name="twitter:title" content="Twitter Judul Jantung">', false)
        ->assertSee('<meta name="twitter:image" content="https://example.test/twitter.jpg">', false)
        ->assertSee('<meta name="robots" content="noindex,nofollow,noarchive">', false)
        ->assertSee('application/ld+json', false)
        ->assertSee('"@type":"Article"', false)
        ->assertSee('"@type":"BreadcrumbList"', false)
        ->assertSee('Remah Jantung');
});

test('site seo defaults apply to pages and schema', function (): void {
    Setting::setValue('seo_default_og_image', 'https://example.test/default.jpg');
    Setting::setValue('seo_twitter_handle', '@sakina');

    $this->get(route('home'))
        ->assertOk()
        ->assertSee('<meta property="og:image" content="https://example.test/default.jpg">', false)
        ->assertSee('<meta name="twitter:card" content="summary_large_image">', false)
        ->assertSee('<meta name="twitter:site" content="@sakina">', false)
        ->assertSee('"@type":"MedicalOrganization"', false)
        ->assertSee('"@type":"WebSite"', false);

    $this->get(route('services.index'))
        ->assertOk()
        ->assertSee('"@type":"CollectionPage"', false)
        ->assertSee('"@type":"BreadcrumbList"', false);
});

test('sitemap includes lastmod and excludes noindex entries', function (): void {
    $author = User::factory()->create();
    $postType = ContentType::query()->where('handle', 'post')->firstOrFail();
    $base = [
        'content_type_id' => $postType->id,
        'author_id' => $author->id,
        'content' => ['type' => 'doc', 'content' => []],
        'status' => 'published',
        'published_at' => Carbon::now()->subHour(),
    ];

    Entry::query()->create(array_merge($base, [
        'title' => 'Post Terlihat',
        'slug' => 'post-terlihat',
        'noindex' => false,
    ]));
    Entry::query()->create(array_merge($base, [
        'title' => 'Post Tersembunyi',
        'slug' => 'post-tersembunyi',
        'noindex' => true,
    ]));

    Cache::forget('sitemap.xml');

    $this->get('/sitemap.xml')
        ->assertOk()
        ->assertSee('post-terlihat')
        ->assertDontSee('post-tersembunyi')
        ->assertSee('<lastmod>', false);
});

test('seo analysis endpoint returns scores and suggestions', function (): void {
    $editor = User::factory()->create();
    $editor->assignRole('Editor');

    $response = $this->actingAs($editor)->postJson(route('admin.seo.analyze'), [
        'title' => 'Panduan Kesehatan Jantung',
        'slug' => 'panduan-kesehatan-jantung',
        'excerpt' => 'Ringkasan kesehatan jantung.',
        'content' => [
            'type' => 'doc',
            'content' => [
                ['type' => 'heading', 'attrs' => ['level' => 2], 'content' => [['type' => 'text', 'text' => 'Kesehatan Jantung']]],
                ['type' => 'paragraph', 'content' => [['type' => 'text', 'text' => 'Kesehatan jantung penting untuk tubuh. Namun, olahraga rutin menjaga kebugaran.']]],
            ],
        ],
        'focus_keyword' => 'kesehatan jantung',
        'meta_title' => 'Panduan Kesehatan Jantung Sehat',
        'meta_description' => 'Panduan kesehatan jantung lengkap untuk menjaga tubuh tetap bugar dan sehat setiap hari.',
    ]);

    $response->assertOk()
        ->assertJsonStructure([
            'seo' => ['score', 'rating', 'results'],
            'readability' => ['score', 'rating', 'results'],
            'keyphrase_density',
            'keyphrase_count',
            'word_count',
            'seo_title_length',
            'meta_description_length',
        ]);

    expect($response->json('word_count'))->toBeGreaterThan(5)
        ->and($response->json('keyphrase_count'))->toBeGreaterThan(0);
});

test('seo analysis endpoint requires entry permission', function (): void {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->postJson(route('admin.seo.analyze'), ['title' => 'Tanpa izin'])
        ->assertForbidden();
});

test('editor can save and edit yoast seo fields', function (): void {
    $editor = User::factory()->create();
    $editor->assignRole('Editor');
    $postType = ContentType::query()->where('handle', 'post')->firstOrFail();

    $this->actingAs($editor)
        ->post(route('admin.entries.store'), [
            'content_type_id' => $postType->id,
            'title' => 'Panduan Jantung Sehat',
            'slug' => 'panduan-jantung-sehat',
            'excerpt' => 'Ringkasan jantung',
            'focus_keyword' => 'jantung sehat',
            'content_text' => 'Kesehatan jantung penting. Namun, olahraga rutin membantu.',
            'status' => 'draft',
            'published_at' => null,
            'scheduled_at' => null,
            'term_ids' => [],
            'meta_title' => 'Panduan Jantung Sehat',
            'meta_description' => 'Deskripsi meta jantung',
            'canonical_url' => 'https://example.test/jantung',
            'og_image' => 'https://example.test/og.jpg',
            'og_title' => 'OG Jantung',
            'og_description' => 'OG Deskripsi',
            'twitter_title' => 'TW Jantung',
            'twitter_description' => 'TW Deskripsi',
            'twitter_image' => 'https://example.test/tw.jpg',
            'schema_type' => 'Article',
            'breadcrumb_title' => 'Jantung Sehat',
            'cornerstone' => true,
            'robots_nofollow' => true,
            'robots_advanced' => ['noarchive' => true, 'nosnippet' => false, 'noimageindex' => true],
            'noindex' => true,
        ])
        ->assertRedirect(route('admin.entries.index', ['type' => 'post']));

    $entry = Entry::query()->firstOrFail();

    expect($entry->focus_keyword)->toBe('jantung sehat')
        ->and($entry->og_title)->toBe('OG Jantung')
        ->and($entry->og_description)->toBe('OG Deskripsi')
        ->and($entry->twitter_image)->toBe('https://example.test/tw.jpg')
        ->and($entry->schema_type)->toBe('Article')
        ->and($entry->breadcrumb_title)->toBe('Jantung Sehat')
        ->and($entry->cornerstone)->toBeTrue()
        ->and($entry->robots_nofollow)->toBeTrue()
        ->and($entry->robots_advanced)->toBe(['noarchive' => true, 'noimageindex' => true])
        ->and($entry->noindex)->toBeTrue();

    $this->actingAs($editor)
        ->get(route('admin.entries.edit', $entry))
        ->assertInertia(fn (Assert $page) => $page
            ->where('entry.focus_keyword', 'jantung sehat')
            ->where('entry.og_title', 'OG Jantung')
            ->where('entry.cornerstone', true));
});
