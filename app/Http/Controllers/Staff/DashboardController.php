<?php

namespace App\Http\Controllers\Staff;

use App\Http\Controllers\Controller;
use Illuminate\View\View;

class DashboardController extends Controller
{
    /**
     * Display the Staff Sekolah dashboard.
     */
    public function index(): View
    {
        return view('staff.dashboard', [
            'modules' => $this->modules(),
        ]);
    }

    /**
     * Display a specific Staff Sekolah sidebar module.
     */
    public function module(string $module): View
    {
        $modules = $this->modules();

        if (! array_key_exists($module, $modules)) {
            abort(404);
        }

        return view('staff.module', [
            'slug' => $module,
            'module' => $modules[$module],
        ]);
    }

    /**
     * Get the list of Staff Sekolah modules defined in the PRD.
     *
     * @return array<string, array{title: string, category: string, description: string}>
     */
    private function modules(): array
    {
        return [
            'penugasan' => [
                'title' => 'Penugasan',
                'category' => 'Tugas & SOP',
                'description' => 'Daftar tugas rutin sesuai SOP (Operator/Layanan Khusus) serta unggah bukti kegiatan yang dikerjakan.',
            ],
            'pemeriksaan-jurnal' => [
                'title' => 'Pemeriksaan Jurnal',
                'category' => 'Evaluasi & Feedback',
                'description' => 'Daftar kegiatan yang dilaporkan beserta bukti unggahan dan catatan feedback dari Kepala Sekolah.',
            ],
            'presensi' => [
                'title' => 'Presensi / Rekap Kehadiran',
                'category' => 'Kedisiplinan',
                'description' => 'Input rekap kehadiran secara berkala setiap 1 bulan sekali.',
            ],
            'rekap-laporan' => [
                'title' => 'Rekap dan Laporan',
                'category' => 'Pelaporan',
                'description' => 'Ringkasan laporan kegiatan bulanan, bukti unggahan, feedback Kepala Sekolah, dan rekap kehadiran (PDF/Excel).',
            ],
        ];
    }
}
