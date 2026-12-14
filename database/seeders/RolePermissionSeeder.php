<?php

declare(strict_types=1);

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class RolePermissionSeeder extends Seeder
{
    public function run(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $permissions = [
            'users.view',
            'users.create',
            'users.update',
            'users.delete',
            'roles.view',
            'roles.update',
            'settings.manage',
            'entries.view',
            'entries.create',
            'entries.update',
            'entries.delete',
            'entries.publish',
            'entries.publish.others',
            'media.view',
            'media.create',
            'media.delete',
            'comments.moderate',
        ];

        foreach ($permissions as $permission) {
            Permission::query()->firstOrCreate(['name' => $permission, 'guard_name' => 'web']);
        }

        $admin = Role::query()->firstOrCreate(['name' => 'Admin', 'guard_name' => 'web']);
        $editor = Role::query()->firstOrCreate(['name' => 'Editor', 'guard_name' => 'web']);
        $author = Role::query()->firstOrCreate(['name' => 'Author', 'guard_name' => 'web']);
        $contributor = Role::query()->firstOrCreate(['name' => 'Contributor', 'guard_name' => 'web']);

        $admin->syncPermissions($permissions);
        $editor->syncPermissions([
            'entries.view',
            'entries.create',
            'entries.update',
            'entries.delete',
            'entries.publish',
            'entries.publish.others',
            'media.view',
            'media.create',
            'media.delete',
            'comments.moderate',
        ]);
        $author->syncPermissions([
            'entries.view',
            'entries.create',
            'entries.update',
            'entries.publish',
            'media.view',
            'media.create',
        ]);
        $contributor->syncPermissions([
            'entries.view',
            'entries.create',
            'media.view',
        ]);
    }
}
