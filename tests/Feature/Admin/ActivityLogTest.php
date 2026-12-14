<?php

declare(strict_types=1);

use App\Models\ActivityLog;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Support\Facades\Hash;

beforeEach(function (): void {
    $this->seed(RolePermissionSeeder::class);
});

test('admin actions are recorded in activity log', function (): void {
    $admin = User::factory()->create([
        'password' => Hash::make('password'),
        'email_verified_at' => now(),
    ]);
    $admin->assignRole('Admin');

    $this->actingAs($admin)
        ->put('/admin/settings', [
            'site_name' => 'CMS Laravel',
            'tagline' => 'Tes',
            'timezone' => 'Asia/Jakarta',
            'locale' => 'id',
            'contact_email' => 'admin@example.com',
        ])
        ->assertRedirect();

    expect(ActivityLog::query()->where('action', 'updated')->where('description', 'Pengaturan diperbarui.')->exists())->toBeTrue();

    $this->actingAs($admin)->get('/admin/activity-logs')->assertOk();
});
