<?php

namespace App\Http\Controllers\Kepsek;

use App\Http\Controllers\Controller;
use App\Models\Arsip;
use App\Models\ArsipFinalisasi;
use App\Models\ArsipVersi;
use App\Models\AuditLog;
use App\Support\ArsipPeriode;
use App\Support\ArsipSources;
use App\Support\ArsipStorage;
use App\Support\ArsipZip;
use App\Support\RekapExport;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\Response;
use Throwable;

class ArsipSemesterController extends Controller
{
    public function __construct(private ArsipSources $sources, private ArsipStorage $storage) {}

    private function scope(Request $request, bool $annual = false): array
    {
        Gate::authorize('viewAny', Arsip::class);
        $params = $request->validate([
            'tahun_ajaran' => 'required|string|max:20',
            'semester' => $annual ? 'nullable|in:Ganjil,Genap,semua' : 'required|in:Ganjil,Genap',
            'kategori' => ['nullable', Rule::in(array_keys(Arsip::CATEGORIES))],
            'versi' => 'sometimes|integer|min:1',
            'cari' => 'nullable|string|max:150', 'bulan' => 'nullable|integer|between:1,12',
            'format' => 'nullable|alpha_num|max:16', 'page' => 'sometimes|integer|min:1|max:100000',
        ]);

        return ['tahun_ajaran' => $params['tahun_ajaran'], 'semester' => $params['semester'] ?? 'semua'];
    }

    public function index(ArsipPeriode $catalog): View
    {
        Gate::authorize('viewAny', Arsip::class);

        $years = $catalog->years();
        $comparisons = [];
        foreach ($years as $cards) {
            foreach ($cards as $card) {
                if ($final = $card['final']) {
                    $comparisons[$final->id] = $this->hasSourceChanges($final);
                }
            }
        }

        return view('kepsek.arsip.periode', compact('years', 'comparisons'));
    }

    private function hasSourceChanges(ArsipFinalisasi $final): ?bool
    {
        try {
            [$live, $issues] = $this->sources->plan(['tahun_ajaran' => $final->tahun_ajaran, 'semester' => $final->semester]);

            return $issues || $this->storage->signature($live) !== $final->data_hash;
        } catch (Throwable $error) {
            report($error);

            return null;
        }
    }

    private function finalFor(array $scope, ?int $revision): ?ArsipFinalisasi
    {
        $query = ArsipFinalisasi::where($scope);

        return $revision ? $query->where('versi', $revision)->firstOrFail() : $query->orderByDesc('versi')->first();
    }

    private function documents(array $scope, ?ArsipFinalisasi $final, ?string $category = null): array
    {
        if ($final) {
            $versions = $final->documents()->get();

            return [$versions->filter(fn ($version) => ! $category || $version->metadata['kategori'] === $category), []];
        }
        [$items,$warnings] = $this->sources->plan($scope + ['kategori' => $category]);
        $versions = collect($items)->map(function (array $item, string $key): ArsipVersi {
            $version = new ArsipVersi(['metadata' => $item['meta'], 'format' => $item['meta']['format'], 'arsip_id' => $key]);
            $version->setRelation('source', $item);

            return $version;
        });

        return [$versions, $warnings];
    }

    private function changes(array $items, ?ArsipFinalisasi $final): array
    {
        $before = $final ? $final->documents()->with('arsip')->get()->keyBy('arsip.identitas') : collect();
        $changes = ['Baru' => [], 'Berubah' => [], 'Tidak tersedia lagi' => [], 'Tetap' => []];
        foreach ($items as $key => $item) {
            $old = $before->pull($key);
            $type = ! $old ? 'Baru' : ($old->data_hash === $item['hash'] ? 'Tetap' : 'Berubah');
            $changes[$type][] = $item['meta'];
        }
        foreach ($before as $old) {
            $changes['Tidak tersedia lagi'][] = $old->metadata;
        }

        return $changes;
    }

