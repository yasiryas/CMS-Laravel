<?php

declare(strict_types=1);

use App\Models\Menu;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function (): void {
    $this->seed(RolePermissionSeeder::class);
});

test('admin can create menu and add url item', function (): void {
    $admin = User::factory()->create();
    $admin->assignRole('Admin');

    $this->actingAs($admin)
        ->post(route('admin.menus.store'), ['name' => 'Header', 'handle' => 'header', 'location' => 'header'])
        ->assertRedirect();

    $menu = Menu::query()->firstOrFail();

    $this->actingAs($admin)
        ->post(route('admin.menus.items.store', $menu), [
            'label' => 'Beranda',
            'type' => 'url',
            'url' => '/',
            'target' => '_self',
            'sort_order' => 1,
            'is_active' => true,
        ])
        ->assertRedirect();

    expect($menu->items()->count())->toBe(1);
});

test('admin can reorder menu items', function (): void {
    $admin = User::factory()->create();
    $admin->assignRole('Admin');
    $menu = Menu::query()->create(['name' => 'Header', 'handle' => 'header']);
    $a = $menu->items()->create(['label' => 'A', 'type' => 'url', 'url' => '/a', 'sort_order' => 0]);
    $b = $menu->items()->create(['label' => 'B', 'type' => 'url', 'url' => '/b', 'sort_order' => 1]);

    $this->actingAs($admin)
        ->put(route('admin.menus.items.reorder', $menu), ['ids' => [$b->id, $a->id]])
        ->assertRedirect();

    expect($a->refresh()->sort_order)->toBe(1)
        ->and($b->refresh()->sort_order)->toBe(0);
});

test('menu editor exposes nested items in their existing order', function (): void {
    $admin = User::factory()->create();
    $admin->assignRole('Admin');
    $menu = Menu::query()->create(['name' => 'Header', 'handle' => 'header', 'location' => 'header']);
    $parent = $menu->items()->create([
        'label' => 'Informasi',
        'type' => 'url',
        'url' => '/informasi',
        'sort_order' => 0,
    ]);
    $firstChild = $menu->items()->create([
        'parent_id' => $parent->id,
        'label' => 'Dokter',
        'type' => 'url',
        'url' => '/dokter',
        'sort_order' => 0,
    ]);
    $secondChild = $menu->items()->create([
        'parent_id' => $parent->id,
        'label' => 'Layanan',
        'type' => 'url',
        'url' => '/layanan',
        'sort_order' => 1,
    ]);

    $this->actingAs($admin)
        ->get(route('admin.menus.edit', $menu))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('admin/menus/edit')
            ->where('items.0.id', $parent->id)
            ->where('items.0.children.0.id', $firstChild->id)
            ->where('items.0.children.0.url', '/dokter')
            ->where('items.0.children.1.id', $secondChild->id)
            ->where('items.0.children.1.url', '/layanan'));
});
