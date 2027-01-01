<?php

namespace App\Support;

use App\Enums\UserRole;
use App\Models\JadwalSupervisi;
use App\Models\PenilaianGuru;
use App\Models\User;

class RekapSupel
{
    public const STATUSES = ['Belum Dijadwalkan', 'Terjadwal', 'Sudah Dinilai'];

    public function build(array $filters, ?int $teacherId = null): array
    {
        $start = now()->year - (now()->month < 7 ? 1 : 0);
        $current = $start.'/'.($start + 1);
        $scheduleQuery = JadwalSupervisi::query()->when($teacherId !== null, fn ($query) => $query->where('guru_id', $teacherId));
        $periods = (clone $scheduleQuery)
            ->distinct()
            ->orderByDesc('tahun_ajaran')
            ->get(['tahun_ajaran', 'semester']);
        $academic = $filters['ajaran'] ?? $periods->first()?->tahun_ajaran ?? $current;
        $terms = $periods->where('tahun_ajaran', $academic)->pluck('semester');
        $term = $filters['semester'] ?? match (true) {
            $terms->contains('Genap') => 'Genap',
            $terms->contains('Ganjil') => 'Ganjil',
            default => now()->month < 7 ? 'Genap' : 'Ganjil',
        };
        $years = $periods->pluck('tahun_ajaran')->push($current)->unique()->sortDesc();
        $period = 'Semester '.$term.' '.$academic;
        $teachers = User::where('role', UserRole::Guru)->when($teacherId !== null, fn ($query) => $query->whereKey($teacherId))->orderBy('name')->orderBy('id')
            ->with(['jadwalSupervisi' => fn ($query) => $query->where('tahun_ajaran', $academic)->where('semester', $term)
                ->with(['penilaian' => fn ($result) => $result->when($teacherId !== null, fn ($query) => $query->where('guru_id', $teacherId))
                    ->select('id', 'jadwal_supervisi_id', 'nilai_perencanaan', 'nilai_proses', 'nilai_penilaian')])
                ->orderByDesc('tanggal_supervisi')->orderByDesc('id')])->get(['id', 'name']);
        $statuses = self::STATUSES;
        $classes = $scheduleQuery->distinct()->orderBy('kelas')->pluck('kelas');
        $stats = ['Total guru' => 0, 'Sudah Dinilai' => 0, 'Terjadwal' => 0, 'Belum Dijadwalkan' => 0];
        $rows = collect();
        foreach ($teachers as $teacher) {
            if (! str_contains(mb_strtolower($teacher->name), mb_strtolower($filters['nama'] ?? ''))) {
                continue;
            }
            $schedules = $teacher->jadwalSupervisi;
            if (! empty($filters['kelas'])) {
                $schedules = $schedules->whereStrict('kelas', $filters['kelas']);
                if ($schedules->isEmpty()) {
                    continue;
                }
            }
            $teacherStatus = $schedules->isEmpty() ? $statuses[0] : ($schedules->contains(fn ($schedule): bool => $schedule->penilaian !== null) ? $statuses[2] : $statuses[1]);
            $stats['Total guru']++;
            $stats[$teacherStatus]++;
            foreach ($schedules->isEmpty() ? [null] : $schedules as $schedule) {
                $result = $schedule?->penilaian;
                $status = $schedule ? ($result ? $statuses[2] : $statuses[1]) : $statuses[0];
                if (! empty($filters['status']) && $filters['status'] !== $status) {
                    continue;
                }
                $rows->push(['id' => $schedule?->id, 'cells' => [$teacher->name, $schedule?->kelas ?? '—', $schedule?->tanggal_supervisi->format('d/m/Y') ?? '—', $result?->nilai_perencanaan ?? '—', $result?->nilai_proses ?? '—', $result?->nilai_penilaian ?? '—', $status]]);
            }
        }
        $progress = $stats['Total guru'] ? round(100 * $stats['Sudah Dinilai'] / $stats['Total guru'], 1) : 0;
        $title = 'Rekap Hasil Supel';
        $headers = ['Nama guru', 'Kelas', 'Tanggal', 'Perencanaan', 'Proses', 'Penilaian', 'Status'];
        $note = 'Statistik menghitung setiap guru satu kali sebelum filter status. Tabel menampilkan setiap jadwal.';

        if ($teacherId !== null) {
            $rows = $rows->map(fn (array $row): array => ['id' => $row['id'], 'cells' => array_slice($row['cells'], 1)]);
            array_shift($headers);
            $assessed = $rows->filter(fn (array $row): bool => $row['cells'][5] === self::STATUSES[2]);
            $selected = $assessed->firstWhere('id', $filters['jadwal'] ?? null) ?? $assessed->first();
            $stats = array_combine(['Perencanaan pembelajaran', 'Proses pembelajaran', 'Penilaian pembelajaran'], $selected ? array_slice($selected['cells'], 2, 3) : ['—', '—', '—']);
            $note = $selected ? 'Hasil supervisi kelas '.$selected['cells'][0].' · '.$selected['cells'][1] : 'Belum ada hasil penilaian pada periode dan filter ini.';

            return compact('title', 'headers', 'rows', 'statuses', 'note', 'filters', 'stats', 'classes', 'years', 'academic', 'term', 'period', 'selected', 'assessed');
        }

        return compact('title', 'headers', 'rows', 'statuses', 'note', 'filters', 'stats', 'progress', 'classes', 'years', 'academic', 'term', 'period');
    }

    public function instruments(PenilaianGuru $result): array
    {
        $process = [];
        foreach (SupelInstruments::prosesGroups() as $group) {
            $process += $group['items'];
        }
        $sections = [];
        foreach (['perencanaan' => SupelInstruments::perencanaanItems(), 'proses' => $process, 'penilaian' => SupelInstruments::penilaianItems()] as $key => $items) {
            $sections[] = ['label' => ucfirst($key).' pembelajaran', 'items' => $items, 'score' => $result->{'skor_'.$key}, 'value' => $result->{'nilai_'.$key}, 'detail' => $result->{'detail_'.$key} ?? []];
        }

        return $sections;
    }
}