    public function semester(Request $request): View
    {
        $scope = $this->scope($request);
        $history = ArsipFinalisasi::where($scope)->orderByDesc('versi')->get();
        $final = $this->finalFor($scope, $request->integer('versi') ?: null);
        $category = $request->input('kategori');
        [$documents,$warnings] = $this->documents($scope, $final);
        $changed = false;
        if ($final && $final->is($history->first())) {
            $changed = $this->hasSourceChanges($final);
            if ($changed === null) {
                $changed = false;
                $warnings[] = 'Data sumber belum dapat dibandingkan. Salinan final tetap tersedia.';
            }
        }
        $groups = $documents->countBy(fn ($doc) => $doc->metadata['kategori']);
        $formats = $documents->pluck('format')->unique()->sort();
        $total = $documents->count();
        $documents = $documents->filter(function ($doc) use ($request, $category): bool {
            $m = $doc->metadata;

            return (! $category || $category === $m['kategori'])
            && (! $request->filled('format') || $doc->format === $request->input('format'))
            && (! $request->filled('bulan') || (int) $m['periode_bulan'] === $request->integer('bulan'))
            && str_contains(mb_strtolower($m['nama_dokumen'].' '.$m['nama_pegawai']), mb_strtolower((string) $request->input('cari')));
        })->sortBy(fn ($doc) => [$doc->metadata['kategori'], $doc->metadata['periode_bulan'], $doc->metadata['nama_dokumen'], $doc->metadata['nama_pegawai']])->values();
        $page = min(max(1, (int) ceil($documents->count() / 15)), $request->integer('page', 1));
        $rows = (new LengthAwarePaginator($documents->forPage($page, 15), $documents->count(), 15, $page, ['path' => $request->url()]))->withQueryString();

        return view('kepsek.arsip.semester', compact('scope', 'history', 'final', 'changed', 'groups', 'formats', 'total', 'rows', 'category', 'warnings'));
    }

    private function previewType(string $format): string
    {
        return match ($format) {
            'pdf' => 'application/pdf',
            'jpg', 'jpeg' => 'image/jpeg',
            'png' => 'image/png',
            default => abort(404),
        };
    }

    public function file(Request $request, string $key, string $action, RekapExport $export): Response
    {
        $scope = $this->scope($request);
        abort_if($this->finalFor($scope, null), 409, 'Semester sudah final. Muat ulang halaman.');
        [$items] = $this->sources->plan($scope + ['kategori' => $request->input('kategori')]);
        $item = $items[$key] ?? abort(404);
        $meta = $item['meta'];
        $inline = $action === 'lihat';
        $name = Str::slug($meta['nama_dokumen'].' '.$meta['nama_pegawai']).'.'.$meta['format'];
        $headers = ['Content-Type' => $inline ? $this->previewType($meta['format']) : 'application/octet-stream', 'X-Content-Type-Options' => 'nosniff', 'Cache-Control' => 'private, no-store'];
        if (isset($item['path'])) {
            $response = response()->download($item['path'], $name, $headers, $inline ? 'inline' : 'attachment');
        } else {
            $response = $export->download($item['data'] + ['principal' => $request->user()->name], $meta['format']);
            $response->headers->set('Content-Disposition', ($inline ? 'inline' : 'attachment').'; filename="'.$name.'"');
        }
        AuditLog::record('arsip.aktif.'.$action, newValues: $scope + ['dokumen' => $key]);

        return $response;
    }

    public function prepare(Request $request): View
    {
        Gate::authorize('create', Arsip::class);
        $scope = $this->scope($request);
        $final = $this->finalFor($scope, null);
        [$items,$warnings] = $this->sources->plan($scope);
        $supelStats = collect($items)->firstWhere('meta.kategori', 'supel')['data']['stats'] ?? null;
        $changes = $this->changes($items, $final);
        $groups = collect($items)->countBy('meta.kategori');
        $signature = $this->storage->signature($items);
        $token = Str::random(40);
        $ready = $items && ! $warnings && $signature !== $final?->data_hash;
        $ongoing = ArsipPeriode::period(now()->year, now()->month) === array_values($scope);
        if ($ready) {
            Cache::put($this->key($token), ['scope' => $scope, 'revision' => $final?->versi ?? 0, 'signature' => $signature, 'total' => count($items), 'done' => 0], now()->addMinutes(30));
        }

        return view('kepsek.arsip.finalisasi', compact('scope', 'groups', 'changes', 'warnings', 'token', 'final', 'ready', 'ongoing', 'supelStats'));
    }

    private function key(string $token): string
    {
        abort_unless(preg_match('/^[a-zA-Z0-9]{40}$/D', $token), 404);

        return 'arsip-final-'.auth()->id().'-'.$token;
    }

    public function progress(string $token): JsonResponse
    {
        $draft = Cache::get($this->key($token)) ?? abort(404);

        return response()->json(['done' => $draft['done'], 'total' => $draft['total']]);
    }

