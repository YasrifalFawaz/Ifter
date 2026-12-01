<?php

namespace App\Http\Controllers;

use App\Enums\UserRole;
use App\Models\PenugasanKegiatan;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class PenugasanController extends Controller
{
    /**
     * Available assignment types per PRD 4.2.
     *
     * @var array<int, string>
     */
    private const JENIS_OPTIONS = [
        'Penugasan Tambahan',
        'Tugas Rutin SOP',
    ];

    /**
     * Display the assignments and feedback management page.
     */
    public function index(Request $request): View
    {
        $selectedJenis = trim((string) $request->string('jenis'));
        $selectedPenerimaId = $request->integer('penerima_id') ?: null;

        $assignments = PenugasanKegiatan::query()
            ->with(['penerima', 'pemberi'])
            ->when($selectedJenis !== '', fn (Builder $q) => $q->where('jenis', $selectedJenis))
            ->when($selectedPenerimaId !== null, fn (Builder $q) => $q->where('penerima_id', $selectedPenerimaId))
            ->latest('id')
            ->paginate(15)
            ->withQueryString();

        $recipients = User::query()
            ->whereIn('role', [UserRole::Guru, UserRole::Staff])
            ->orderBy('role')
            ->orderBy('name')
            ->get(['id', 'name', 'nuptk', 'role']);

        $totalAssignments = PenugasanKegiatan::query()->count();
        $waitingFeedbackCount = PenugasanKegiatan::query()
            ->whereNotNull('bukti_url')
            ->whereNull('feedback_kepsek')
            ->count();
        $completedFeedbackCount = PenugasanKegiatan::query()
            ->whereNotNull('feedback_kepsek')
            ->count();

        return view('kepsek.penugasan.index', [
            'assignments' => $assignments,
            'recipients' => $recipients,
            'jenisOptions' => self::JENIS_OPTIONS,
            'selectedJenis' => $selectedJenis,
            'selectedPenerimaId' => $selectedPenerimaId,
            'stats' => [
                'total' => $totalAssignments,
                'menunggu_feedback' => $waitingFeedbackCount,
                'selesai_feedback' => $completedFeedbackCount,
            ],
        ]);
    }

    /**
     * Store a newly created assignment from Kepala Sekolah.
     */
    public function store(Request $request): RedirectResponse
    {
        $validated = $this->validateAssignment($request);

        PenugasanKegiatan::create([
            ...$validated,
            'pemberi_id' => $request->user()->id,
        ]);

        return to_route('penugasan.index')
            ->with('status', 'Penugasan berhasil dibuat.');
    }

    /**
     * Update an assignment and optionally record Kepala Sekolah feedback.
     */
    public function update(Request $request, PenugasanKegiatan $penugasan): RedirectResponse
    {
        $validated = $this->validateAssignment($request, includeFeedback: true);

        if (array_key_exists('feedback_kepsek', $validated) && trim((string) $validated['feedback_kepsek']) === '') {
            $validated['feedback_kepsek'] = null;
        }

        $penugasan->update($validated);

        return to_route('penugasan.index')
            ->with('status', 'Penugasan berhasil diperbarui.');
    }

    /**
     * Remove an assignment if no proof or feedback has been recorded.
     */
    public function destroy(PenugasanKegiatan $penugasan): RedirectResponse
    {
        if ($penugasan->bukti_url !== null || $penugasan->feedback_kepsek !== null) {
            return to_route('penugasan.index')
                ->with('error', 'Penugasan yang sudah memiliki bukti atau feedback tidak dapat dihapus.');
        }

        $penugasan->delete();

        return to_route('penugasan.index')
            ->with('status', 'Penugasan berhasil dihapus.');
    }

    /**
     * Validate assignment input.
     *
     * @return array<string, mixed>
     */
    private function validateAssignment(Request $request, bool $includeFeedback = false): array
    {
        $rules = [
            'penerima_id' => [
                'required',
                'integer',
                Rule::exists('users', 'id')->whereIn('role', [UserRole::Guru->value, UserRole::Staff->value]),
            ],
            'jenis' => ['required', Rule::in(self::JENIS_OPTIONS)],
            'deskripsi' => ['required', 'string'],
        ];

        if ($includeFeedback) {
            $rules['feedback_kepsek'] = ['nullable', 'string'];
        }

        return $request->validate($rules, [
            'penerima_id.required' => 'Penerima tugas wajib dipilih.',
            'penerima_id.exists' => 'Penerima tugas harus berperan sebagai Guru atau Staff Sekolah.',
            'jenis.required' => 'Jenis penugasan wajib dipilih.',
            'jenis.in' => 'Jenis penugasan tidak valid.',
            'deskripsi.required' => 'Deskripsi penugasan wajib diisi.',
        ]);
    }
}
