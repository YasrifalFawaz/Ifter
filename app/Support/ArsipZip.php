<?php

namespace App\Support;

use App\Models\Arsip;
use App\Models\ArsipVersi;
use App\Models\AuditLog;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;
use PharData;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Throwable;

class ArsipZip
{
    public function __construct(private ArsipStorage $storage, private RekapExport $export) {}

    public static function location(ArsipVersi $version): string
    {
        $m = $version->metadata;
        $categoryName = Arsip::CATEGORIES[$m['kategori']];
        $folder = sprintf('%02d_', array_search($m['kategori'], array_keys(Arsip::CATEGORIES)) + 1).Str::slug($categoryName, '_');
        $parts = ['Semester_'.$m['semester'], $folder];
        if ($m['periode_bulan']) {
            $parts[] = sprintf('%02d_', $m['periode_bulan']).PresensiPdf::MONTHS[$m['periode_bulan']];
        }
        if ($m['kategori'] === 'supel' && $m['jenis_dokumen'] === 'individual') {
            $parts[] = 'Hasil_Individual';
            $m['nama_dokumen'] = $m['nama_pegawai'].' '.$m['nama_dokumen'];
        } elseif ($m['nama_pegawai']) {
            $parts[] = substr(Str::slug($m['nama_pegawai'], '_'), 0, 38).'_'.$m['pegawai_id'];
        }
        $suffix = $version->exists ? $version->arsip_id.'_V'.$version->versi : 'aktif_'.substr($version->arsip_id, 0, 16);
        $parts[] = substr(Str::slug($m['nama_dokumen'], '_'), 0, 70).'_'.$suffix.'.'.$version->format;

        return implode('/', $parts);
    }

    public function download(Collection $versions, string $year, ?string $term, ?string $category): BinaryFileResponse
    {
        abort_if($versions->isEmpty(), 404, 'Tidak ada dokumen untuk diunduh.');
        set_time_limit(0);
        $directory = storage_path('app/private/arsip-zip/'.Str::uuid());
        File::ensureDirectoryExists($directory, 0700);
        $file = $directory.'/arsip.zip';
        register_shutdown_function(static function () use ($directory): void {
            if (is_dir($directory)) {
                File::deleteDirectory($directory);
            }
        });
        try {
            $paths = [];
            $index = collect();
            $size = $versions->sum('ukuran_file');
            if ($size >= 4000000000 || $versions->count() >= 65534) {
                abort(422, 'Ukuran ZIP terlalu besar. Unduh per kategori atau gunakan versi terbaru.');
            }
            foreach ($versions as $version) {
                $m = $version->metadata;
                $categoryName = Arsip::CATEGORIES[$m['kategori']];
                $relative = $version->pivot?->lokasi_zip ?? self::location($version);
                if ($version->exists) {
                    $paths[$relative] = $this->storage->verified($version);
                } else {
                    $item = $version->getRelation('source');
                    if (isset($item['path'])) {
                        $paths[$relative] = $item['path'];
                    } else {
                        $tmp = $directory.'/'.Str::uuid().'.'.$version->format;
                        $content = $this->export->download($item['data'] + ['principal' => auth()->user()->name], $version->format)->getContent();
                        if (File::put($tmp, $content) !== strlen($content)) {
                            throw new \RuntimeException('Penyimpanan sementara gagal.');
                        }
                        $paths[$relative] = $tmp;
                    }
                    $size += filesize($paths[$relative]);
                    if ($size >= 4000000000) {
                        abort(422, 'ZIP terlalu besar. Unduh per kategori.');
                    }
                }
                $index->push(['cells' => [$index->count() + 1, $m['nama_dokumen'], $categoryName, $m['nama_pegawai'] ?? '—', $m['semester'].' '.$year, strtoupper($version->format), $version->exists ? 'V'.$version->versi : 'Aktif', $version->created_at?->format('d/m/Y H:i') ?? '—', $relative]]);
            }
            $contents = $this->export->download(['title' => 'Daftar Isi Arsip', 'tab' => 'arsip', 'period' => $year.' '.($term ?? 'Semua Semester'), 'filters' => [], 'stats' => ['Dokumen' => $index->count(), 'Ukuran (byte)' => $size], 'headers' => ['No.', 'Nama dokumen', 'Kategori', 'Pegawai', 'Periode', 'Format', 'Versi', 'Tanggal arsip', 'Lokasi'], 'rows' => $index], 'xlsx')->getContent();
            $manifest = $directory.'/Daftar_Isi_Arsip.xlsx';
            File::put($manifest, $contents);
            $paths['Daftar_Isi_Arsip.xlsx'] = $manifest;
            $zip = new PharData($file);
            $zip->buildFromIterator(new \ArrayIterator($paths));
            if (count($zip) !== count($paths)) {
                throw new \RuntimeException('Jumlah dokumen ZIP tidak sesuai.');
            }
            unset($zip);
            File::delete($manifest);
            AuditLog::record('arsip.zip', newValues: ['tahun' => $year, 'semester' => $term, 'kategori' => $category, 'versi' => $versions->pluck('id')->all()]);
            $name = 'Arsip_SDN_115_Turangga_'.Str::slug($year).($term ? '_'.$term : '').($category ? '_'.$category : '').'.zip';

            return response()->download($file, $name, ['Content-Type' => 'application/zip', 'Cache-Control' => 'private, no-store'])->deleteFileAfterSend();
        } catch (Throwable $error) {
            unset($zip);
            File::deleteDirectory($directory);
            throw $error;
        }
    }
}
