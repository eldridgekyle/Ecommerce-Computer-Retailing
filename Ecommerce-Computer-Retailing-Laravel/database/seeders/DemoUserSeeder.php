<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DemoUserSeeder extends Seeder
{
    public function run(): void
    {
        User::updateOrCreate(
            ['email' => 'admin@siliconvault.com'],
            ['full_name' => 'SiliconVault Admin', 'password_hash' => Hash::make('admin123'), 'role' => 'admin'],
        );

        User::updateOrCreate(
            ['email' => 'user@siliconvault.com'],
            ['full_name' => 'Sample Customer', 'password_hash' => Hash::make('user123'), 'role' => 'customer'],
        );
    }
}
