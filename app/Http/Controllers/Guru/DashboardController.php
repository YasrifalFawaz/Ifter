<?php

namespace App\Http\Controllers\Guru;

use App\Http\Controllers\Controller;
use App\Support\AgendaSupervisi;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    /**
     * Display the Guru dashboard.
     */
    public function index(Request $request, AgendaSupervisi $agenda): View
    {
        $teacher = $request->user();

        return view('guru.dashboard', [
            'currentAttendance' => $teacher->rekapKehadiran()->where('tahun', now()->year)->where('periode_bulan', now()->month)->first(),
            'materials' => $teacher->bahanAjar()->count(),
            'pending' => $teacher->penugasanDiterima()->where('jenis', 'Penugasan Tambahan')
                ->whereNull('feedback_kepsek')->whereNull('bukti_url')->count(),
            'entries' => $teacher->jurnalHarian()->latest('tanggal')->latest('id')->limit(4)->get(),
            'period' => $agenda->period(),
            'events' => $agenda->upcoming($teacher->id),
        ]);
    }

    /**
     * Display a specific Guru sidebar module.
     */
    public function module(string $module): View
    {
        $modules = $this->modules();

        if (! array_key_exists($module, $modules)) {
            abort(404);
        }

        return view('guru.module', [
            'slug' => $module,
            'module' => $modules[$module],
        ]);
    }

    /**
     * Get the list of Guru modules defined in the PRD.
     *
     * @return array<string, array{title: string, category: string, description: string}>
     */
    private function modules(): array
    {
        return [
            'jurnal-harian' => [
                'title' => 'Jurnal Harian',
                'category' => 'Aktivitas Mengajar',
                'description' => 'Formulir pencatatan aktivitas mengajar harian berupa input teks uraian kegiatan dan tanggal.',
            ],
            'bahan-ajar' => [
                'title' => 'Upload Bahan Ajar',
                'category' => 'Supervisi Akademik',
                'description' => 'Unggah file bahan ajar yang terhubung ke Dokumen Guru Kepala Sekolah dan komponen penilaian supervisi.',
            ],
            'penugasan-tambahan' => [
                'title' => 'Penugasan Tambahan',
                'category' => 'Penugasan',
                'description' => 'Daftar penugasan tambahan dari Kepala Sekolah (misal pembimbingan lomba) dan unggah bukti pelaksanaan.',
            ],
            'anekdot' => [
                'title' => 'Catatan Anekdot',
                'category' => 'Kesiswaan',
                'description' => 'Pencatatan kejadian khusus atau insidental terkait perilaku dan perkembangan siswa secara privat.',
            ],
            'presensi' => [
                'title' => 'Presensi / Rekap Kehadiran',
                'category' => 'Kedisiplinan',
                'description' => 'Input rekap kehadiran bulanan sebagai bagian administrasi kedisiplinan dan komponen penilaian.',
            ],
            'rekap-laporan' => [
                'title' => 'Rekap dan Laporan',
                'category' => 'Pelaporan',
                'description' => 'Lihat kehadiran, penugasan, hasil supervisi, dan jurnal harian Anda.',
            ],
        ];
    }
}
