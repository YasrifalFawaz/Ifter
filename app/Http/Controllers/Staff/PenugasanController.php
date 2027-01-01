<?php

namespace App\Http\Controllers\Staff;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\PenugasanKegiatan;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class PenugasanController extends Controller
{
    /**
     * Display assignments given by Kepala Sekolah to the authenticated staff member,
     * including their uploaded proof and Kepala Sekolah feedback.
     */
    public function index(Request $request): View
    {
        $assignments = $request->user()
            ->penugasanDiterima()
            ->with('pemberi')
            ->latest('id')
            ->get();

        return view('staff.penugasan.index', [
            'assignments' => $assignments,
        ]);
    }

    /**
     * Upload or replace activity proof for an assignment before feedback is given.
     */
    public function submitBukti(Request $request, PenugasanKegiatan $penugasan): RedirectResponse
    {
        Gate::authorize('submitBukti', $penugasan);

        if ($penugasan->feedback_kepsek !== null) {
            return redirect()
                ->route('staff.penugasan.index')
                ->with('error', 'Bukti tidak dapat diubah karena Kepala Sekolah sudah memberikan feedback.');
        }

        $request->validate(
            [
                'file' => ['required', 'file', 'mimes:pdf,jpg,jpeg,png,doc,docx', 'max:5120'],
            ],
            [
                'file.required' => 'File bukti kegiatan wajib diunggah.',
                'file.mimes' => 'Format file harus PDF, JPG, JPEG, PNG, DOC, atau DOCX.',
                'file.max' => 'Ukuran file maksimal 5 MB.',
            ],
        );

        $previousPath = $penugasan->bukti_url;
        $path = Storage::disk('local')->putFile('penugasan-bukti', $request->file('file'));

        if ($path === false) {
            return to_route('staff.penugasan.index')->with('error', 'Bukti gagal disimpan. Silakan coba lagi.');
        }

        $penugasan->update([
            'bukti_url' => $path,
        ]);

        if ($previousPath) {
            Storage::disk('local')->delete($previousPath);
        }

        AuditLog::record(
            action: 'penugasan.bukti_uploaded',
            auditable: $penugasan,
            newValues: [
                'jenis' => $penugasan->jenis,
            ],
        );

        return redirect()
            ->route('staff.penugasan.index')
            ->with('status', 'Bukti pelaksanaan tugas berhasil diunggah.');
    }

    /**
     * Download the uploaded assignment proof if authorized.
     */
    public function downloadBukti(PenugasanKegiatan $penugasan): StreamedResponse
    {
        Gate::authorize('view', $penugasan);

        if (! $penugasan->bukti_url || ! Storage::disk('local')->exists($penugasan->bukti_url)) {
            abort(404, 'File bukti penugasan tidak ditemukan.');
        }

        $extension = pathinfo($penugasan->bukti_url, PATHINFO_EXTENSION);
        $filename = "bukti-penugasan-{$penugasan->id}".($extension ? ".{$extension}" : '');

        return Storage::disk('local')->download($penugasan->bukti_url, $filename);
    }
}
