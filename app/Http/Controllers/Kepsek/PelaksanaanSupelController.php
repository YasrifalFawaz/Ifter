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
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;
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
            ->with(['guru', 'penilaian', 'tahapan'])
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

    public function show(Request $request, JadwalSupervisi $jadwalSupervisi): View
    {
        Gate::authorize('manage', PenilaianGuru::class);

        $jadwalSupervisi->load(['guru', 'penilaian', 'tahapan']);
        $stages = collect(array_keys(SupelInstruments::COUNTS))
            ->mapWithKeys(fn (string $key): array => [$key => $jadwalSupervisi->tahap($key)]);
        $active = $request->query('tahap', $stages->firstWhere('selesai', false)?->jenis ?? 'perencanaan');
        abort_unless(is_string($active) && $stages->has($active), 404);

        $groups = match ($active) {
            'perencanaan' => [['items' => SupelInstruments::perencanaanItems()]],
            'proses' => SupelInstruments::prosesGroups(),
            'penilaian' => [['items' => SupelInstruments::penilaianItems()]],
        };

        return view('kepsek.pelaksanaan-supel.show', [
            'jadwal' => $jadwalSupervisi,
            'penilaian' => $jadwalSupervisi->penilaian,
            'stages' => $stages,
            'active' => $active,
            'groups' => $groups,
            'options' => collect($active === 'proses' ? SupelInstruments::kondisiProsesOptions() : SupelInstruments::kondisiDokumenOptions())->sortKeys(),
        ]);
    }

    public function save(Request $request, JadwalSupervisi $jadwalSupervisi): RedirectResponse
    {
        Gate::authorize('manage', PenilaianGuru::class);

        $input = $request->validate([
            'tahap' => ['required', 'in:'.implode(',', array_keys(SupelInstruments::COUNTS))],
            'aksi' => ['required', 'in:draf,selesai'],
        ]);
        $key = $input['tahap'];
        $finish = $input['aksi'] === 'selesai';
        $count = SupelInstruments::COUNTS[$key];
        $allowed = 'array:'.implode(',', range(1, $count));
        $rules = [
            $key.'_scores' => $finish ? ['required', $allowed, 'size:'.$count] : ['sometimes', $allowed],
            $key.'_scores.*' => ['required', 'integer', 'between:0,4'],
            $key.'_deskripsi' => ['sometimes', $allowed],
            $key.'_deskripsi.*' => ['nullable', 'string'],
            $key.'_catatan' => ['nullable', 'string'],
            $key.'_tindak_lanjut' => ['nullable', 'string'],
        ];
        if ($key === 'penilaian') {
            $rules['nilai_kehadiran'] = $rules['nilai_tambahan'] = ['nullable', 'numeric', 'between:0,100'];
            $rules['catatan_kepsek'] = ['nullable', 'string'];
        }
        $data = $request->validate($rules, [
            $key.'_scores.required' => 'Isi seluruh skor atau simpan sebagai draf.',
            $key.'_scores.size' => "Lengkapi seluruh $count skor atau simpan sebagai draf.",
        ]);

        DB::transaction(function () use ($jadwalSupervisi, $key, $finish, $data): void {
            $schedule = JadwalSupervisi::query()->lockForUpdate()->findOrFail($jadwalSupervisi->id);
            $schedule->load(['penilaian', 'tahapan']);
            $stage = $schedule->tahap($key);
            if ($stage->selesai && ! $finish) {
                throw ValidationException::withMessages(['aksi' => 'Tahap yang selesai tidak dapat dikembalikan menjadi draf.']);
            }

            $date = $schedule->tanggalTahap($key)?->toDateString();
            if ($finish && ! $date) {
                throw ValidationException::withMessages(['tahap' => 'Lengkapi tanggal tahap ini di Jadwal Supervisi terlebih dahulu.']);
            }

            $detail = [
                'scores' => array_map('intval', $data[$key.'_scores'] ?? []),
                'deskripsi' => $data[$key.'_deskripsi'] ?? [],
                'catatan' => $data[$key.'_catatan'] ?? null,
                'tindak_lanjut' => $data[$key.'_tindak_lanjut'] ?? null,
            ];
            if ($key === 'perencanaan') {
                $detail['mapel'] = $stage->detail['mapel'] ?? $schedule->penilaian?->mapel;
            }
            if ($key === 'penilaian') {
                $detail['nilai_kehadiran'] = $data['nilai_kehadiran'] ?? 0;
                $detail['nilai_tambahan'] = $data['nilai_tambahan'] ?? 0;
                $detail['catatan_kepsek'] = $data['catatan_kepsek'] ?? null;
            }

            $stage->fill(['tanggal_pelaksanaan' => $date, 'selesai' => $finish, 'detail' => $detail]);
            $schedule->tahapan()->save($stage);
            AuditLog::record('supel.tahap_saved', $stage, newValues: ['jenis' => $key, 'selesai' => $finish, 'tanggal' => $date]);

            $schedule->load('tahapan');
            if ($schedule->penilaian || $schedule->tahapan->where('selesai', true)->count() === count(SupelInstruments::COUNTS)) {
                $this->publish($schedule);
            }
        });

        return to_route('kepsek.pelaksanaan-supel.show', [$jadwalSupervisi, 'tahap' => $key])
            ->with('status', ($finish ? 'Tahap ' : 'Draf ').$key.' berhasil disimpan.');
    }

    private function publish(JadwalSupervisi $schedule): void
    {
        $result = $schedule->penilaian ?? new PenilaianGuru(['guru_id' => $schedule->guru_id]);
        foreach ($schedule->tahapan as $stage) {
            $key = $stage->jenis;
            $scores = $stage->result();
            $detail = $stage->detail;
            $result->{'nilai_'.$key} = $scores['nilai'];
            $result->{'skor_'.$key} = $scores['sp'];
            if ($key === 'perencanaan') {
                $result->nilai_bahan_ajar = $scores['nilai'];
                $result->mapel = $detail['mapel'] ?? $result->mapel;
            } elseif ($key === 'proses') {
                $result->nilai_kbm = $scores['nilai'];
            } else {
                $result->nilai_kehadiran = $detail['nilai_kehadiran'];
                $result->nilai_tambahan = $detail['nilai_tambahan'];
                $result->catatan_kepsek = $detail['catatan_kepsek'];
            }
            unset($detail['mapel'], $detail['nilai_kehadiran'], $detail['nilai_tambahan'], $detail['catatan_kepsek']);
            $detail['tanggal_pelaksanaan'] = $stage->tanggal_pelaksanaan->toDateString();
            $result->{'detail_'.$key} = $detail;
        }

        $schedule->penilaian()->save($result);
        AuditLog::record('supel.saved', $result, newValues: $result->only(['guru_id', 'nilai_perencanaan', 'nilai_proses', 'nilai_penilaian']));
    }
}
