<?php

namespace Database\Seeders;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $accounts = [
            [
                'nuptk' => '197001011995011001',
                'name' => 'Kepala Sekolah SDN 115 Turangga',
                'email' => 'kepsek@sdn115turangga.sch.id',
                'role' => UserRole::Kepsek,
            ],
            [
                'nuptk' => '198505152010012002',
                'name' => 'Guru SDN 115 Turangga',
                'email' => 'guru@sdn115turangga.sch.id',
                'role' => UserRole::Guru,
            ],
            [
                'nuptk' => '199203102019031003',
                'name' => 'Staff Operator SDN 115 Turangga',
                'email' => 'operator@sdn115turangga.sch.id',
                'role' => UserRole::Staff,
            ],
        ];

        foreach ($accounts as $account) {
            User::query()->updateOrCreate(
                ['nuptk' => $account['nuptk']],
                [
                    'name' => $account['name'],
                    'email' => $account['email'],
                    'role' => $account['role'],
                    'password' => 'password',
                    'email_verified_at' => now(),
                ],
            );
        }
    }
}