    public function cancel(string $token): JsonResponse
    {
        $key = $this->key($token);
        Cache::put($key.'-cancel', true, 3600);

        return response()->json(['cancelled' => true]);
    }

    public function store(Request $request): RedirectResponse
    {
        Gate::authorize('create', Arsip::class);
        $values = $request->validate(['token' => 'required|string|size:40', 'catatan' => 'nullable|string|max:2000', 'setuju' => 'accepted']);
        $key = $this->key($values['token']);
        $draft = Cache::get($key);
        if (! $draft || ! Cache::add($key.'-running', true, 3600)) {
            return to_route('kepsek.arsip.index')->withErrors(['arsip' => 'Konfirmasi kedaluwarsa atau sudah diproses. Periksa kembali semester.']);
        }
        $scope = $draft['scope'];
        set_time_limit(0);
        try {
            $progress = function (int $done) use ($key, $draft): void {
                if (Cache::has($key.'-cancel')) {
                    throw ValidationException::withMessages(['arsip' => 'Finalisasi dibatalkan. Tidak ada versi baru yang disimpan.']);
                }
                Cache::put($key, ['done' => $done] + $draft, 3600);
            };
            $check = function () use ($scope, $draft): array {
                [$items,$warnings] = $this->sources->plan($scope);
                if ($warnings || ! $items || $this->storage->signature($items) !== $draft['signature']) {
                    throw ValidationException::withMessages(['arsip' => 'Sumber berubah. Silakan periksa ulang sebelum finalisasi.']);
                }

                return $items;
            };
            $items = $this->storage->inspect($check());
            $final = $this->storage->finalize($items, $request->user(), $values['catatan'] ?? null, $draft['revision'], function (int $done) use ($draft, $progress, $check): void {
                if ($done === $draft['total']) {
                    $check();
                }
                $progress($done);
            });

            return to_route('kepsek.arsip.semester', $scope)->with('status', 'Arsip final V'.$final->versi.' berhasil disimpan.');
        } catch (ValidationException $exception) {
            return to_route('kepsek.arsip.semester', $scope)->withErrors($exception->errors());
        } catch (Throwable $error) {
            report($error);

            return to_route('kepsek.arsip.semester', $scope)->withErrors(['arsip' => 'Finalisasi gagal. Tidak ada versi baru yang disimpan. Periksa berkas sumber dan ruang penyimpanan.']);
        } finally {
            Cache::forget($key);
            Cache::forget($key.'-cancel');
        }
    }

    public function zip(Request $request, ArsipZip $zip): Response|View
    {
        $scope = $this->scope($request, true);
        $category = $request->input('kategori');
        $term = $scope['semester'] === 'semua' ? null : $scope['semester'];
        $year = $scope['tahun_ajaran'];
        $versions = collect();
        $warnings = [];
        $labels = [];
        foreach ($term ? [$term] : ['Ganjil', 'Genap'] as $semester) {
            $part = ['tahun_ajaran' => $year, 'semester' => $semester];
            $final = $this->finalFor($part, $term ? ($request->integer('versi') ?: null) : null);
            [$docs,$issues] = $this->documents($part, $final, $category);
            $warnings = array_merge($warnings, $issues);
            if ($docs->isNotEmpty()) {
                $labels[$semester] = $final ? 'Final V'.$final->versi : 'Aktif';
                $versions = $versions->concat($docs);
            }
        }
        if ($request->isMethod('post')) {
            abort_if($warnings && ! $request->boolean('tersedia'), 422);

            return $zip->download($versions, $year, $term, $category);
        }

        return view('kepsek.arsip.unduh', compact('scope', 'term', 'category', 'versions', 'warnings', 'labels'));
    }

    public function finalFile(ArsipVersi $versi, string $action): BinaryFileResponse
    {
        Gate::authorize('view', $versi->arsip);
        abort_unless($versi->memberships()->exists(), 404);
        $path = $this->storage->verified($versi);
        $preview = $action === 'lihat';
        $contentType = $preview ? $this->previewType($versi->format) : 'application/octet-stream';
        AuditLog::record('arsip.'.$action, $versi);
        $name = Str::slug($versi->metadata['nama_dokumen']).'-v'.$versi->versi.'.'.$versi->format;

        return response()->download($path, $name, ['Content-Type' => $contentType, 'X-Content-Type-Options' => 'nosniff', 'Cache-Control' => 'private, no-store', 'Content-Security-Policy' => 'sandbox'], $preview ? 'inline' : 'attachment');
    }
}
