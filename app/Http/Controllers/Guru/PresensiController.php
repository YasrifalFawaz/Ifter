<?php

namespace App\Http\Controllers\Guru;

use App\Http\Controllers\Controller;
use App\Models\RekapKehadiran;
use App\Support\PresensiPdf;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Throwable;

class PresensiController extends Controller
{
    public function index(Request $request): View
    {
        $filters = $request->validate(['bulan' => 'nullable|integer|between:1,12', 'tahun' => 'nullable|integer|between:2000,9999']);
        $history = $request->user()->rekapKehadiran()
            ->when($filters['bulan'] ?? null, fn ($query, $month) => $query->where('periode_bulan', $month))
            ->when($filters['tahun'] ?? null, fn ($query, $year) => $query->where('tahun', $year))
            ->orderByDesc('tahun')->orderByDesc('periode_bulan')->paginate(12)->withQueryString();

        return view('guru.presensi.index', ['history' => $history, 'months' => PresensiPdf::MONTHS]);
    }

    public function preview(Request $request, PresensiPdf $reader): View
    {
        Gate::authorize('create', RekapKehadiran::class);
        $request->validate(['pdf' => 'required|file|mimes:pdf|extensions:pdf|max:5120'], ['pdf.required' => 'Pilih PDF kehadiran.', 'pdf.mimes' => 'Hanya dokumen PDF yang didukung.', 'pdf.max' => 'Ukuran PDF maksimal 5 MB.']);
        $file = $request->file('pdf');
        $data = $reader->read($file->getRealPath());
        $summary = $data['summary'];
        $existing = $request->user()->rekapKehadiran()->where('tahun', $summary['tahun'])->where('periode_bulan', $summary['periode_bulan'])->first();
        $path = $file->store('presensi/preview', 'local');
        abort_unless($path, 503);
        $this->discard($request);
        $token = Str::random(40);
        $request->session()->put('presensi', ['owner' => $request->user()->id, 'token' => $token, 'expires' => now()->addMinutes(30)->timestamp, 'path' => $path, 'data' => $data, 'previous' => $existing?->only('id', 'file_pdf')]);

        return view('guru.presensi.detail', $data + ['token' => $token, 'replace' => $existing !== null]);
    }

    private function discard(Request $request): void
    {
        $draft = $request->session()->pull('presensi');
        if ($draft) {
            Storage::disk('local')->delete($draft['path']);
        }
    }

    private function draft(Request $request): array
    {
        $draft = $request->session()->get('presensi');
        if (! $draft || $draft['owner'] !== $request->user()->id || $draft['expires'] < now()->timestamp || $request->input('token') !== $draft['token'] || ! Storage::disk('local')->exists($draft['path'])) {
            throw ValidationException::withMessages(['pdf' => 'Pratinjau sudah berakhir. Unggah kembali PDF.'])->redirectTo(route($request->user()->role->value.'.presensi.index'));
        }

        return $draft;
    }

    public function cancel(Request $request): RedirectResponse
    {
        $this->draft($request);
        $this->discard($request);

        return to_route($request->user()->role->value.'.presensi.index');
    }

    public function store(Request $request): RedirectResponse
    {
        Gate::authorize('create', RekapKehadiran::class);
        $draft = $this->draft($request);
        if ($draft['previous'] && ! $request->boolean('replace')) {
            return to_route($request->user()->role->value.'.presensi.index')->withErrors(['replace' => 'Penggantian belum dikonfirmasi. Data lama tetap tersimpan.']);
        }
        $disk = Storage::disk('local');
        $path = 'presensi/'.$request->user()->id.'/'.Str::uuid().'.pdf';
        abort_unless($disk->copy($draft['path'], $path), 503);
        try {
            $record = DB::transaction(function () use ($request, $draft, $path): RekapKehadiran {
                $summary = $draft['data']['summary'];
                $user = $request->user()->newQuery()->lockForUpdate()->findOrFail($request->user()->id);
                $record = $user->rekapKehadiran()->where('tahun', $summary['tahun'])->where('periode_bulan', $summary['periode_bulan'])->lockForUpdate()->first();
                if ($record?->only('id', 'file_pdf') !== $draft['previous']) {
                    throw ValidationException::withMessages(['pdf' => 'Data periode ini telah berubah. Unggah kembali PDF.'])->redirectTo(route($request->user()->role->value.'.presensi.index'));
                }
                if ($record) {
                    Gate::authorize('update', $record);
                    $record->detail()->delete();
                } else {
                    $record = $user->rekapKehadiran()->make();
                }
                $record->fill($summary + ['file_pdf' => $path])->saveOrFail();
                $record->detail()->createMany($draft['data']['days']);

                return $record;
            });
        } catch (Throwable $exception) {
            $disk->delete($path);
            throw $exception;
        }
        $this->discard($request);
        if ($draft['previous']['file_pdf'] ?? null) {
            $disk->delete($draft['previous']['file_pdf']);
        }

        return to_route($request->user()->role->value.'.presensi.show', $record->id)->with('status', 'Presensi berhasil disimpan.');
    }

    public function show(Request $request, int $id): View
    {
        $record = $request->user()->rekapKehadiran()->with('detail')->findOrFail($id);

        return view('guru.presensi.detail', ['record' => $record, 'summary' => $record->attributesToArray(), 'days' => $record->detail->toArray()]);
    }

    public function pdf(Request $request, int $id): StreamedResponse
    {
        $record = $request->user()->rekapKehadiran()->findOrFail($id);
        $disk = Storage::disk('local');
        abort_unless($record->file_pdf && $disk->exists($record->file_pdf), 404);

        return $disk->response($record->file_pdf, 'presensi.pdf', ['Content-Type' => 'application/pdf', 'Cache-Control' => 'private, no-store', 'X-Content-Type-Options' => 'nosniff']);
    }
}
