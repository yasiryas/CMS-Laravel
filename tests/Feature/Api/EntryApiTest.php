<?php

declare(strict_types=1);

use App\Models\ContentType;
use App\Models\Entry;
use App\Models\User;
use Database\Seeders\ContentTypeSeeder;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Support\Carbon;

beforeEach(function (): void {
    $this->seed(RolePermissionSeeder::class);
    $this->seed(ContentTypeSeeder::class);
});

test('public api returns only published entries', function (): void {
    $author = User::factory()->create();
    $postType = ContentType::query()->where('handle', 'post')->firstOrFail();

    Entry::query()->create([
        'content_type_id' => $postType->id,
        'author_id' => $author->id,
        'title' => 'Terbit',
        'slug' => 'terbit',
        'content' => ['type' => 'doc', 'content' => []],
        'status' => 'published',
        'published_at' => Carbon::now()->subHour(),
    ]);

    Entry::query()->create([
        'content_type_id' => $postType->id,
        'author_id' => $author->id,
        'title' => 'Draft',
        'slug' => 'draft',
        'content' => ['type' => 'doc', 'content' => []],
        'status' => 'draft',
    ]);

    $this->getJson('/api/v1/entries')
        ->assertOk()
        ->assertJsonPath('data.0.attributes.slug', 'terbit')
        ->assertJsonCount(1, 'data');
});

test('sanctum token can create entry via admin api', function (): void {
    $admin = User::factory()->create();
    $admin->assignRole('Admin');
    $token = $admin->createToken('api')->plainTextToken;
    $postType = ContentType::query()->where('handle', 'post')->firstOrFail();

    $this->withToken($token)
        ->postJson('/api/v1/admin/entries', [
            'content_type_id' => $postType->id,
            'title' => 'Dari API',
            'status' => 'draft',
            'content' => ['type' => 'doc', 'content' => []],
        ])
        ->assertCreated()
        ->assertJsonPath('data.attributes.title', 'Dari API');
});
