<?php

declare(strict_types=1);

use App\Models\ContentType;
use App\Models\Entry;
use App\Models\Redirect;
use App\Models\User;
use Database\Seeders\ContentTypeSeeder;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Support\Carbon;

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
