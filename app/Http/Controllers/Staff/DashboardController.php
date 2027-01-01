<?php

namespace App\Http\Controllers\Staff;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    /**
     * Display the Staff Sekolah dashboard.
     */
    public function index(Request $request): View
    {
        $byType = $request->user()->penugasanDiterima()
            ->selectRaw('jenis, COUNT(*) as total, COUNT(bukti_url) as uploaded, COUNT(feedback_kepsek) as reviewed')
            ->selectRaw('COUNT(CASE WHEN bukti_url IS NOT NULL AND feedback_kepsek IS NULL THEN 1 END) as waiting')
            ->groupBy('jenis')
            ->orderBy('jenis')
            ->get();

        $total = $byType->sum('total');
        $waiting = $byType->sum('waiting');
        $reviewed = $byType->sum('reviewed');

        return view('staff.dashboard', [
            'byType' => $byType,
            'stats' => [
                'total' => $total,
                'belum_unggah' => $total - $waiting - $reviewed,
                'menunggu_feedback' => $waiting,
                'selesai_feedback' => $reviewed,
            ],
        ]);
    }
}
