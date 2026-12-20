<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class UserSeeder extends Seeder
{
    /**
     * Run the database seeds - Admin & Property Agents for Alam Sari Properti.
     */
    public function run(): void
    {
        // Admin Utama
        User::updateOrCreate(
            ['email' => 'admin@alamsari.com'],
            [
                'name' => 'Admin Alam Sari',
                'email_verified_at' => now(),
                'password' => Hash::make('admin123'),
                'role' => 'admin',
                'bank_account' => 'BCA 1234567890',
            ]
        );

        // Agen Properti Freelance (Komisi 5%)
        $agents = [
            [
                'name' => 'Budi Santoso',
                'email' => 'budi@alamsari.com',
                'bank_account' => 'BCA 8210456781',
            ],
            [
                'name' => 'Siti Nurhaliza',
                'email' => 'siti@alamsari.com',
                'bank_account' => 'Mandiri 130004567892',
            ],
            [
                'name' => 'Ahmad Fauzi',
                'email' => 'ahmad@alamsari.com',
                'bank_account' => 'BNI 0456789123',
            ],
            [
                'name' => 'Dewi Sartika',
                'email' => 'dewi@alamsari.com',
                'bank_account' => 'BRI 012301045678504',
            ],
            [
                'name' => 'Rizky Pratama',
                'email' => 'rizky@alamsari.com',
                'bank_account' => 'BCA 8210456785',
            ],
            [
                'name' => 'Diana Putri',
                'email' => 'diana@alamsari.com',
                'bank_account' => 'Mandiri 130004567896',
            ],
            [
                'name' => 'Eko Wijaya',
                'email' => 'eko@alamsari.com',
                'bank_account' => 'BNI 0456789127',
            ],
        ];

        foreach ($agents as $agent) {
            User::updateOrCreate(
                ['email' => $agent['email']],
                [
                    'name' => $agent['name'],
                    'email_verified_at' => now(),
                    'password' => Hash::make('agen123'),
                    'role' => 'agen',
                    'bank_account' => $agent['bank_account'],
                ]
            );
        }

        $this->command->info('Users seeded: 1 admin + '.count($agents).' agen properti.');
    }
}
