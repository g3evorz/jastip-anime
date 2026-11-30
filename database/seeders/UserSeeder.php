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
            ['email' => 'penjual@jastip.test'],
            [
                'name' => 'Penjual Merch JP',
                'password' => Hash::make('password'),
                'role' => 'penjual',
            ]
        );

        User::updateOrCreate(
            ['email' => 'penjual2@jastip.test'],
            [
                'name' => 'Penjual Merch JP 02',
                'password' => Hash::make('password'),
                'role' => 'penjual',
            ]
        );

        User::updateOrCreate(
            ['email' => 'pembeli@jastip.test'],
            [
                'name' => 'Pembeli Anime',
                'password' => Hash::make('password'),
                'role' => 'pembeli',
            ]
        );
    }
}
