<?php

namespace App\Support;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Support\Carbon;

class RekapJurnal
{
    public function build(array $filters = [], ?int $teacherId = null): array
    {
        $monthly = ($filters['periode'] ?? 'harian') === 'bulanan';
        $date = $monthly
            ? Carbon::create((int) ($filters['tahun'] ?? now()->year), (int) ($filters['bulan'] ?? now()->month), 1)
            : Carbon::parse($filters['tanggal'] ?? today())->startOfDay();
        $end = $monthly ? $date->copy()->addMonth() : $date->copy()->addDay();
        $period = ($monthly ? '' : $date->day.' ').PresensiPdf::MONTHS[$date->month].' '.$date->year;
        $query = User::where('role', UserRole::Guru);
        $range = fn ($query) => $query->where('tanggal', '>=', $date->toDateString())->where('tanggal', '<', $end->toDateString());
        if ($teacherId !== null) {
            $teacher = $query->findOrFail($teacherId);
            $entries = $range($teacher->jurnalHarian())->orderByDesc('tanggal')->orderByDesc('id')->get();

            return ['title' => 'Jurnal Harian Guru', ...compact('period', 'teacher', 'entries', 'monthly', 'date')];
        }
        $teachers = $query->orderBy('name')->orderBy('id')
            ->with(['jurnalHarian' => fn ($query) => $range($query)->select('id', 'guru_id', 'tanggal')->orderByDesc('tanggal')])
            ->get(['id', 'name'])->filter(fn (User $teacher): bool => str_contains(mb_strtolower($teacher->name), mb_strtolower($filters['nama'] ?? '')));
        $rows = $teachers->map(function (User $teacher) use ($monthly): array {
            $entries = $teacher->jurnalHarian;
            $count = $entries->count();
            $cells = $monthly ? [$teacher->name, $entries->unique(fn ($entry) => $entry->tanggal->toDateString())->count(), $count, $entries->first()?->tanggal->format('d/m/Y') ?? '—'] : [$teacher->name, $count];

            return ['id' => $count ? $teacher->id : null, 'cells' => $cells, 'count' => $count];
        })->values();
        $stats = ['Total guru' => $rows->count(), 'Guru yang mencatat' => $rows->where('count', '>', 0)->count(), 'Jumlah jurnal' => $rows->sum('count')];
        $headers = $monthly ? ['Nama guru', 'Hari tercatat', 'Jumlah jurnal', 'Tanggal terakhir'] : ['Nama guru', 'Jumlah jurnal'];
        $title = $monthly ? 'Rekap Jurnal Bulanan' : 'Jurnal Harian Guru';
        $note = $monthly ? 'Hari tercatat dihitung dari jumlah tanggal kegiatan yang berbeda.' : 'Jurnal dikelompokkan berdasarkan tanggal kegiatan.';

        return compact('stats', 'headers', 'rows', 'period', 'note', 'filters', 'title', 'monthly', 'date');
    }

    public function personal(array $filters, int $teacherId): array
    {
        $data = $this->build($filters, $teacherId);
        $entries = $data['entries'];
        $stats = ['Hari tercatat' => $entries->unique(fn ($entry) => $entry->tanggal->toDateString())->count(), 'Jumlah jurnal' => $entries->count(), 'Tanggal terakhir' => $entries->first()?->tanggal->format('d/m/Y') ?? '—'];
        $headers = ['Tanggal', 'Isi kegiatan'];
        $rows = $entries->map(fn ($entry): array => ['id' => $entry->id, 'cells' => [$entry->tanggal->format('d/m/Y'), $entry->isi_kegiatan]]);
        $note = 'Hari tercatat dihitung dari tanggal kegiatan yang berbeda.';

        return $data + compact('stats', 'headers', 'rows', 'note', 'filters');
    }
}
