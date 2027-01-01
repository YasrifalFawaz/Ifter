<?php

namespace App\Support;

use App\Enums\UserRole;
use App\Models\PenugasanKegiatan;
use App\Models\User;
use Illuminate\Support\Carbon;

class RekapPenugasan
{
    public const TYPES = ['Penugasan Tambahan', 'Tugas Rutin SOP'];

    public const STATUSES = ['Belum Upload Bukti', 'Menunggu Feedback', 'Sudah Diberi Feedback'];

    public function status(PenugasanKegiatan $task): string
    {
        if (blank($task->bukti_url)) {
            return self::STATUSES[0];
        }

        return filled($task->feedback_kepsek) ? self::STATUSES[2] : self::STATUSES[1];
    }

    public function build(array $filters, ?int $teacherId = null): array
    {
        $byEmployee = ($filters['tampilan'] ?? '') === 'pegawai';
        $semester = ($filters['periode'] ?? '') === 'semester';
        $year = (int) ($filters['tahun'] ?? now()->year);
        $month = (int) ($filters['bulan'] ?? now()->month);
        $academic = (int) ($filters['ajaran'] ?? (now()->year - (now()->month < 7 ? 1 : 0)));
        $term = $filters['semester'] ?? (now()->month < 7 ? 'Genap' : 'Ganjil');
        $start = $semester ? Carbon::create($academic + ($term === 'Genap' ? 1 : 0), $term === 'Genap' ? 1 : 7, 1) : Carbon::create($year, $month, 1);
        $end = $start->copy()->addMonths($semester ? 6 : 1);
        $period = $semester ? 'Semester '.$term.' '.$academic.'/'.($academic + 1) : PresensiPdf::MONTHS[$month].' '.$year;
        $employees = User::whereIn('role', [UserRole::Guru, UserRole::Staff])
            ->when($teacherId !== null, fn ($query) => $query->whereKey($teacherId))
            ->when($filters['role'] ?? null, fn ($query, $role) => $query->where('role', $role))
            ->orderBy('name')->orderBy('id')->get(['id', 'name', 'role'])
            ->filter(fn (User $user): bool => str_contains(mb_strtolower($user->name), mb_strtolower($filters['nama'] ?? '')))->keyBy('id');
        $tasks = PenugasanKegiatan::whereIn('penerima_id', $employees->keys())
            ->where('created_at', '>=', $start)->where('created_at', '<', $end)
            ->when($filters['jenis'] ?? null, fn ($query, $type) => $query->where('jenis', $type))
            ->latest()->orderByDesc('id')->get()
            ->filter(fn (PenugasanKegiatan $task): bool => str_contains(mb_strtolower($task->deskripsi), mb_strtolower($filters['q'] ?? '')))
            ->filter(fn (PenugasanKegiatan $task): bool => empty($filters['status']) || $this->status($task) === $filters['status']);
        $stats = ['Total penugasan' => $tasks->count()];
        $counts = $tasks->countBy(fn (PenugasanKegiatan $task): string => $this->status($task));
        foreach (self::STATUSES as $status) {
            $stats[$status] = $counts->get($status, 0);
        }
        if ($teacherId !== null) {
            $stats['Bukti terkumpul'] = $tasks->count() - $stats[self::STATUSES[0]];
            unset($stats[self::STATUSES[1]]);
            $title = 'Rekap Penugasan Saya';
            $headers = ['Tanggal', 'Penugasan', 'Jenis', 'Status'];
            $rows = $tasks->map(fn (PenugasanKegiatan $task): array => ['id' => $task->id, 'cells' => [$task->created_at->format('d/m/Y'), $task->deskripsi, $task->jenis, $this->status($task)]])->values();
        } elseif ($byEmployee) {
            $title = 'Rekap Penugasan per Pegawai';
            $headers = ['Nama pegawai', 'Role', 'Total tugas', 'Bukti terkumpul', 'Belum upload', 'Sudah diberi feedback'];
            $groups = $tasks->groupBy('penerima_id');
            $rows = $employees->map(function (User $user) use ($groups): array {
                $items = $groups->get($user->id, collect());
                $submitted = $items->filter(fn ($task): bool => filled($task->bukti_url))->count();
                $feedback = $items->filter(fn ($task): bool => $this->status($task) === self::STATUSES[2])->count();

                return ['cells' => [$user->name, $user->role->label(), $items->count(), $submitted, $items->count() - $submitted, $feedback]];
            })->when(! empty($filters['status']) || ! empty($filters['jenis']), fn ($rows) => $rows->filter(fn (array $row): bool => $row['cells'][2] > 0))->values();
        } else {
            $title = 'Rekap Penugasan';
            $headers = ['Tanggal', 'Nama pegawai', 'Role', 'Penugasan', 'Jenis', 'Status'];
            $rows = $tasks->map(function (PenugasanKegiatan $task) use ($employees): array {
                $user = $employees[$task->penerima_id];

                return ['id' => $task->id, 'cells' => [$task->created_at->format('d/m/Y'), $user->name, $user->role->label(), $task->deskripsi, $task->jenis, $this->status($task)]];
            })->values();
        }
        $statuses = self::STATUSES;
        $note = 'Periode mengikuti tanggal pemberian tugas.';

        return compact('byEmployee', 'semester', 'year', 'month', 'academic', 'term', 'period', 'stats', 'title', 'headers', 'rows', 'statuses', 'note', 'filters');
    }
}
