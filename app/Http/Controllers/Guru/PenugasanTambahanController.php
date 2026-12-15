<?php

namespace App\Http\Controllers\Guru;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\PenugasanKegiatan;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class PenugasanTambahanController extends Controller
{
    /**
     * Display additional assignments given to the authenticated teacher.
     */
    public function index(Request $request): View
    {
        $assignments = $request->user()
            ->penugasanDiterima()
            ->with('pemberi')
            ->where('jenis', 'Penugasan Tambahan')
            ->latest('id')
            ->get();

        return view('guru.penugasan-tambahan.index', [
            'assignments' => $assignments,
        ]);
    }

    /**
     * Upload activity proof/report for an additional assignment.
     */
    public function submitBukti(Request $request, PenugasanKegiatan $penugasan): RedirectResponse
    {
        Gate::authorize('submitBukti', $penugasan);

        if ($penugasan->feedback_kepsek !== null) {
            return redirect()
                ->route('guru.penugasan-tambahan.index')
                ->with('error', 'Bukti tidak dapat diubah karena Kepala Sekolah sudah memberikan feedback.');
        }

        $request->validate(
            [
                'file' => ['required', 'file', 'mimes:pdf,jpg,jpeg,png,doc,docx', 'max:5120'],
            ],
            [
                'file.required' => 'File bukti pelaksanaan wajib diunggah.',
                'file.mimes' => 'Format file harus PDF, JPG, JPEG, PNG, DOC, atau DOCX.',
                'file.max' => 'Ukuran file maksimal 5 MB.',
            ],
        );

        if ($penugasan->bukti_url && Storage::disk('local')->exists($penugasan->bukti_url)) {
            Storage::disk('local')->delete($penugasan->bukti_url);
        }

        $path = Storage::disk('local')->putFile('penugasan-bukti', $request->file('file'));

        $penugasan->update([
            'bukti_url' => $path,
        ]);

        AuditLog::record(
            action: 'penugasan.bukti_uploaded',
            auditable: $penugasan,
            newValues: [
                'jenis' => $penugasan->jenis,
            ],
        );

        return redirect()
            ->route('guru.penugasan-tambahan.index')
            ->with('status', 'Bukti pelaksanaan penugasan berhasil diunggah.');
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
