<?php

namespace App\Http\Controllers\Guru;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\JurnalHarianGuru;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class JurnalHarianController extends Controller
{
    /**
     * Display the authenticated teacher's daily journal entries.
     */
    public function index(Request $request): View
    {
        Gate::authorize('create', JurnalHarianGuru::class);

        $entries = $request->user()
            ->jurnalHarian()
            ->latest('tanggal')
            ->latest('id')
            ->get();

        return view('guru.jurnal-harian.index', [
            'entries' => $entries,
        ]);
    }

    /**
     * Store a new daily journal entry for the authenticated teacher.
     */
    public function store(Request $request): RedirectResponse
    {
        Gate::authorize('create', JurnalHarianGuru::class);

        $validated = $this->validateJournal($request);

        $entry = $request->user()->jurnalHarian()->create($validated);

        AuditLog::record(
            action: 'jurnal_harian.created',
            auditable: $entry,
            newValues: [
                'tanggal' => $entry->tanggal->toDateString(),
            ],
        );

        return redirect()
            ->route('guru.jurnal-harian.index')
            ->with('status', 'Jurnal harian berhasil disimpan.');
    }

    /**
     * Update an existing daily journal entry owned by the authenticated teacher.
     */
    public function update(Request $request, JurnalHarianGuru $jurnalHarianGuru): RedirectResponse
    {
        Gate::authorize('update', $jurnalHarianGuru);

        $validated = $this->validateJournal($request);

        $oldTanggal = $jurnalHarianGuru->tanggal->toDateString();
        $jurnalHarianGuru->update($validated);

        AuditLog::record(
            action: 'jurnal_harian.updated',
            auditable: $jurnalHarianGuru,
            oldValues: ['tanggal' => $oldTanggal],
            newValues: ['tanggal' => $jurnalHarianGuru->tanggal->toDateString()],
        );

        return redirect()
            ->route('guru.jurnal-harian.index')
            ->with('status', 'Jurnal harian berhasil diperbarui.');
    }

    /**
     * Delete a daily journal entry owned by the authenticated teacher.
     */
    public function destroy(JurnalHarianGuru $jurnalHarianGuru): RedirectResponse
    {
        Gate::authorize('delete', $jurnalHarianGuru);

        AuditLog::record(
            action: 'jurnal_harian.deleted',
            auditable: $jurnalHarianGuru,
            oldValues: [
                'tanggal' => $jurnalHarianGuru->tanggal->toDateString(),
            ],
        );

        $jurnalHarianGuru->delete();

        return redirect()
            ->route('guru.jurnal-harian.index')
            ->with('status', 'Jurnal harian berhasil dihapus.');
    }

    /**
     * Validate daily journal input fields.
     *
     * @return array{tanggal: string, isi_kegiatan: string}
     */
    private function validateJournal(Request $request): array
    {
        return $request->validate(
            [
                'tanggal' => ['required', 'date'],
                'isi_kegiatan' => ['required', 'string'],
            ],
            [
                'tanggal.required' => 'Tanggal kegiatan wajib diisi.',
                'tanggal.date' => 'Format tanggal tidak valid.',
                'isi_kegiatan.required' => 'Uraian kegiatan wajib diisi.',
            ],
        );
    }
}
