<?php

namespace App\Http\Controllers\Kepsek;

use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Models\CatatanAnekdot;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CatatanAnekdotController extends Controller
{
    /**
     * Display all teachers' anecdotal records for the Kepala Sekolah.
     */
    public function index(Request $request): View
    {
        $selectedGuruId = $request->integer('guru_id') ?: null;

        $records = CatatanAnekdot::query()
            ->with('guru')
            ->when($selectedGuruId, fn ($query, int $guruId) => $query->where('guru_id', $guruId))
            ->latest('tanggal')
            ->latest('id')
            ->get();

        $teachers = User::query()
            ->where('role', UserRole::Guru)
            ->orderBy('name')
            ->get(['id', 'name', 'nuptk']);

        return view('kepsek.anekdot.index', [
            'records' => $records,
            'teachers' => $teachers,
            'selectedGuruId' => $selectedGuruId,
        ]);
    }
}
