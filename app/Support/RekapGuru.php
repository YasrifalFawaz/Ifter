<?php

namespace App\Support;

use App\Enums\UserRole;
use App\Models\RekapKehadiran;
use App\Models\User;
use Illuminate\Support\Collection;

class RekapGuru
{
    public const ROLES = [UserRole::Guru, UserRole::Kepsek];

    public function build(array $filters = [], ?int $teacherId = null): array
    {
        $now = now();
        $semester = ($filters['jenis'] ?? 'bulanan') === 'semester';
        $ganjil = ($filters['semester'] ?? ($now->month >= 7 ? 'ganjil' : 'genap')) === 'ganjil';
        $academic = (int) ($filters['ajaran'] ?? ($now->year - ($now->month < 7 ? 1 : 0)));
        $year = $semester ? $academic + ($ganjil ? 0 : 1) : (int) ($filters['tahun'] ?? $now->year);
        $months = $semester ? ($ganjil ? range(7, 12) : range(1, 6)) : [(int) ($filters['bulan'] ?? $now->month)];
        $period = $semester ? 'Semester '.($ganjil ? 'Ganjil' : 'Genap').' '.$academic.'/'.($academic + 1) : PresensiPdf::MONTHS[$months[0]].' '.$year;
        if ($teacherId !== null) {
            return $this->personal($teacherId, $filters, $semester, $ganjil, $academic, $year, $months, $period);
        }
        $labels = array_map(fn (int $m): string => substr(PresensiPdf::MONTHS[$m], 0, 3), $months);
        $headers = $semester ? ['Nama pegawai', ...$labels, 'Upload', 'Rata-rata'] : ['Nama pegawai', 'Hadir', 'DL', 'Izin', 'Sakit', 'Alfa', 'Kehadiran', 'Status'];
        $employees = User::query()->whereIn('role', self::ROLES)->orderBy('name')->orderBy('id')
            ->with(['rekapKehadiran' => fn ($query) => $query->where('tahun', $year)->whereIn('periode_bulan', $months)])
            ->get(['id', 'name', 'role']);
        $rows = $employees->map(function (User $employee) use ($months, $semester): array {
            $records = $employee->rekapKehadiran->keyBy('periode_bulan');
            $rates = $records->pluck('persentase_kehadiran')->filter(fn ($value): bool => $value !== null);
            $average = $rates->count() === count($months) ? $rates->avg() : null;
            $record = $records->first();
            $cells = [$employee->name.($employee->role === UserRole::Kepsek ? ' (Kepala Sekolah)' : '')];
            $links = [];
            if ($semester) {
                foreach ($months as $month) {
                    $item = $records->get($month);
                    $links[count($cells)] = $item?->id;
                    $cells[] = self::percent($item?->persentase_kehadiran);
                }
                $cells[] = $records->count().'/6';
                $cells[] = self::percent($average);
            } else {
                $links[0] = $record?->id;
                $cells = [...$cells, $record?->hadir ?? '—', $record ? ($record->kategori_absensi['Dinas luar'] ?? 0) : '—', $record?->izin ?? '—', $record?->sakit ?? '—', $record?->alpha ?? '—', self::percent($average), $record ? 'Sudah Upload' : 'Belum Upload'];
            }

            return ['cells' => $cells, 'links' => $links, 'pdf' => ! $semester && $record?->file_pdf ? $record->id : null, 'count' => $records->count(), 'average' => $average];
        });
        $total = $rows->count();
        $uploaded = $rows->sum('count');
        $expected = $total * count($months);
        $progress = $expected ? round(100 * $uploaded / $expected, 1) : 0;
        $average = self::percent($rows->avg('average'));
        $unit = $semester ? ' (laporan)' : '';
        $stats = [
            'Total pegawai' => $total,
            'Sudah Upload'.$unit => $uploaded,
            'Belum Upload'.$unit => $expected - $uploaded,
            'Rata-rata kehadiran' => $average,
        ];
        $rows = $this->filtered($rows, $filters, $semester);

        return compact('semester', 'ganjil', 'academic', 'year', 'months', 'period', 'headers', 'rows', 'stats', 'progress', 'uploaded', 'expected', 'total', 'filters');
    }

    private function personal(int $teacherId, array $filters, bool $semester, bool $ganjil, int $academic, int $year, array $months, string $period): array
    {
        $records = RekapKehadiran::where('user_id', $teacherId)->where('tahun', $year)
            ->whereIn('periode_bulan', $months)->get()->keyBy('periode_bulan');
        $uploaded = $records->count();
        $expected = count($months);
        $progress = round(100 * $uploaded / $expected, 1);
        $rates = $records->pluck('persentase_kehadiran')->filter(fn ($rate): bool => $rate !== null);
        $average = self::percent($rates->count() === $expected ? $rates->avg() : null);
        $record = $records->first();
        $stats = $semester
            ? ['Sudah upload' => $uploaded.'/6', 'Belum upload' => 6 - $uploaded, 'Rata-rata kehadiran' => $average]
            : ['Hari kerja' => $record?->hari_kerja ?? '—', 'Hadir' => $record?->hadir ?? '—', 'Kehadiran' => $average, 'Status' => $record ? 'Sudah Upload' : 'Belum Upload'];
        $headers = ['Bulan', 'Hadir', 'DL', 'Izin', 'Sakit', 'Alfa', 'Kehadiran', 'Status'];
        $rows = collect($months)->map(function (int $month) use ($records): array {
            $item = $records->get($month);

            return ['links' => [$item?->id], 'pdf' => $item?->file_pdf ? $item->id : null, 'count' => (int) ($item !== null),
                'cells' => [PresensiPdf::MONTHS[$month], $item?->hadir ?? '—', $item ? ($item->kategori_absensi['Dinas luar'] ?? 0) : '—', $item?->izin ?? '—', $item?->sakit ?? '—', $item?->alpha ?? '—', self::percent($item?->persentase_kehadiran), $item ? 'Sudah Upload' : 'Belum Upload']];
        });
        $title = 'Rekap Kehadiran Saya';

        return compact('title', 'semester', 'ganjil', 'academic', 'year', 'months', 'period', 'headers', 'rows', 'stats', 'progress', 'uploaded', 'expected', 'filters');
    }

    private function filtered(Collection $rows, array $filters, bool $semester): Collection
    {
        return $rows->filter(function (array $row) use ($filters, $semester): bool {
            if (! str_contains(mb_strtolower($row['cells'][0]), mb_strtolower($filters['nama'] ?? ''))) {
                return false;
            }

            return $semester || match ($filters['status'] ?? '') {
                'sudah' => $row['count'] === 1,
                'belum' => $row['count'] === 0,
                default => true
            };
        })->values();
    }

    private static function percent(?float $rate): string
    {
        return $rate === null ? '—' : rtrim(rtrim(number_format($rate, 2, ',', ''), '0'), ',').'%';
    }
}
