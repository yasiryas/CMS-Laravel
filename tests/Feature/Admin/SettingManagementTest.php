<?php

declare(strict_types=1);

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
