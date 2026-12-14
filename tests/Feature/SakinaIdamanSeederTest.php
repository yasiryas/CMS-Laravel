<?php

declare(strict_types=1);

use App\Models\ContentType;
use App\Models\Entry;
use App\Models\Setting;
use App\Models\User;
use Database\Seeders\ContentTypeSeeder;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\HospitalDemoSeeder;
use Database\Seeders\RolePermissionSeeder;

test('database seeder imports Sakina Idaman content idempotently and preserves unrelated entries', function (): void {
    $this->seed(RolePermissionSeeder::class);
    $this->seed(ContentTypeSeeder::class);

    $author = User::factory()->create();
    $postType = ContentType::query()->where('handle', 'post')->firstOrFail();
    $unrelatedEntry = Entry::query()->create([
        'content_type_id' => $postType->id,
        'author_id' => $author->id,
        'title' => 'Konten yang sudah ada',
        'slug' => 'konten-yang-sudah-ada',
        'content' => ['type' => 'doc', 'content' => []],
        'status' => 'published',
        'published_at' => now(),
    ]);

    $this->seed(DatabaseSeeder::class);
    $this->seed(DatabaseSeeder::class);

    $serviceType = ContentType::query()->where('handle', 'service')->firstOrFail();
    $doctorType = ContentType::query()->where('handle', 'doctor')->firstOrFail();
    $officialPostType = ContentType::query()->where('handle', 'post')->firstOrFail();
    $homePageType = ContentType::query()->where('handle', 'page')->firstOrFail();
    $service = Entry::query()->where('content_type_id', $serviceType->id)->where('slug', 'igd')->firstOrFail();
    $doctor = Entry::query()->where('content_type_id', $doctorType->id)->where('slug', 'n-muh-artha')->firstOrFail();
    $firstPost = Entry::query()
        ->where('content_type_id', $officialPostType->id)
        ->where('slug', 'rsu-sakina-idaman-raih-penghargaan-fasilitas-kesehatan-terbaik-program-jkn-2026')
        ->firstOrFail();

    expect(Entry::query()->where('content_type_id', $serviceType->id)->count())->toBe(8)
        ->and(Entry::query()->where('content_type_id', $doctorType->id)->count())->toBe(25)
        ->and(Entry::query()->where('content_type_id', $officialPostType->id)->count())->toBe(4)
        ->and(Entry::query()->where('content_type_id', $homePageType->id)->where('slug', 'home')->count())->toBe(1)
        ->and($service->fields['image'])->toBe('igd.jpg')
        ->and($doctor->fields['specialty'])->toBe('Anak')
        ->and($doctor->fields['image'])->toBe('dr-n-muh-artha.jpg')
        ->and($firstPost->fields['image'])->toBe('berita-penghargaan-jkn.jpeg')
        ->and($firstPost->published_at->toDateString())->toBe('2026-12-09')
        ->and(Setting::getValue('site_name'))->toBe('RSU Sakina Idaman')
        ->and(Setting::getValue('emergency_phone'))->toBe('');

    $this->assertModelExists($unrelatedEntry);
});

test('legacy hospital demo seeder imports Sakina Idaman instead of fictional hospital data', function (): void {
    $this->seed(HospitalDemoSeeder::class);

    expect(Setting::getValue('site_name'))->toBe('RSU Sakina Idaman')
        ->and(Setting::getValue('phone'))->toBe('0274-5018221');
});
