<?php

declare(strict_types=1);

use App\Models\User;
use Database\Seeders\RolePermissionSeeder;

beforeEach(function (): void {
    $this->seed(RolePermissionSeeder::class);
});

test('admin can view users page', function (): void {
    $admin = User::factory()->create(['email_verified_at' => now()]);
    $admin->assignRole('Admin');

    $this->actingAs($admin)->get('/admin/users')->assertOk();
});

test('contributor cannot view users page', function (): void {
    $user = User::factory()->create(['email_verified_at' => now()]);
    $user->assignRole('Contributor');

    $this->actingAs($user)->get('/admin/users')->assertForbidden();
});

test('admin can create user', function (): void {
    $admin = User::factory()->create(['email_verified_at' => now()]);
    $admin->assignRole('Admin');

    $response = $this->actingAs($admin)->post('/admin/users', [
        'name' => 'Editor Baru',
        'email' => 'editor@example.com',
        'password' => 'password',
        'password_confirmation' => 'password',
        'roles' => ['Editor'],
    ]);

    $response->assertRedirect('/admin/users');
    $this->assertDatabaseHas('users', ['email' => 'editor@example.com']);
    expect(User::query()->where('email', 'editor@example.com')->firstOrFail()->hasRole('Editor'))->toBeTrue();
});
