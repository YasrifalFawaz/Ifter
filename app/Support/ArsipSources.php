<?php

namespace App\Support;

use App\Models\Arsip;
use App\Models\BahanAjar;
use App\Models\JadwalSupervisi;
use App\Models\PenugasanKegiatan;
use App\Models\RekapKehadiran;
use App\Models\User;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class ArsipSources
{
    private array $items = [];

    private array $warnings = [];

    public function __construct(private RekapGuru $attendance, private RekapJurnal $journals, private RekapSupel $supel, private RekapPenugasan $tasks) {}

    public function plan(array $input): array
    {
        $this->items = [];
        $this->warnings = [];
        $school = $input['tahun_ajaran'];
        $year = (int) $school;
        $term = $input['semester'];
        $category = $input['kategori'] ?? null;
        $calendar = $year + ($term === 'Genap' ? 1 : 0);
        $period = ['ajaran' => $year, 'semester' => $term];
        $scope = ['tahun_ajaran' => $school, 'semester' => $term];
        $matchesCalendar = $school === $year.'/'.($year + 1);
        if ($matchesCalendar && (! $category || $category === 'kehadiran')) {
            $this->report('kehadiran', ['jenis' => 'semester', 'ajaran' => $year, 'semester' => strtolower($term)]);
        }
        $months = $term === 'Ganjil' ? range(7, 12) : range(1, 6);
        foreach ($matchesCalendar ? $months : [] as $month) {
            $monthly = ['tahun' => $calendar, 'bulan' => $month];
            if (! $category || $category === 'kehadiran') {
                $this->report('kehadiran', $monthly);
            }
            if (! $category || $category === 'jurnal') {
                $this->report('jurnal', ['periode' => 'bulanan'] + $monthly);
            }
        }
        if ($matchesCalendar && (! $category || $category === 'penugasan')) {
            $this->report('penugasan', ['periode' => 'semester'] + $period);
            $this->report('penugasan', ['periode' => 'semester', 'tampilan' => 'pegawai'] + $period);
        }
        if (! $category || $category === 'supel') {
            $this->report('supel', ['ajaran' => $school, 'semester' => $term]);
        }
        if (! $category || $category === 'jadwal') {
            $this->schedule($scope);
        }
        if (! $category || $category === 'bahan') {
            $this->materials(null, $scope);
        }

        return [$this->items, array_unique($this->warnings)];
    }

    private function report(string $tab, array $filters): void
    {
        $service = match ($tab) {
            'kehadiran' => $this->attendance,
            'jurnal' => $this->journals,
            'supel' => $this->supel,
            'penugasan' => $this->tasks,
        };
        $data = $service->build($filters);
        if ($data['rows']->isEmpty()) {
            return;
        }
        $semester = $data['semester'] ?? false;
        if ($tab === 'supel') {
            $period = $this->term($data['academic'], $data['term']);
            if (! $data['rows']->contains(fn ($row) => $row['id'] !== null)) {
                return;
            }
        } elseif ($tab === 'jurnal') {
            $period = $this->month($data['date']->year, $data['date']->month);
            if (! $data['stats']['Jumlah jurnal']) {
                return;
            }
        } elseif ($semester) {
            $year = $data['academic'];
            $period = $this->term($year.'/'.($year + 1), $tab === 'kehadiran' ? ($data['ganjil'] ? 'Ganjil' : 'Genap') : $data['term']);
        } else {
            $period = $this->month($data['year'], $tab === 'kehadiran' ? $data['months'][0] : $data['month']);
        }
        if ((($tab === 'kehadiran' && ! $data['uploaded']) || ($tab === 'penugasan' && ! $data['stats']['Total penugasan']))) {
            return;
        }
        $data['tab'] = $tab;
        $data['title'] ??= 'Rekap Kehadiran Sekolah';
        $selection = array_filter(array_intersect_key($filters, array_flip(['nama', 'kelas', 'role', 'status', 'jenis'])), fn ($value) => filled($value));
        if ($tab === 'kehadiran') {
            unset($selection['jenis']);
        }
        $this->generated($tab, $period, $data, $selection);
        if ($tab === 'kehadiran') {
            $ids = $data['rows']->flatMap(fn (array $row) => array_values($row['links']))->filter()->unique();
            foreach (RekapKehadiran::whereIn('id', $ids)->with('user')->get() as $record) {
                $this->attendanceFile($record);
            }
        } elseif (empty($data['byEmployee'])) {
            $this->detailsForRows($tab, $data['rows'], $filters);
        }
    }

    private function detailsForRows(string $tab, iterable $rows, array $filters): void
    {
        foreach ($rows as $row) {
            if (! empty($row['id']) && ($tab !== 'supel' || $row['status'] === 'Selesai')) {
                $this->individual($tab, $row['id'], $filters);
            }
        }
    }

    private function individual(string $tab, int $id, array $filters): void
    {
        $data = ['tab' => $tab, 'id' => $id, 'individual' => true, 'filters' => []];
        if ($tab === 'kehadiran') {
            $this->attendanceFile(RekapKehadiran::with('user')->findOrFail($id));

            return;
        }
        if ($tab === 'penugasan') {
            $task = PenugasanKegiatan::with('penerima', 'pemberi')->findOrFail($id);
            $person = $task->penerima;
            $period = $this->month($task->created_at->year, $task->created_at->month);
            $data += ['title' => 'Detail Penugasan', 'period' => $task->created_at->format('d/m/Y'), 'task' => $task, 'status' => $this->tasks->status($task)];
            if ($task->bukti_url) {
                $this->original($tab, $period, $person, $id, 'Bukti penugasan', $task->bukti_url);
            }
        } elseif ($tab === 'supel') {
            $schedule = JadwalSupervisi::with('guru', 'penilaian', 'tahapan')->findOrFail($id);
            $result = $schedule->penilaian;
            if (! $result) {
                $this->warnings[] = 'Supervisi belum dinilai.';

                return;
            }
            $person = $schedule->guru;
            $period = $this->term($schedule->tahun_ajaran, $schedule->semester);
            $data += ['title' => 'Hasil Supel Individual', 'period' => 'Semester '.$schedule->semester.' '.$schedule->tahun_ajaran, 'schedule' => $schedule, 'result' => $result, 'status' => $this->supel->progressLabel($schedule), 'sections' => $this->supel->instruments($schedule)];
        } else {
            $data += $this->journals->build($filters, $id);
            if ($data['entries']->isEmpty()) {
                return;
            }
            $person = $data['teacher'];
            $date = $data['entries']->first()->tanggal;
            $period = $this->month($date->year, $date->month);
        }
        $this->generated($tab, $period, $data, [], $person, $id);
    }

    private function attendanceFile(RekapKehadiran $record): void
    {
        $this->original('kehadiran', $this->month($record->tahun, $record->periode_bulan), $record->user, $record->id, 'Presensi '.PresensiPdf::MONTHS[$record->periode_bulan].' '.$record->tahun, $record->file_pdf);
    }

    private function materials(?int $id, array $filters): void
    {
        $query = BahanAjar::with('guru')->when($id, fn ($query) => $query->whereKey($id));
        foreach (['tahun_ajaran', 'semester', 'guru_id'] as $field) {
            if (! empty($filters[$field])) {
                $query->where($field, $filters[$field]);
            }
        }
        foreach ($query->orderBy('id')->get() as $material) {
            $this->original('bahan', $this->term($material->tahun_ajaran, $material->semester), $material->guru, $material->id, $material->judul, $material->file_url);
        }
    }

    private function schedule(array $filters): void
    {
        $query = JadwalSupervisi::with('guru', 'tahapan');
        foreach (['tahun_ajaran', 'semester', 'guru_id'] as $field) {
            if (! empty($filters[$field])) {
                $query->where($field, $filters[$field]);
            }
        }
        $groups = $query->orderBy('tanggal_supervisi')->orderBy('id')->get()->groupBy(fn ($row) => $row->tahun_ajaran.'-'.$row->semester);
        foreach ($groups as $group) {
            $first = $group->first();
            $period = $this->term($first->tahun_ajaran, $first->semester);
            $data = ['tab' => 'jadwal', 'title' => 'Jadwal Supervisi', 'period' => 'Semester '.$first->semester.' '.$first->tahun_ajaran, 'headers' => ['Nama guru', 'Kelas', 'Perencanaan', 'Proses', 'Penilaian'], 'note' => 'Jadwal supervisi akademik', 'filters' => [], 'stats' => ['Jumlah jadwal' => $group->count()], 'rows' => $group->map(fn ($row) => ['cells' => [$row->guru->name, $row->kelas, ...array_map(fn (string $key): string => $row->tanggalTahap($key)?->format('d/m/Y H:i') ?? '—', array_keys(SupelInstruments::COUNTS))]])];
            $this->generated('jadwal', $period, $data, array_filter(['guru_id' => $filters['guru_id'] ?? null]));
        }
    }

    private function term(string $academic, string $term): array
    {
        return ['tahun_ajaran' => $academic, 'semester' => $term, 'periode_bulan' => null, 'periode_tahun' => null];
    }

    private function month(int $year, int $month): array
    {
        $start = $month >= 7 ? $year : $year - 1;

        return ['periode_bulan' => $month, 'periode_tahun' => $year] + $this->term($start.'/'.($start + 1), $month >= 7 ? 'Ganjil' : 'Genap');
    }

    public static function localFile(string $tab, ?string $source): ?string
    {
        $public = str_starts_with(ltrim($source ?? '', '/'), 'storage/');
        $relative = $public ? substr(ltrim($source, '/'), 8) : $source;
        if (! $relative || str_contains($relative, '..') || strpbrk($relative, ':\\') !== false || str_starts_with($relative, '/') || ! preg_match('/^[a-z0-9]{1,16}$/i', pathinfo($relative, PATHINFO_EXTENSION))) {
            return null;
        }
        foreach ($tab === 'bahan' ? ($public ? ['public'] : ['local', 'public']) : ['local'] as $disk) {
            $path = Storage::disk($disk)->path($relative);
            if (is_file($path) && is_readable($path) && filesize($path) > 0) {
                return $path;
            }
        }

        return null;
    }

    private function original(string $tab, array $period, User $person, int $id, string $title, ?string $source): void
    {
        $path = self::localFile($tab, $source);
        $format = strtolower(pathinfo($path ?? '', PATHINFO_EXTENSION));
        if (! $path) {
            $this->warnings[] = $title.' · '.$person->name.' tidak dapat disalin. Periksa berkas sumber atau tautan eksternal.';

            return;
        }
        $this->add($tab, $period, $person, $id, 'asli', $format, $title, [], ['path' => $path, 'hash' => hash_file('sha256', $path)], 'Berkas asli');
    }

    private function generated(string $tab, array $period, array $data, array $filters, ?User $person = null, ?int $id = null): void
    {
        $individual = isset($data['individual']);
        $title = $data['title'].' · '.$data['period'];
        if ($individual && $tab === 'supel') {
            $title = 'Kelas '.$data['schedule']->kelas.' · '.$title;
        }
        $payload = $individual ? view('kepsek.rekap.isi-detail', $data + ['printing' => true])->render() : [$data['headers'], $data['rows']->pluck('cells')->all(), $data['stats'], $data['progress'] ?? null];
        $hash = hash('sha256', serialize([$title, $payload]));
        foreach ($individual ? ['pdf'] : ['pdf', 'xlsx'] as $format) {
            $this->add($tab, $period, $person, $id, $individual ? 'individual' : 'rekap', $format, $title, $filters, ['data' => $data, 'hash' => $hash], $individual ? 'Laporan individual' : 'Rekap '.strtoupper($format), $data['period']);
        }
    }

    private function add(string $tab, array $period, ?User $person, ?int $id, string $kind, string $format, string $title, array $filters, array $payload, string $group, ?string $label = null): void
    {
        ksort($filters);
        $meta = $period + ['kategori' => $tab, 'jenis_dokumen' => $kind, 'format' => $format, 'nama_dokumen' => Str::limit($title, 250, ''), 'nama_pegawai' => $person?->name, 'pegawai_id' => $person?->id, 'referensi_sumber' => $id, 'sumber' => Arsip::CATEGORIES[$tab], 'filter_laporan' => $filters];
        $key = hash('sha256', serialize(['semester', $tab, $period, $id, $kind, $format, $filters, $label, $kind === 'rekap' ? $title : null]));
        $payload['content_hash'] = $payload['hash'];
        $payload['hash'] = hash('sha256', serialize([$payload['hash'], $meta]));
        $this->items[$key] = $payload + compact('meta', 'group');
    }
}
