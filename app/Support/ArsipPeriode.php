<?php

namespace App\Support;

use App\Enums\UserRole;
use App\Models\ArsipFinalisasi;
use App\Models\BahanAjar;
use App\Models\JadwalSupervisi;
use App\Models\JurnalHarianGuru;
use App\Models\PenugasanKegiatan;
use App\Models\RekapKehadiran;
use Illuminate\Support\Collection;

class ArsipPeriode
{
    /** @return array{0:string,1:string} */
    public static function period(int $year, int $month): array
    {
        $start = $year - ($month < 7 ? 1 : 0);

        return [$start.'/'.($start + 1), $month >= 7 ? 'Ganjil' : 'Genap'];
    }

    /** Count reports and unique attachments without generating reports or reading journal text. */
    public function years(): Collection
    {
        $periods = [];
        $add = function (string $year, string $term, string $key, int $count = 1) use (&$periods): void {
            $periods[$year][$term][$key] = $count;
        };
        foreach (RekapKehadiran::whereHas('user', fn ($q) => $q->whereIn('role', RekapGuru::ROLES))->get(['id', 'periode_bulan', 'tahun', 'file_pdf']) as $record) {
            [$year,$term] = self::period($record->tahun, $record->periode_bulan);
            $add($year, $term, 'kehadiran', 2);
            $add($year, $term, 'bulan'.$record->periode_bulan, 2);
            if (ArsipSources::localFile('kehadiran', $record->file_pdf)) {
                $add($year, $term, 'pdf'.$record->id);
            }
        }
        foreach (JurnalHarianGuru::whereHas('guru', fn ($q) => $q->where('role', UserRole::Guru))->select('guru_id', 'tanggal')->distinct()->cursor() as $entry) {
            [$year,$term] = self::period($entry->tanggal->year, $entry->tanggal->month);
            $add($year, $term, 'jurnal'.$entry->tanggal->month, 2);
            $add($year, $term, 'catatan'.$entry->tanggal->month.'-'.$entry->guru_id);
        }
        foreach (PenugasanKegiatan::whereHas('penerima', fn ($q) => $q->whereIn('role', [UserRole::Guru, UserRole::Staff]))->get(['id', 'created_at', 'bukti_url']) as $task) {
            if (! $task->created_at) {
                continue;
            }
            [$year,$term] = self::period($task->created_at->year, $task->created_at->month);
            $add($year, $term, 'penugasan', 4);
            $add($year, $term, 'tugas'.$task->id, ArsipSources::localFile('penugasan', $task->bukti_url) ? 2 : 1);
        }
        foreach (JadwalSupervisi::withExists('penilaian')->get() as $schedule) {
            $add($schedule->tahun_ajaran, $schedule->semester, 'jadwal', 4);
            if ($schedule->penilaian_exists) {
                $add($schedule->tahun_ajaran, $schedule->semester, 'supel'.$schedule->id);
            }
        }
        foreach (BahanAjar::get(['id', 'tahun_ajaran', 'semester', 'file_url']) as $material) {
            $add($material->tahun_ajaran, $material->semester, 'bahan'.$material->id, ArsipSources::localFile('bahan', $material->file_url) ? 1 : 0);
        }
        $finals = ArsipFinalisasi::orderBy('versi')->get();
        foreach ($finals as $final) {
            $periods[$final->tahun_ajaran][$final->semester] = ['final' => $final->jumlah_dokumen];
        }

        return collect($periods)->sortKeysDesc()->map(function (array $semester, string $year) use ($finals): array {
            $cards = [];
            foreach (['Ganjil', 'Genap'] as $term) {
                $cards[$term] = ['count' => array_sum($semester[$term] ?? []), 'final' => $finals->where('tahun_ajaran', $year)->where('semester', $term)->last(), 'available' => isset($semester[$term])];
            }

            return $cards;
        });
    }
}
