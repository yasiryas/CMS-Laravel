<?php

declare(strict_types=1);

use App\Models\ActivityLog;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Support\Facades\Hash;

beforeEach(function (): void {
    $this->seed(RolePermissionSeeder::class);
});

test('auth events are recorded in activity log', function (): void {
    $user = User::factory()->create([
        'email' => 'admin@example.com',
        'password' => Hash::make('password'),
        'email_verified_at' => now(),
    ]);
    $user->assignRole('Admin');

    $this->post('/login', [
        'email' => 'admin@example.com',
        'password' => 'password',
    ])->assertRedirect();

    $this->assertAuthenticatedAs($user);
    expect(ActivityLog::query()->where('action', 'login')->where('user_id', $user->id)->exists())->toBeTrue();

    $this->post('/logout')->assertRedirect();
    expect(ActivityLog::query()->where('action', 'logout')->where('user_id', $user->id)->exists())->toBeTrue();
});

test('failed login is recorded in activity log', function (): void {
    User::factory()->create([
        'email' => 'admin@example.com',
        'password' => Hash::make('password'),
        'email_verified_at' => now(),
    ]);

    $this->from('/login')->post('/login', [
        'email' => 'admin@example.com',
        'password' => 'wrong-password',
    ])->assertRedirect('/login');

    $this->assertGuest();
    expect(ActivityLog::query()->where('action', 'login_failed')->exists())->toBeTrue();
});
