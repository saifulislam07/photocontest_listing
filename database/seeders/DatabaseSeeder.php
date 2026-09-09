<?php

namespace Database\Seeders;

use App\Models\User;
// use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $this->call([
            RolePermissionSeeder::class,
            PlatformDemoSeeder::class,
        ]);

        $user = User::updateOrCreate([
            'email' => 'admin@gmail.com',
        ], [
            'name' => 'Test User',
            'password' => Hash::make('111111'),
        ]);

        $user->assignRole('Super Admin');
    }
}
