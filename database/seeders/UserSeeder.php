<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class UserSeeder extends Seeder
{
    public function run(): void
    {
        $accounts = [
            [
                'user_code' => 'USR-001',
                'full_name' => 'Admin UKM Band',
                'email' => 'admin@ukmbandbinus.org',
                'nim' => null,
                'whatsapp' => '081200000001',
                'role' => 'ADMIN',
                'account_status' => 'ACTIVE',
            ],
            [
                'user_code' => 'STF-001',
                'full_name' => 'Budi Santoso',
                'email' => 'budi@ukmbandbinus.org',
                'nim' => '2602000001',
                'whatsapp' => '081200000002',
                'role' => 'STAFF',
                'account_status' => 'ACTIVE',
            ],
            [
                'user_code' => 'STF-002',
                'full_name' => 'Dika Pratama',
                'email' => 'dika@ukmbandbinus.org',
                'nim' => '2602000002',
                'whatsapp' => '081200000003',
                'role' => 'STAFF',
                'account_status' => 'ACTIVE',
            ],
            [
                'user_code' => 'STF-003',
                'full_name' => 'Andi Nugroho',
                'email' => 'andi@ukmbandbinus.org',
                'nim' => '2602000003',
                'whatsapp' => '081200000004',
                'role' => 'STAFF',
                'account_status' => 'ACTIVE',
            ],
            [
                'user_code' => 'MBR-001',
                'full_name' => 'Raka Wijaya',
                'email' => 'raka@binus.ac.id',
                'nim' => '2702000101',
                'whatsapp' => '081200000101',
                'role' => 'USER',
                'account_status' => 'ACTIVE',
            ],
            [
                'user_code' => 'MBR-002',
                'full_name' => 'Salsa Rahma',
                'email' => 'salsa@binus.ac.id',
                'nim' => '2702000102',
                'whatsapp' => '081200000102',
                'role' => 'USER',
                'account_status' => 'INACTIVE',
            ],
        ];

        foreach ($accounts as $data) {
            User::updateOrCreate(
                ['email' => $data['email']],
                array_merge($data, ['password' => Hash::make('password123')])
            );
        }
    }
}
