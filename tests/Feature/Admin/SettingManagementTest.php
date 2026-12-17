<?php

declare(strict_types=1);

use App\Models\Setting;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;

beforeEach(function (): void {
    $this->seed(RolePermissionSeeder::class);
});

test('admin can update settings', function (): void {
    $admin = User::factory()->create();
    $admin->assignRole('Admin');

    $this->actingAs($admin)
        ->put(route('admin.settings.update'), [
            'site_name' => 'Hikangkasn',
            'tagline' => 'CMS cepat',
            'timezone' => 'Asia/Jakarta',
            'locale' => 'id',
            'contact_email' => 'admin@example.test',
        ])
        ->assertRedirect();

    $this->assertDatabaseHas('settings', ['key' => 'site_name']);
});

test('admin can save seo defaults', function (): void {
    $admin = User::factory()->create();
    $admin->assignRole('Admin');

    $this->actingAs($admin)
        ->put(route('admin.settings.update'), [
            'site_name' => 'Situs',
            'tagline' => 'Tagline',
            'timezone' => 'Asia/Jakarta',
            'locale' => 'id',
            'contact_email' => 'admin@example.test',
            'seo_separator' => '|',
            'seo_twitter_handle' => '@situs',
            'seo_default_og_image' => 'https://example.test/og.jpg',
            'seo_organization_type' => 'Hospital',
            'seo_enable_schema' => true,
            'seo_enable_breadcrumbs' => true,
            'seo_social_profiles' => "https://facebook.com/situs\nhttps://instagram.com/situs",
        ])
        ->assertRedirect();

    expect(Setting::getValue('seo_organization_type'))->toBe('Hospital')
        ->and(Setting::getValue('seo_twitter_handle'))->toBe('@situs')
        ->and(Setting::getValue('seo_enable_schema'))->toBeTrue()
        ->and(Setting::getValue('seo_default_og_image'))->toBe('https://example.test/og.jpg');
});
