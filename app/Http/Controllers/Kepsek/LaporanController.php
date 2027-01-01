<?php

namespace App\Http\Controllers\Kepsek;

use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Models\JadwalSupervisi;
use App\Models\PenugasanKegiatan;
use App\Support\RekapExport;
use App\Support\RekapJurnal;
use App\Support\RekapPenugasan;
use App\Support\RekapSupel;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class LaporanController extends Controller
{
    public function __construct(private RekapPenugasan $tasks, private RekapSupel $supervision, private RekapExport $export, private RekapJurnal $journals) {}

    private function filters(Request $request, string $laporan): array
    {
        $rules = [

            'page' => 'sometimes|integer|between:1,100000',
        ];

        if ($request->user()->role === UserRole::Kepsek) {
            $rules['nama'] = 'nullable|string|max:100';
            if ($laporan === 'penugasan') {
                $rules['tampilan'] = 'sometimes|in:daftar,pegawai';
                $rules['role'] = 'nullable|in:guru,staff';
            }
        } elseif ($laporan === 'penugasan') {
            $rules['q'] = 'nullable|string|max:100';
        } elseif ($laporan === 'supel') {
            $rules['jadwal'] = 'sometimes|integer|min:1';
        }

        if ($laporan === 'jurnal') {
            return $request->validate($rules + [
                'periode' => 'sometimes|in:harian,bulanan',
                'tanggal' => 'sometimes|date_format:Y-m-d',
                'bulan' => 'sometimes|integer|between:1,12',
                'tahun' => 'sometimes|integer|between:2000,9998',
            ]);
        }
        $rules['semester'] = 'sometimes|in:Ganjil,Genap';

        return $request->validate($rules + ($laporan === 'penugasan' ? [
            'periode' => 'sometimes|in:bulanan,semester',
            'bulan' => 'sometimes|integer|between:1,12',
            'tahun' => 'sometimes|integer|between:2000,9998',
            'ajaran' => 'sometimes|integer|between:1999,9997',
            'jenis' => ['nullable', Rule::in(RekapPenugasan::TYPES)],
            'status' => ['nullable', Rule::in(RekapPenugasan::STATUSES)],
        ] : [
            'ajaran' => 'sometimes|string|max:20',
            'kelas' => 'nullable|string|max:100',
            'status' => ['nullable', Rule::in(RekapSupel::STATUSES)],
        ]));
    }

    public function index(Request $request, string $laporan, ?string $format = null): View|Response
    {
        $filters = $this->filters($request, $laporan);
        $personal = $request->user()->role === UserRole::Guru;
        $teacherId = $personal ? $request->user()->id : null;
        $data = match ($laporan) {
            'jurnal' => $personal ? $this->journals->personal($filters, $teacherId) : $this->journals->build($filters),
            'penugasan' => $this->tasks->build($filters, $teacherId),
            'supel' => $this->supervision->build($filters, $teacherId),
        };
        $data += ['tab' => $laporan, 'principal' => $request->user()->name, 'personal' => $personal];
        if ($format) {
            return $this->export->download($data, $format);
        }
        $rows = $data['rows'];
        $page = min(max(1, (int) ceil($rows->count() / 15)), (int) ($filters['page'] ?? 1));
        $data['rows'] = (new LengthAwarePaginator($rows->forPage($page, 15), $rows->count(), 15, $page, ['path' => $request->url()]))->withQueryString();

        return view($laporan === 'jurnal' ? 'kepsek.rekap.jurnal' : 'kepsek.rekap.laporan', $data);
    }

    public function show(Request $request, string $laporan, int $id, ?string $format = null): View|Response
    {
        $filters = $this->filters($request, $laporan);
        $user = $request->user();
        $personal = $user->role === UserRole::Guru;
        $data = ['personal' => $personal, 'tab' => $laporan, 'filters' => $filters, 'id' => $id, 'principal' => $request->user()->name, 'individual' => true];
        if ($laporan === 'jurnal') {
            if ($personal) {
                $entry = $user->jurnalHarian()->findOrFail($id);
                $data += ['title' => 'Detail Jurnal Harian', 'period' => $entry->tanggal->format('d/m/Y'), 'teacher' => $user, 'entries' => collect([$entry])];
            } else {
                $data += $this->journals->build($filters, $id);
            }
        } elseif ($laporan === 'penugasan') {
            $task = ($personal ? $user->penugasanDiterima() : PenugasanKegiatan::query())->with(['penerima', 'pemberi'])->findOrFail($id);
            $data += ['title' => 'Detail Penugasan', 'period' => $task->created_at->format('d/m/Y'), 'task' => $task, 'status' => $this->tasks->status($task)];
        } else {
            $schedule = ($personal ? $user->jadwalSupervisi() : JadwalSupervisi::query())
                ->with(['guru', 'tahapan', 'penilaian' => fn ($query) => $query->when($personal, fn ($result) => $result->where('guru_id', $user->id))])->findOrFail($id);
            $result = $schedule->penilaian;
            abort_if($format && ! $result, 404);
            $data += ['title' => 'Hasil Supel Individual', 'period' => 'Semester '.$schedule->semester.' '.$schedule->tahun_ajaran, 'schedule' => $schedule, 'result' => $result, 'status' => $this->supervision->progressLabel($schedule), 'sections' => $this->supervision->instruments($schedule, $personal)];
        }
        if ($format) {
            $pdf = $this->export->download($data, 'pdf');
            if ($laporan === 'supel' && $request->boolean('cetak')) {
                $pdf->headers->set('Content-Disposition', 'inline; filename="hasil-supel-'.$id.'.pdf"');
            }

            return $pdf;
        }

        return view('kepsek.rekap.detail', $data);
    }
}
