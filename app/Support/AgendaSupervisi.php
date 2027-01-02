<?php

namespace App\Support;

use App\Models\JadwalSupervisi;
use Illuminate\Support\Collection;

class AgendaSupervisi
{
    /** @return array{ajaran: string, semester: string} */
    public function period(): array
    {
        $start = now()->year - (now()->month < 7 ? 1 : 0);

        return [
            'ajaran' => $start.'/'.($start + 1),
            'semester' => now()->month < 7 ? 'Genap' : 'Ganjil',
        ];
    }

    public function upcoming(?int $teacherId = null): Collection
    {
        $period = $this->period();
        $schedules = JadwalSupervisi::query()
            ->where('tahun_ajaran', $period['ajaran'])
            ->where('semester', $period['semester'])
            ->when($teacherId !== null, fn ($query) => $query->where('guru_id', $teacherId))
            ->with(['guru:id,name', 'tahapan', 'penilaian'])
            ->get();

        $events = collect();
        foreach ($schedules as $schedule) {
            foreach (array_keys(SupelInstruments::COUNTS) as $stage) {
                $date = $schedule->tanggalTahap($stage);
                if ($date && $date->gte(today()) && ! $schedule->tahap($stage)->selesai) {
                    $events->push(compact('schedule', 'stage', 'date'));
                }
            }
        }

        return $events->sortBy('date')->take(4);
    }
}
