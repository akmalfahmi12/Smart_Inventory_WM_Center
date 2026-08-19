<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class UserSeeder extends Seeder
{
    public function run(): void
    {
        User::updateOrCreate(
        ['email' => 'admin@wmcenter.com'],
        [
            'name' => 'Admin WM',
            'password' => Hash::make('password'),
            'role' => 'admin',
            'cabang' => 'WM Center Kuningan',
            'status' => 'aktif',
        ]
    );

    User::updateOrCreate(
        ['email' => 'user@wmcenter.com'],
        [
            'name' => 'User WM',
            'password' => Hash::make('password'),
            'role' => 'user',
            'cabang' => 'WM Center Kuningan',
            'status' => 'aktif',
        ]
    );
    }
}