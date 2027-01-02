<?php

namespace App\Http\Controllers\Kepsek;

use App\Http\Controllers\Controller;
use App\Models\JurnalHarianGuru;
use App\Support\AgendaSupervisi;
use App\Support\RekapGuru;
use App\Support\RekapJurnal;
use App\Support\RekapSupel;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    /**
     * Display the Kepala Sekolah dashboard.
     */
    public function index(Request $request, RekapGuru $report, RekapJurnal $journals, RekapSupel $supervision, AgendaSupervisi $agenda): View
    {
        $filters = $request->validate(['tanggal' => ['nullable', 'date_format:Y-m-d']]);
        $journal = $journals->build($filters);
        $period = $agenda->period();

        return view('kepsek.dashboard', [
            'attendance' => $report->build(),
            'journalStats' => $journal['stats'],
            'date' => $journal['date'],
            'entries' => JurnalHarianGuru::query()->with('guru:id,name')
                ->whereIn('guru_id', $journal['rows']->pluck('id')->filter())
                ->whereDate('tanggal', $journal['date'])->latest('id')->limit(4)->get(),
            'period' => $period,
            'supervision' => $supervision->build($period)['stats'],
            'events' => $agenda->upcoming(),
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
                'description' => 'Manajemen CRUD data pegawai (nama, email, password) dan pengaturan role.',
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
        ];
    }
}
