<?php

namespace App\Http\Controllers\Kepsek;

use App\Http\Controllers\Controller;
use Illuminate\View\View;

class DashboardController extends Controller
{
    /**
     * Display the Kepala Sekolah dashboard.
     */
    public function index(): View
    {
        return view('kepsek.dashboard', [
            'modules' => $this->modules(),
        ]);
    }

    /**
     * Display a specific Kepala Sekolah sidebar module.
     */
    public function module(string $module): View
    {
        $modules = $this->modules();

        if (! array_key_exists($module, $modules)) {
            abort(404);
        }

        return view('kepsek.module', [
            'slug' => $module,
            'module' => $modules[$module],
        ]);
    }

    /**
     * Get the list of Kepala Sekolah modules defined in the PRD.
     *
     * @return array<string, array{title: string, category: string, description: string}>
     */
    private function modules(): array
    {
        return [
            'data-pegawai' => [
                'title' => 'Data Pegawai',
                'category' => 'Manajemen Akun',
                'description' => 'Manajemen CRUD data pegawai (nama, NUPTK, email, password) dan pengaturan role (maksimal 15 akun).',
            ],
            'jadwal-supervisi' => [
                'title' => 'Jadwal Supervisi',
                'category' => 'Program dan Jadwal',
                'description' => 'Input jadwal supervisi kelas (6 bulan sekali) berdasarkan hasil rapat bersama dewan guru.',
            ],
            'penugasan' => [
                'title' => 'Penugasan',
                'category' => 'Program dan Jadwal',
                'description' => 'Membuat mandat tugas rutin sesuai SOP serta penugasan tambahan guru seperti pembimbingan lomba.',
            ],
            'pelaksanaan-supel' => [
                'title' => 'Pelaksanaan Supel',
                'category' => 'Supervisi & Penilaian',
                'description' => 'Evaluasi dan penilaian khusus guru (6 bulan sekali): bahan ajar, KBM, kehadiran, dan nilai tambahan.',
            ],
            'dokumen-guru' => [
                'title' => 'Dokumen Guru',
                'category' => 'Supervisi & Penilaian',
                'description' => 'Repositori untuk meninjau dan memeriksa perangkat atau bahan ajar yang diunggah oleh masing-masing guru.',
            ],
            'anekdot' => [
                'title' => 'Catatan Anekdot',
                'category' => 'Monitoring Siswa',
                'description' => 'Memantau catatan kejadian khusus atau insidental siswa yang diinput oleh masing-masing guru.',
            ],
            'rekap-laporan' => [
                'title' => 'Rekap dan Laporan',
                'category' => 'Pelaporan',
                'description' => 'Menampilkan dan mengekspor (PDF/Excel) rekap kehadiran pegawai, nilai supervisi guru, dan feedback staff.',
            ],
            'arsip' => [
                'title' => 'Arsip',
                'category' => 'Pengarsipan',
                'description' => 'Penyimpanan terstruktur seluruh dokumen audit yang telah selesai per semester dan tahun ajaran.',
            ],
            'audit-trail' => [
                'title' => 'Audit Trail',
                'category' => 'Keamanan & Audit',
                'description' => 'Catatan aktivitas permanen (login, gagal login, perubahan kata sandi, dan aksi data sensitif).',
            ],
        ];
    }
}
