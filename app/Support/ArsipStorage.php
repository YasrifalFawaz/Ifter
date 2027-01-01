<?php

namespace App\Support;

use App\Models\Arsip;
use App\Models\ArsipFinalisasi;
use App\Models\ArsipVersi;
use App\Models\AuditLog;
use App\Models\User;
use Closure;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Throwable;

class ArsipStorage
{
    public function __construct(private RekapExport $export) {}

    public function inspect(array $items): array
    {
        $existing = Arsip::with('latestVersion')->whereIn('identitas', array_keys($items))->get()->keyBy('identitas');
        foreach ($items as $key => &$item) {
            $last = $existing->get($key)?->latestVersion;
            $item['last'] = $last?->versi ?? 0;
            $item['previous'] = $last;
            $item['same'] = $last && $last->data_hash === $item['hash'];
        }

        return $items;
    }

    public function signature(array $items): string
    {
        ksort($items);

        return hash('sha256', serialize(array_map(fn (array $item): string => $item['hash'], $items)));
    }

    public function finalize(array $items, User $actor, ?string $note, int $revision, Closure $progress): ArsipFinalisasi
    {
        $disk = Storage::disk('local');
        $files = [];
        $prepared = [];
        $versions = [];
        $done = 0;
        $scope = array_intersect_key(reset($items)['meta'], array_flip(['tahun_ajaran', 'semester']));
        try {
            foreach ($items as $key => $item) {
                $progress($done++);
                if ($item['same']) {
                    $this->verified($item['previous']);
                    $versions[$key] = $item['previous'];

                    continue;
                }
                $meta = $item['meta'];

                $path = 'arsip/'.Str::slug($meta['tahun_ajaran']).'/'.strtolower($meta['semester']).'/'.$meta['kategori'].'/'.Str::uuid().'.'.$meta['format'];
                $files[] = $path;
                if (isset($item['path'])) {
                    $stream = fopen($item['path'], 'rb');
                    try {
                        $ok = $disk->put($path, $stream);
                    } finally {
                        if (is_resource($stream)) {
                            fclose($stream);
                        }
                    }
                } else {
                    $content = $this->export->download($item['data'] + ['principal' => $actor->name], $meta['format'])->getContent();
                    $ok = $disk->put($path, $content);
                }
                if (! $ok || ! $disk->size($path)) {
                    throw new \RuntimeException('Berkas arsip gagal disimpan.');
                }
                $hash = hash_file('sha256', $disk->path($path));
                if (isset($item['path']) && $hash !== $item['content_hash']) {
                    throw ValidationException::withMessages(['arsip' => 'Berkas sumber berubah. Periksa ulang sebelum melanjutkan.']);
                }
                $prepared[$key] = [$meta, $path, $hash, $disk->size($path)];
            }
            ksort($prepared);
            $progress($done);

            return DB::transaction(function () use ($prepared, $actor, $items, $note, $revision, $versions, $scope): ArsipFinalisasi {
                $lastFinal = ArsipFinalisasi::where($scope)->orderByDesc('versi')->lockForUpdate()->first();
                $signature = $this->signature($items);
                if (($lastFinal?->versi ?? 0) !== $revision || $lastFinal?->data_hash === $signature) {
                    throw ValidationException::withMessages(['arsip' => 'Versi semester berubah atau identik. Periksa kembali periode ini.']);
                }
                foreach ($prepared as $key => [$meta,$path,$hash,$size]) {
                    $archive = Arsip::firstOrCreate(['identitas' => $key], $meta);
                    $archive = Arsip::lockForUpdate()->findOrFail($archive->id);
                    $last = $archive->versions()->max('versi') ?? 0;
                    if ((int) $last !== $items[$key]['last']) {
                        throw ValidationException::withMessages(['arsip' => 'Versi arsip telah berubah. Ulangi konfirmasi.']);
                    }
                    $archive->update($meta);
                    $version = $archive->versions()->create(['versi' => $last + 1, 'format' => $meta['format'], 'file_path' => $path, 'file_hash' => $hash, 'data_hash' => $items[$key]['hash'], 'ukuran_file' => $size, 'catatan' => $note, 'diarsipkan_oleh' => $actor->id, 'nama_pengarsip' => $actor->name, 'metadata' => $meta]);
                    $versions[$key] = $version;
                    AuditLog::record('arsip.created', $version, newValues: ['arsip' => $archive->id, 'versi' => $version->versi]);
                }
                $final = ArsipFinalisasi::create($scope + [
                    'versi' => $revision + 1, 'jumlah_dokumen' => count($versions),
                    'total_ukuran' => collect($versions)->sum('ukuran_file'), 'data_hash' => $signature,
                    'catatan' => $note, 'difinalisasi_oleh' => $actor->id, 'nama_pengarsip' => $actor->name,
                ]);
                foreach ($versions as $version) {
                    $final->details()->create(['arsip_versi_id' => $version->id, 'lokasi_zip' => ArsipZip::location($version)]);
                }
                AuditLog::record($revision ? 'arsip.revisi' : 'arsip.finalisasi', $final, newValues: $scope + ['versi' => $final->versi, 'jumlah' => count($versions)]);

                return $final;
            });
        } catch (Throwable $error) {
            foreach ($files as $file) {
                $disk->delete($file);
            }
            throw $error;
        }
    }

    public function verified(ArsipVersi $version): string
    {
        $disk = Storage::disk('local');
        abort_unless($disk->exists($version->file_path), 409, 'Berkas arsip tidak ditemukan.');
        $path = $disk->path($version->file_path);
        abort_unless(hash_file('sha256', $path) === $version->file_hash, 409, 'Integritas berkas arsip tidak sesuai.');

        return $path;
    }
}
