<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

class RolePermissionSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $permissions = [
            'Manage users',
            'Manage email marketing',
            'Manage roles',
            'Manage contests',
            'Manage contest sites',
            'Publish contests',
            'Manage subscriptions',
            'Manage payments',
            'Manage advertisements',
            'Manage settings',
            'Manage SEO',
            'Manage API settings',
            'View reports',
        ];

        foreach ($permissions as $permission) {
            Permission::firstOrCreate(['name' => $permission]);
        }

        $roleMap = [
            'Super Admin' => $permissions,
            'Admin' => $permissions,
            'Editor' => ['Manage contests', 'Manage contest sites', 'Publish contests', 'Manage SEO'],
            'Moderator' => ['Manage contests', 'Manage contest sites'],
            'Subscriber' => [],
            'Free User' => [],
        ];

        foreach ($roleMap as $roleName => $rolePermissions) {
            Role::firstOrCreate(['name' => $roleName])->syncPermissions($rolePermissions);
        }
    }
}
