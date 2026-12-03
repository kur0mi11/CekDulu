<?php

namespace Database\Seeders;

use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class UserSeeder extends Seeder
{
    public function run(): void
    {
        $roles = [
            'Admin'    => Role::firstOrCreate(['name' => 'Admin'])->id,
            'Verifier' => Role::firstOrCreate(['name' => 'Verifier'])->id,
            'User'     => Role::firstOrCreate(['name' => 'User'])->id,
        ];

        $accounts = [
            [
                'email' => 'admin@cekdulu.com',
                'name' => 'Admin Utama',
                'role' => 'Admin',
            ],
            [
                'email' => 'verifier@cekdulu.com',
                'name' => 'Tim Verifikasi',
                'role' => 'Verifier',
            ],
            [
                'email' => 'user@cekdulu.com',
                'name' => 'Masyarakat Pelapor',
                'role' => 'User',
            ],
        ];

        foreach ($accounts as $account) {
            User::firstOrCreate(
                ['email' => $account['email']],
                [
                    'name' => $account['name'],
                    'password' => Hash::make('password'),
                    'role_id' => $roles[$account['role']],
                ]
            );
        }
    }
}