<?php

namespace App\Http\Controllers\Guru;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\CatatanAnekdot;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class CatatanAnekdotController extends Controller
{
    /**
     * Display the authenticated teacher's anecdotal records.
     */
    public function index(Request $request): View
    {
        Gate::authorize('create', CatatanAnekdot::class);

        $records = $request->user()
            ->catatanAnekdot()
            ->latest('tanggal')
            ->latest('id')
            ->get();

        return view('guru.anekdot.index', [
            'records' => $records,
        ]);
    }

    /**
     * Store a newly created anecdotal record for the authenticated teacher.
     */
    public function store(Request $request): RedirectResponse
    {
        Gate::authorize('create', CatatanAnekdot::class);

        $validated = $request->validate(
            [
                'tanggal' => ['required', 'date'],
                'nama_siswa' => ['required', 'string', 'max:255'],
                'kelas' => ['required', 'string', 'max:32'],
                'uraian_kejadian' => ['required', 'string'],
                'tindak_lanjut' => ['required', 'string'],
            ],
            [
                'tanggal.required' => 'Tanggal kejadian wajib diisi.',
                'tanggal.date' => 'Format tanggal tidak valid.',
                'nama_siswa.required' => 'Nama siswa wajib diisi.',
                'kelas.required' => 'Kelas wajib diisi.',
                'uraian_kejadian.required' => 'Uraian kejadian wajib diisi.',
                'tindak_lanjut.required' => 'Tindak lanjut wajib diisi.',
            ],
        );

        $record = $request->user()->catatanAnekdot()->create($validated);

        AuditLog::record(
            action: 'catatan_anekdot.created',
            auditable: $record,
            newValues: [
                'nama_siswa' => $record->nama_siswa,
                'kelas' => $record->kelas,
                'tanggal' => $record->tanggal->toDateString(),
            ],
        );

        return redirect()
            ->route('guru.anekdot.index')
            ->with('status', 'Catatan anekdot berhasil disimpan.');
    }

    /**
     * Remove the specified anecdotal record if owned by the authenticated teacher.
     */
    public function destroy(CatatanAnekdot $catatanAnekdot): RedirectResponse
    {
        Gate::authorize('delete', $catatanAnekdot);

        AuditLog::record(
            action: 'catatan_anekdot.deleted',
            auditable: $catatanAnekdot,
            oldValues: [
                'nama_siswa' => $catatanAnekdot->nama_siswa,
                'kelas' => $catatanAnekdot->kelas,
                'tanggal' => $catatanAnekdot->tanggal->toDateString(),
            ],
        );

        $catatanAnekdot->delete();

        return redirect()
            ->route('guru.anekdot.index')
            ->with('status', 'Catatan anekdot berhasil dihapus.');
    }
}
