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
            'Manage roles',
            'Manage contests',
            'Publish contests',
            'Manage subscriptions',
            'Manage payments',
            'Manage settings',
            'Manage SEO',
            'Manage scraping sources',
            'Manage API settings',
            'View reports',
        ];

        foreach ($permissions as $permission) {
            Permission::firstOrCreate(['name' => $permission]);
        }

        $roleMap = [
            'Super Admin' => $permissions,
            'Admin' => $permissions,
            'Editor' => ['Manage contests', 'Publish contests', 'Manage SEO'],
            'Moderator' => ['Manage contests', 'Manage scraping sources'],
            'Subscriber' => [],
            'Free User' => [],
        ];

        foreach ($roleMap as $roleName => $rolePermissions) {
            Role::firstOrCreate(['name' => $roleName])->syncPermissions($rolePermissions);
        }
    }
}
