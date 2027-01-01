<?php

namespace App\Http\Controllers;

use App\Enums\UserRole;
use App\Models\JadwalSupervisi;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class JadwalSupervisiController extends Controller
{
    /**
     * Display the supervision schedule management page.
     */
    public function index(Request $request): View
    {
        $selectedSemester = trim((string) $request->string('semester'));
        $selectedTahunAjaran = trim((string) $request->string('tahun_ajaran'));
        $selectedGuruId = $request->integer('guru_id') ?: null;

        $schedules = JadwalSupervisi::query()
            ->with(['guru', 'penilaian', 'tahapan:id,jadwal_supervisi_id,jenis,tanggal_pelaksanaan'])
            ->when($selectedSemester !== '', fn (Builder $q) => $q->where('semester', $selectedSemester))
            ->when($selectedTahunAjaran !== '', fn (Builder $q) => $q->where('tahun_ajaran', $selectedTahunAjaran))
            ->when($selectedGuruId !== null, fn (Builder $q) => $q->where('guru_id', $selectedGuruId))
            ->orderByDesc('tanggal_supervisi')
            ->paginate(15)
            ->withQueryString();

        $teachers = User::query()
            ->where('role', UserRole::Guru)
            ->orderBy('name')
            ->get(['id', 'name', 'email']);

        $tahunAjaranList = JadwalSupervisi::query()
            ->select('tahun_ajaran')
            ->distinct()
            ->orderByDesc('tahun_ajaran')
            ->pluck('tahun_ajaran');

        $totalSchedules = JadwalSupervisi::query()->count();
        $evaluatedCount = JadwalSupervisi::query()->whereHas('penilaian')->count();

        return view('kepsek.jadwal-supervisi.index', [
            'schedules' => $schedules,
            'teachers' => $teachers,
            'semesters' => ['Ganjil', 'Genap'],
            'tahunAjaranList' => $tahunAjaranList,
            'selectedSemester' => $selectedSemester,
            'selectedTahunAjaran' => $selectedTahunAjaran,
            'selectedGuruId' => $selectedGuruId,
            'stats' => [
                'total' => $totalSchedules,
                'sudah_dinilai' => $evaluatedCount,
                'belum_dinilai' => $totalSchedules - $evaluatedCount,
            ],
        ]);
    }

    /**
     * Store a newly created supervision schedule.
     */
    public function store(Request $request): RedirectResponse
    {
        $validated = $this->validateSchedule($request);

        JadwalSupervisi::create($validated);

        return to_route('jadwal-supervisi.index')
            ->with('status', 'Jadwal supervisi berhasil ditambahkan.');
    }

    /**
     * Update an existing supervision schedule.
     */
    public function update(Request $request, JadwalSupervisi $jadwalSupervisi): RedirectResponse
    {
        $validated = $this->validateSchedule($request);

        if ((int) $validated['guru_id'] !== $jadwalSupervisi->guru_id
            && ($jadwalSupervisi->tahapan()->exists() || $jadwalSupervisi->penilaian()->exists())) {
            return to_route('jadwal-supervisi.index')->with('error', 'Guru tidak dapat diganti setelah supervisi dimulai.');
        }

        DB::transaction(function () use ($jadwalSupervisi, $validated): void {
            $schedule = JadwalSupervisi::query()->lockForUpdate()->findOrFail($jadwalSupervisi->id);
            $schedule->update($validated);
            $result = $schedule->penilaian;
            foreach ($schedule->tahapan as $stage) {
                $date = $schedule->tanggalTahap($stage->jenis)->toDateString();
                $stage->update(['tanggal_pelaksanaan' => $date]);
                if ($result) {
                    $field = 'detail_'.$stage->jenis;
                    $result->{$field} = array_replace($result->{$field} ?? [], ['tanggal_pelaksanaan' => $date]);
                }
            }
            $result?->save();
        });

        return to_route('jadwal-supervisi.index')
            ->with('status', 'Jadwal supervisi berhasil diperbarui.');
    }

    /**
     * Remove a supervision schedule if it has no evaluation yet.
     */
    public function destroy(JadwalSupervisi $jadwalSupervisi): RedirectResponse
    {
        if ($jadwalSupervisi->penilaian()->exists() || $jadwalSupervisi->tahapan()->exists()) {
            return to_route('jadwal-supervisi.index')
                ->with('error', 'Jadwal supervisi tidak dapat dihapus karena sudah memiliki data penilaian.');
        }

        $jadwalSupervisi->delete();

        return to_route('jadwal-supervisi.index')
            ->with('status', 'Jadwal supervisi berhasil dihapus.');
    }

    /**
     * Validate supervision schedule input.
     *
     * @return array<string, mixed>
     */
    private function validateSchedule(Request $request): array
    {
        $validated = $request->validate(
            [
                'guru_id' => [
                    'required',
                    'integer',
                    Rule::exists('users', 'id')->where('role', UserRole::Guru->value),
                ],
                'kelas' => ['required', 'string', 'max:32'],
                'tanggal_perencanaan' => ['required', 'date_format:Y-m-d\TH:i'],
                'tanggal_proses' => ['required', 'date_format:Y-m-d\TH:i'],
                'tanggal_penilaian' => ['required', 'date_format:Y-m-d\TH:i'],
                'semester' => ['required', Rule::in(['Ganjil', 'Genap'])],
                'tahun_ajaran' => ['required', 'string', 'max:20'],
            ],
            [
                'guru_id.required' => 'Guru wajib dipilih.',
                'guru_id.exists' => 'Pengguna yang dipilih harus berperan sebagai Guru.',
                'kelas.required' => 'Kelas wajib diisi.',
                'date_format' => 'Format tanggal dan jam :attribute tidak valid.',
                'required' => 'Kolom :attribute wajib diisi.',
                'semester.required' => 'Semester wajib dipilih.',
                'semester.in' => 'Semester harus Ganjil atau Genap.',
                'tahun_ajaran.required' => 'Tahun ajaran wajib diisi.',
            ],
        );

        $days = [];
        foreach (['tanggal_perencanaan', 'tanggal_proses', 'tanggal_penilaian'] as $field) {
            $day = substr($validated[$field], 0, 10);
            if (isset($days[$day])) {
                throw ValidationException::withMessages([$field => 'Tanggal Perencanaan, Proses, dan Penilaian harus berbeda, meskipun jamnya berbeda.']);
            }
            $days[$day] = true;
        }

        $validated['tanggal_supervisi'] = $validated['tanggal_perencanaan'];
        unset($validated['tanggal_perencanaan']);

        return $validated;
    }
}
