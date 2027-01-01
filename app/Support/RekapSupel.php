<?php

namespace App\Support;

use App\Enums\UserRole;
use App\Models\JadwalSupervisi;
use App\Models\User;

class RekapSupel
{
    public const STATUSES = ['Belum Dijadwalkan', 'Terjadwal', 'Selesai', 'Dalam Proses'];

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
                ->with(['tahapan', 'penilaian' => fn ($result) => $result->when($teacherId !== null, fn ($query) => $query->where('guru_id', $teacherId))
                    ->select('id', 'jadwal_supervisi_id', 'nilai_perencanaan', 'nilai_proses', 'nilai_penilaian')])
                ->orderByDesc('tanggal_supervisi')->orderByDesc('id')])->get(['id', 'name']);
        $statuses = self::STATUSES;
        $classes = $scheduleQuery->distinct()->orderBy('kelas')->pluck('kelas');
        $stats = ['Total guru' => 0, 'Belum Dimulai' => 0, 'Dalam Proses' => 0, 'Selesai' => 0];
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
            $stats['Total guru']++;
            $teacherStatus = match (true) {
                $schedules->isNotEmpty() && $schedules->every(fn ($schedule): bool => $schedule->penilaian !== null) => 'Selesai',
                $schedules->contains(fn ($schedule): bool => $schedule->penilaian !== null || $schedule->tahapan->isNotEmpty()) => 'Dalam Proses',
                default => 'Belum Dimulai',
            };
            $stats[$teacherStatus]++;
            foreach ($schedules->isEmpty() ? [null] : $schedules as $schedule) {
                $status = $this->status($schedule);
                if (! empty($filters['status']) && $filters['status'] !== $status) {
                    continue;
                }
                $stages = $this->stages($schedule, $teacherId !== null);
                $cells = $teacherId === null ? [$teacher->name] : [];
                $cells[] = $schedule?->kelas ?? '—';
                foreach ($stages as $stage) {
                    $cells[] = $stage['display']."\n".$stage['date'];
                }
                $cells[] = $this->progressLabel($schedule);
                $rows->push(['id' => $schedule?->id, 'cells' => $cells, 'status' => $status, 'stages' => $stages]);
            }
        }
        $progress = $stats['Total guru'] ? round(100 * $stats['Selesai'] / $stats['Total guru'], 1) : 0;
        $title = 'Rekap Hasil Supel';
        $headers = ['Nama guru', 'Kelas', 'Perencanaan', 'Proses', 'Penilaian', 'Status'];
        $note = 'Setiap guru dihitung sekali sebelum filter status. Selesai berarti semua jadwal guru telah dinilai. Belum dimulai mencakup guru tanpa jadwal.';

        if ($teacherId !== null) {
            array_shift($headers);
            $assessed = $rows->where('status', 'Selesai');
            $selected = $assessed->firstWhere('id', $filters['jadwal'] ?? null) ?? $assessed->first();
            $stats = [];
            foreach (SupelInstruments::COUNTS as $key => $count) {
                $stats[ucfirst($key).' pembelajaran'] = $selected['stages'][$key]['value'] ?? '—';
            }
            $note = $selected ? 'Hasil supervisi kelas '.$selected['cells'][0].' · '.$selected['stages']['perencanaan']['date'] : 'Belum ada hasil penilaian pada periode dan filter ini.';

            return compact('title', 'headers', 'rows', 'statuses', 'note', 'filters', 'stats', 'classes', 'years', 'academic', 'term', 'period', 'selected', 'assessed');
        }

        return compact('title', 'headers', 'rows', 'statuses', 'note', 'filters', 'stats', 'progress', 'classes', 'years', 'academic', 'term', 'period');
    }

    private function status(?JadwalSupervisi $schedule): string
    {
        return match (true) {
            ! $schedule => 'Belum Dijadwalkan',
            $schedule->penilaian !== null => 'Selesai',
            $schedule->tahapan->isNotEmpty() => 'Dalam Proses',
            default => 'Terjadwal',
        };
    }

    public function progressLabel(?JadwalSupervisi $schedule): string
    {
        $status = $this->status($schedule);

        return match ($status) {
            'Selesai' => 'Selesai 3/3',
            'Dalam Proses' => 'Dalam Proses '.$schedule->tahapan->where('selesai', true)->count().'/3',
            default => $status,
        };
    }

    /** @return array<string, array{date: string, display: string, value: ?string, predicate: ?array, maximum: int}> */
    private function stages(?JadwalSupervisi $schedule, bool $personal): array
    {
        $stages = [];
        foreach (SupelInstruments::COUNTS as $key => $count) {
            $stage = $schedule?->tahapan->firstWhere('jenis', $key);
            $value = $schedule?->penilaian?->{'nilai_'.$key};
            if (! $personal && $value === null && $stage?->selesai) {
                $value = number_format($stage->result()['nilai'], 2, '.', '');
            }
            $predicate = $value !== null ? SupelInstruments::predicate((float) $value) : null;
            $stages[$key] = [
                'date' => $schedule?->tanggalTahap($key)?->format('d/m/Y') ?? '—',
                'display' => $predicate ? $value.' ('.$predicate['grade'].')' : ($stage && ! $personal ? 'Draf' : '—'),
                'value' => $value,
                'predicate' => $predicate,
                'maximum' => 4 * $count,
            ];
        }

        return $stages;
    }

    public function instruments(JadwalSupervisi $schedule, bool $personal = false): array
    {
        $result = $schedule->penilaian;
        $stages = $this->stages($schedule, $personal);
        $process = [];
        foreach (SupelInstruments::prosesGroups() as $group) {
            $process += $group['items'];
        }
        $sections = [];
        foreach (['perencanaan' => SupelInstruments::perencanaanItems(), 'proses' => $process, 'penilaian' => SupelInstruments::penilaianItems()] as $key => $items) {
            $stage = $schedule->tahapan->firstWhere('jenis', $key);
            $partial = ! $personal && ! $result && $stage?->selesai;
            $detail = $partial ? $stage->detail : ($result?->{'detail_'.$key} ?? []);
            unset($detail['catatan_kepsek'], $detail['mapel'], $detail['nilai_kehadiran'], $detail['nilai_tambahan']);
            $sections[] = $stages[$key] + [
                'label' => ucfirst($key).' pembelajaran',
                'items' => $items,
                'score' => $partial ? $stage->result()['sp'] : $result?->{'skor_'.$key},
                'detail' => $detail,
            ];
        }

        return $sections;
    }
}
