<?php

namespace App\Http\Controllers\Kepsek;

use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Models\RekapKehadiran;
use App\Support\PresensiPdf;
use App\Support\RekapExport;
use App\Support\RekapGuru;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class RekapKehadiranController extends Controller
{
    private function filters(Request $request): array
    {
        $rules = [
            'jenis' => 'sometimes|in:bulanan,semester',
            'bulan' => 'sometimes|integer|between:1,12',
            'tahun' => 'sometimes|integer|between:2000,9999',
            'semester' => 'sometimes|in:ganjil,genap',
            'ajaran' => 'sometimes|integer|between:1999,9998',
            'nama' => 'nullable|string|max:100',
            'status' => 'nullable|in:sudah,belum',
            'page' => 'sometimes|integer|between:1,100000',
        ];
        if ($request->user()->role === UserRole::Guru) {
            unset($rules['nama'], $rules['status']);
        }

        return $request->validate($rules);
    }

    public function index(Request $request, RekapGuru $report): View
    {
        $personal = $request->user()->role === UserRole::Guru;
        $data = $report->build($this->filters($request), $personal ? $request->user()->id : null) + compact('personal');
        $rows = $data['rows'];
        $page = min(max(1, (int) ceil($rows->count() / 15)), (int) $request->input('page', 1));
        $data['rows'] = (new LengthAwarePaginator($rows->forPage($page, 15), $rows->count(), 15, $page, ['path' => $request->url()]))->withQueryString();

        return view('kepsek.rekap.index', $data);
    }

    public function export(Request $request, string $format, RekapGuru $report, RekapExport $export): Response
    {
        $personal = $request->user()->role === UserRole::Guru;
        $data = $report->build($this->filters($request), $personal ? $request->user()->id : null) + compact('personal');
        $data['principal'] = $request->user()->name;

        return $export->download($data, $format);
    }

    private function record(Request $request, int $id): RekapKehadiran
    {
        if ($request->user()->role === UserRole::Guru) {
            return $request->user()->rekapKehadiran()->with('user')->findOrFail($id);
        }

        return RekapKehadiran::with('user')->whereHas('user', fn ($query) => $query->whereIn('role', RekapGuru::ROLES))->findOrFail($id);
    }

    public function show(Request $request, int $id, PresensiPdf $reader): View
    {
        $record = $this->record($request, $id);
        $disk = Storage::disk('local');
        $pdfName = null;
        if ($record->file_pdf && $disk->exists($record->file_pdf)) {
            try {
                $pdfName = $reader->read($disk->path($record->file_pdf))['identity']['Nama'] ?? null;
            } catch (ValidationException) {
                $pdfName = null;
            }
        }

        return view('guru.presensi.detail', ['record' => $record, 'summary' => $record->attributesToArray(), 'days' => $record->detail->toArray(), 'principalView' => true, 'pdfName' => $pdfName, 'filters' => $this->filters($request)]);
    }

    public function pdf(Request $request, int $id): StreamedResponse
    {
        $record = $this->record($request, $id);
        $disk = Storage::disk('local');
        abort_unless($record->file_pdf && $disk->exists($record->file_pdf), 404);

        return $disk->response($record->file_pdf, 'presensi.pdf', ['Content-Type' => 'application/pdf', 'Cache-Control' => 'private, no-store', 'X-Content-Type-Options' => 'nosniff']);
    }
}
