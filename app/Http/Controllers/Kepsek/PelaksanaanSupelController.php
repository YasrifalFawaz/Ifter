<?php

namespace App\Http\Controllers\Kepsek;

use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\JadwalSupervisi;
use App\Models\PenilaianGuru;
use App\Models\User;
use App\Support\SupelInstruments;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class PelaksanaanSupelController extends Controller
{
    /**
     * Display the list of supervision schedules for Pelaksanaan Supel.
     */
    public function index(Request $request): View
    {
        Gate::authorize('manage', PenilaianGuru::class);

        $selectedGuruId = $request->integer('guru_id') ?: null;
        $selectedSemester = trim((string) $request->string('semester'));

        $schedules = JadwalSupervisi::query()
            ->with(['guru', 'penilaian'])
            ->when($selectedGuruId !== null, fn (Builder $q) => $q->where('guru_id', $selectedGuruId))
            ->when($selectedSemester !== '', fn (Builder $q) => $q->where('semester', $selectedSemester))
            ->orderByDesc('tanggal_supervisi')
            ->paginate(15)
            ->withQueryString();

        $teachers = User::query()
            ->where('role', UserRole::Guru)
            ->orderBy('name')
            ->get(['id', 'name', 'email']);

        return view('kepsek.pelaksanaan-supel.index', [
            'schedules' => $schedules,
            'teachers' => $teachers,
            'selectedGuruId' => $selectedGuruId,
            'selectedSemester' => $selectedSemester,
        ]);
    }

    /**
     * Display the 3-part Supel evaluation form for a supervision schedule.
     */
    public function show(JadwalSupervisi $jadwalSupervisi): View
    {
        Gate::authorize('manage', PenilaianGuru::class);

        $jadwalSupervisi->load(['guru', 'penilaian']);

        return view('kepsek.pelaksanaan-supel.show', [
            'jadwal' => $jadwalSupervisi,
            'penilaian' => $jadwalSupervisi->penilaian,
            'perencanaanItems' => SupelInstruments::perencanaanItems(),
            'prosesGroups' => SupelInstruments::prosesGroups(),
            'penilaianItems' => SupelInstruments::penilaianItems(),
            'kondisiDokumenOptions' => SupelInstruments::kondisiDokumenOptions(),
            'kondisiProsesOptions' => SupelInstruments::kondisiProsesOptions(),
        ]);
    }

    /**
     * Save or update the 3-part Supel evaluation scores for a supervision schedule.
     */
    public function save(Request $request, JadwalSupervisi $jadwalSupervisi): RedirectResponse
    {
        Gate::authorize('manage', PenilaianGuru::class);

        $validated = $request->validate([
            'mapel' => ['nullable', 'string', 'max:100'],
            'nilai_kehadiran' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'nilai_tambahan' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'catatan_kepsek' => ['nullable', 'string'],

            'perencanaan_scores' => ['required', 'array'],
            'perencanaan_scores.*' => ['required', 'integer', 'min:0', 'max:4'],
            'perencanaan_deskripsi' => ['nullable', 'array'],
            'perencanaan_catatan' => ['nullable', 'string'],
            'perencanaan_tindak_lanjut' => ['nullable', 'string'],

            'proses_scores' => ['required', 'array'],
            'proses_scores.*' => ['required', 'integer', 'min:0', 'max:4'],
            'proses_deskripsi' => ['nullable', 'array'],
            'proses_catatan' => ['nullable', 'string'],
            'proses_tindak_lanjut' => ['nullable', 'string'],

            'penilaian_scores' => ['required', 'array'],
            'penilaian_scores.*' => ['required', 'integer', 'min:0', 'max:4'],
            'penilaian_deskripsi' => ['nullable', 'array'],
            'penilaian_catatan' => ['nullable', 'string'],
            'penilaian_tindak_lanjut' => ['nullable', 'string'],
        ]);

        $perencanaanResult = SupelInstruments::calculateScore(
            $validated['perencanaan_scores'],
            count(SupelInstruments::perencanaanItems()),
        );
        $prosesResult = SupelInstruments::calculateScore(
            $validated['proses_scores'],
            48,
        );
        $penilaianResult = SupelInstruments::calculateScore(
            $validated['penilaian_scores'],
            count(SupelInstruments::penilaianItems()),
        );

        $penilaian = PenilaianGuru::query()->updateOrCreate(
            ['jadwal_supervisi_id' => $jadwalSupervisi->id],
            [
                'guru_id' => $jadwalSupervisi->guru_id,
                'mapel' => $validated['mapel'] ?? null,
                'nilai_perencanaan' => $perencanaanResult['nilai'],
                'nilai_proses' => $prosesResult['nilai'],
                'nilai_penilaian' => $penilaianResult['nilai'],
                'skor_perencanaan' => $perencanaanResult['sp'],
                'skor_proses' => $prosesResult['sp'],
                'skor_penilaian' => $penilaianResult['sp'],
                'nilai_bahan_ajar' => $perencanaanResult['nilai'],
                'nilai_kbm' => $prosesResult['nilai'],
                'nilai_kehadiran' => (float) ($validated['nilai_kehadiran'] ?? 0),
                'nilai_tambahan' => (float) ($validated['nilai_tambahan'] ?? 0),
                'catatan_kepsek' => $validated['catatan_kepsek'] ?? null,
                'detail_perencanaan' => [
                    'scores' => $this->normalizeScores($validated['perencanaan_scores'], 16),
                    'deskripsi' => $validated['perencanaan_deskripsi'] ?? [],
                    'catatan' => $validated['perencanaan_catatan'] ?? null,
                    'tindak_lanjut' => $validated['perencanaan_tindak_lanjut'] ?? null,
                ],
                'detail_proses' => [
                    'scores' => $this->normalizeScores($validated['proses_scores'], 48),
                    'deskripsi' => $validated['proses_deskripsi'] ?? [],
                    'catatan' => $validated['proses_catatan'] ?? null,
                    'tindak_lanjut' => $validated['proses_tindak_lanjut'] ?? null,
                ],
                'detail_penilaian' => [
                    'scores' => $this->normalizeScores($validated['penilaian_scores'], 10),
                    'deskripsi' => $validated['penilaian_deskripsi'] ?? [],
                    'catatan' => $validated['penilaian_catatan'] ?? null,
                    'tindak_lanjut' => $validated['penilaian_tindak_lanjut'] ?? null,
                ],
            ],
        );

        AuditLog::record(
            action: 'supel.saved',
            auditable: $penilaian,
            newValues: [
                'guru_id' => $jadwalSupervisi->guru_id,
                'nilai_perencanaan' => $perencanaanResult['nilai'],
                'nilai_proses' => $prosesResult['nilai'],
                'nilai_penilaian' => $penilaianResult['nilai'],
            ],
        );

        return redirect()
            ->route('kepsek.pelaksanaan-supel.show', $jadwalSupervisi)
            ->with('status', 'Hasil Pelaksanaan Supervisi (3 instrumen) berhasil disimpan.');
    }

    /**
     * Normalize integer score map for items 1..N.
     *
     * @param  array<int|string, int|string>  $rawScores
     * @return array<int, int>
     */
    private function normalizeScores(array $rawScores, int $count): array
    {
        $normalized = [];

        for ($i = 1; $i <= $count; $i++) {
            $normalized[$i] = max(0, min(4, (int) ($rawScores[$i] ?? $rawScores[(string) $i] ?? 0)));
        }

        return $normalized;
    }
}
