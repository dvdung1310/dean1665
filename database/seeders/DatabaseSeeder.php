<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        User::updateOrCreate(
            ['email' => 'admin@nongsanviet.vn'],
            ['name' => 'Quản trị viên', 'password' => Hash::make('Admin@123'), 'is_admin' => true]
        );

        $this->call(NewsSeeder::class);
        $this->call(RolePermissionSeeder::class);
        $this->call(FeatureGroupSeeder::class);
    }
}
