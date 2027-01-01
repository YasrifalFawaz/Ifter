<?php

namespace App\Support;

use Illuminate\Support\Facades\Process;
use Illuminate\Validation\ValidationException;
use Symfony\Component\Process\Exception\ExceptionInterface;

class PresensiPdf
{
    public const MONTHS = [1 => 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];

    private const HEADER = '1 2 3 4 5 6 7 8 9 10 11 12 13 14 15 16 17 18 19 20 21 22 23 24 25';

    /** Horizontal positions in points on the school's Letter template. */
    private const COLUMNS = [163 => 'D', 172 => 'T', 181 => 'K', 322 => 'D', 334 => 'T', 344 => 'K', 392 => 'Dinas luar', 403 => 'Sakit', 415 => 'Izin', 426 => 'Cuti', 439 => 'Diklat', 453 => 'Rawat inap', 464 => 'Rawat jalan', 476 => 'WFH/WFA', 487 => 'Isolasi mandiri', 498 => 'Belum bekerja', 512 => 'Tanpa keterangan'];

    private function check(bool $valid): void
    {
        if (! $valid) {
            throw ValidationException::withMessages(['pdf' => 'Format, periode, atau baris presensi tidak lengkap. Gunakan PDF asli Detail Kehadiran Pegawai satu bulan.']);
        }
    }

    private function extract(string $path, array $options): string
    {
        try {
            $result = Process::timeout(15)->run([config('services.presensi.binary'), '-enc', 'UTF-8', '-l', '5', ...$options, $path, '-']);
        } catch (ExceptionInterface) {
            throw ValidationException::withMessages(['pdf' => 'Pembaca PDF tidak tersedia atau melewati batas waktu. Hubungi pengelola aplikasi.']);
        }
        if (in_array($result->exitCode(), [127, 9009])) {
            throw ValidationException::withMessages(['pdf' => 'Xpdf tidak tersedia. Periksa konfigurasi PDFTOTEXT_PATH.']);
        }
        $this->check($result->successful() && strlen($result->output()) < 500000);

        return str_replace("\r", '', $result->output());
    }

    /** @return array{identity:array,summary:array,days:array} */
    public function read(string $path): array
    {
        $raw = $this->extract($path, ['-raw']);
        $layout = $this->extract($path, ['-layout', '-fixed', '1']);
        $this->check(str_contains($raw, 'Detail Kehadiran Pegawai') && substr_count($raw, 'PERIODE') === 1 && str_contains($raw, 'D S I C DK R J W M B TK'));
        $this->check((bool) preg_match('/PERIODE\s*:\s*0?1 (\w+) (\d{4}) s\.d (\d+) \1 \2\b/', $raw, $period));
        $month = array_search($period[1], self::MONTHS, true);
        $year = (int) $period[2];
        $this->check($month !== false && $year >= 2000 && (int) $period[3] === cal_days_in_month(CAL_GREGORIAN, $month, $year));
        $this->check((bool) preg_match('/Prosentase Tingkat Kehadiran\s*:\s*(\d+(?:[.,]\d{1,2})?)\s*%?(?:\n|$)/', $raw, $percent));
        $rate = (float) str_replace(',', '.', $percent[1]);
        $this->check($rate <= 100);
        $identity = [];
        foreach (['Nama' => 'N *A *M *A', 'NIP' => 'N *I *P', 'User ID' => 'USER ID'] as $label => $pattern) {
            preg_match('/^'.$pattern.' *: *([^\n]*)/m', $raw, $value);
            $identity[$label] = trim($value[1] ?? '');
        }
        $days = [];
        $total = 0;
        $pages = explode("\f", trim($raw, "\n\f"));
        $layouts = explode("\f", trim($layout, "\n\f"));
        $this->check(count($pages) === count($layouts) && count($pages) <= 4);
        foreach ($pages as $index => $page) {
            if (! str_contains($page, self::HEADER)) {
                $this->check($index === count($pages) - 1 && str_contains($page, 'Keterangan'));

                continue;
            }
            $layoutLines = explode("\n", $layouts[$index]);
            $headers = array_filter($layoutLines, fn (string $line): bool => str_contains($line, 'D S I C DK R J W M B TK'));
            $this->check(count($headers) === 1 && abs(strpos(reset($headers), 'D S I C DK R J W M B TK') - 393) <= 2);
            $body = explode(self::HEADER, $page, 2)[1];
            $body = preg_split('/Keterangan|[^\n]*Print Preview|about:blank/', $body)[0];
            $body = trim(preg_replace('/\s+/', ' ', $body));
            preg_match_all('/\bx\b/i', $layouts[$index], $matches, PREG_OFFSET_CAPTURE);
            $positions = [];
            foreach ($matches[0] as [, $offset]) {
                $positions[] = $offset - strrpos(substr($layouts[$index], 0, $offset), "\n") - 1;
            }
            while ($body !== '') {
                $this->check((bool) preg_match('/^(\d+) (\d+) '.$period[1].' '.$year.' (.+?)(?= \d+ \d+ '.$period[1].' '.$year.' |$)/', $body, $row));
                $day = (int) $row[2];
                $this->check((int) $row[1] === count($days) + 1 && $day > ($lastDay ?? 0) && $day <= (int) $period[3]);
                $lastDay = $day;
                $body = trim(substr($body, strlen($row[0])));
                $entry = $this->parseDay(explode(' ', strtolower($row[3])), $positions, $total);
                $days[] = ['tanggal' => sprintf('%04d-%02d-%02d', $year, $month, $day), ...$entry];
            }
            $this->check(empty($positions));
        }
        $this->check(count($days) > 0);
        $counts = array_count_values(array_column($days, 'status'));

        return ['identity' => $identity, 'days' => $days, 'summary' => [
            'periode_bulan' => $month, 'tahun' => $year, 'hari_kerja' => count($days), 'persentase_kehadiran' => $rate,
            'hadir' => $counts['Hadir'] ?? 0, 'izin' => $counts['Izin'] ?? 0, 'sakit' => $counts['Sakit'] ?? 0, 'alpha' => $counts['Tanpa keterangan'] ?? 0,
            'kategori_absensi' => $counts, 'terlambat_detik' => array_sum(array_column($days, 'terlambat_detik')),
            'pulang_cepat_detik' => array_sum(array_column($days, 'pulang_cepat_detik'))]];
    }

