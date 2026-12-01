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
                'nuptk' => '197001011995011001',
                'name' => 'Kepala Sekolah SDN 115 Turangga',
                'email' => 'kepsek@sdn115turangga.sch.id',
                'role' => UserRole::Kepsek,
            ],
            [
                'nuptk' => '198505152010012002',
                'name' => 'Guru A SDN 115 Turangga',
                'email' => 'guru.a@sdn115turangga.sch.id',
                'role' => UserRole::Guru,
            ],
            [
                'nuptk' => '198708202012012004',
                'name' => 'Guru B SDN 115 Turangga',
                'email' => 'guru.b@sdn115turangga.sch.id',
                'role' => UserRole::Guru,
            ],
            [
                'nuptk' => '199203102019031003',
                'name' => 'Staff Operator SDN 115 Turangga',
                'email' => 'operator@sdn115turangga.sch.id',
                'role' => UserRole::Staff,
            ],
        ];

        $users = [];

        foreach ($accounts as $account) {
            $users[$account['nuptk']] = User::query()->updateOrCreate(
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

        $guruA = $users['198505152010012002'];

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
