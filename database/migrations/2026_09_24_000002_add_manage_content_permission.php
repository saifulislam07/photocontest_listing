<?php

use Illuminate\Database\Migrations\Migration;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

/**
 * Categories, countries, menus, blog posts and pages get admin screens, gated
 * by a new "Manage content" permission.
 *
 * Granted here rather than by re-running RolePermissionSeeder: the seeder
 * syncs each role to its list, which would also undo any permission changes
 * made to roles on a live site.
 */
return new class extends Migration
{
    private const PERMISSION = 'Manage content';

    private const ROLES = ['Super Admin', 'Admin', 'Editor'];

    public function up(): void
    {
        $permission = Permission::firstOrCreate(['name' => self::PERMISSION, 'guard_name' => 'web']);

        foreach (self::ROLES as $name) {
            Role::where('name', $name)->where('guard_name', 'web')->first()?->givePermissionTo($permission);
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    public function down(): void
    {
        Permission::where('name', self::PERMISSION)->delete();

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
};
