<?php

namespace Database\Seeders;

use App\Enums\UserRole;
use App\Models\CatatanAnekdot;
use App\Models\JurnalHarianGuru;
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
                'name' => 'Kepala Sekolah SDN 115 Turangga',
                'email' => 'kepsek@gmail.com',
                'role' => UserRole::Kepsek,
            ],
            [
                'name' => 'Guru A SDN 115 Turangga',
                'email' => 'gurua@gmail.com',
                'role' => UserRole::Guru,
            ],
            [
                'name' => 'Guru B SDN 115 Turangga',
                'email' => 'gurub@gmail.com',
                'role' => UserRole::Guru,
            ],
            [
                'name' => 'Staff Operator SDN 115 Turangga',
                'email' => 'operator@gmail.com',
                'role' => UserRole::Staff,
            ],
        ];

        $users = [];

        foreach ($accounts as $account) {
            $users[$account['email']] = User::query()->updateOrCreate(
                ['email' => $account['email']],
                [
                    'name' => $account['name'],
                    'role' => $account['role'],
                    'password' => 'password',
                    'email_verified_at' => now(),
                ],
            );
        }

        $guruA = $users['gurua@gmail.com'];

        JurnalHarianGuru::query()->firstOrCreate(
            [
                'guru_id' => $guruA->id,
                'tanggal' => '2026-12-01',
            ],
            [
                'isi_kegiatan' => 'Melaksanakan pembelajaran Matematika kelas 5A dan evaluasi latihan soal.',
            ],
        );

        CatatanAnekdot::query()->firstOrCreate(
            [
                'guru_id' => $guruA->id,
                'tanggal' => '2026-12-01',
                'nama_siswa' => 'Budi Santoso',
            ],
            [
                'kelas' => '5A',
                'uraian_kejadian' => 'Siswa aktif membantu teman kelompok memahami materi pecahan.',
                'tindak_lanjut' => 'Diberikan apresiasi positif di akhir pembelajaran.',
            ],
        );
    }
}
