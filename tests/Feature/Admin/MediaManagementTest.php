<?php

declare(strict_types=1);

use App\Jobs\GenerateMediaConversion;
use App\Models\Media;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;

beforeEach(function (): void {
    $this->seed(RolePermissionSeeder::class);
    Storage::fake('public');
    Queue::fake();
});

test('editor can upload media with metadata', function (): void {
    $editor = User::factory()->create();
    $editor->assignRole('Editor');

    $this->actingAs($editor)
        ->post(route('admin.media.store'), [
            'file' => UploadedFile::fake()->image('foto.jpg', 800, 600),
            'folder' => 'artikel',
            'alt' => 'Foto contoh',
            'caption' => 'Keterangan',
        ])
        ->assertRedirect();

    $media = Media::query()->firstOrFail();

    expect($media->folder)->toBe('artikel')
        ->and($media->alt)->toBe('Foto contoh')
        ->and($media->mime_type)->toBe('image/jpeg')
        ->and($media->url)->toContain('/storage/');

    Storage::disk('public')->assertExists($media->path);
    Queue::assertPushed(GenerateMediaConversion::class);
});

test('media view is restricted to permissions', function (): void {
    $contributor = User::factory()->create();
    $contributor->assignRole('Contributor');

    $this->actingAs($contributor)->get(route('admin.media.index'))->assertOk();
    $this->actingAs($contributor)->post(route('admin.media.store'), [
        'file' => UploadedFile::fake()->image('foto.jpg'),
    ])->assertForbidden();
});

test('media conversion job generates a thumbnail', function (): void {
    $media = Media::factory()->create();
    Storage::disk('public')->put($media->path, UploadedFile::fake()->image('foto.jpg', 1200, 800)->getContent());

    (new GenerateMediaConversion($media->id))->handle();

    $media->refresh();
    $thumbnail = $media->conversions['thumbnail']['path'] ?? null;

    expect($thumbnail)->not->toBeNull();
    Storage::disk('public')->assertExists($thumbnail);
});

test('editor can delete media', function (): void {
    $editor = User::factory()->create();
    $editor->assignRole('Editor');
    $media = Media::factory()->create();
    Storage::disk('public')->put($media->path, 'data');

    $this->actingAs($editor)
        ->delete(route('admin.media.destroy', $media))
        ->assertRedirect();

    expect(Media::query()->count())->toBe(0);
    Storage::disk('public')->assertMissing($media->path);
});