    private function parseDay(array $tokens, array &$positions, int &$total): array
    {
        $flags = [];
        foreach ($tokens as $token) {
            if ($token !== 'x') {
                continue;
            }
            $position = array_shift($positions);
            $this->check($position !== null);
            $column = null;
            foreach (self::COLUMNS as $point => $label) {
                if (abs($position - $point) <= 3) {
                    $column = $point < 300 ? 'pagi' : ($point < 380 ? 'pulang' : 'absensi');
                    $this->check(! isset($flags[$column]));
                    $flags[$column] = $label;
                    break;
                }
            }
            $this->check($column !== null);
        }
        $times = array_values(array_diff($tokens, ['x']));
        $arrival = array_shift($times);
        $accumulated = $this->seconds(array_pop($times));
        $late = ($flags['pagi'] ?? null) === 'T' ? $this->seconds(array_shift($times)) : 0;
        $this->check(array_shift($times) === '-');
        $departure = array_shift($times);
        $early = ($flags['pulang'] ?? null) === 'T' ? $this->seconds(array_shift($times)) : 0;
        $total += $late + $early;
        $this->check(! $times && $accumulated === $total);
        foreach ([$arrival, $departure] as $time) {
            $this->check($this->seconds($time) < 86400);
        }
        $this->check(isset($flags['absensi']) || $arrival !== '-' || $departure !== '-');

        return ['jam_datang' => $arrival === '-' ? null : $arrival, 'jam_pulang' => $departure === '-' ? null : $departure,
            'status' => $flags['absensi'] ?? 'Hadir', 'kode_pagi' => $flags['pagi'] ?? null, 'kode_pulang' => $flags['pulang'] ?? null,
            'terlambat_detik' => $late, 'pulang_cepat_detik' => $early];
    }

    public static function duration(int $seconds): string
    {
        return sprintf('%02d:%02d:%02d', intdiv($seconds, 3600), intdiv($seconds % 3600, 60), $seconds % 60);
    }

    private function seconds(?string $time): int
    {
        if ($time === '-') {
            return 0;
        }
        $this->check((bool) preg_match('/^(\d{2,3}):([0-5]\d):([0-5]\d)$/', $time ?? '', $parts));

        return $parts[1] * 3600 + $parts[2] * 60 + $parts[3];
    }
}
