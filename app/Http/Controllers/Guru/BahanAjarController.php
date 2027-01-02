<?php

namespace App\Http\Controllers\Guru;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\BahanAjar;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class BahanAjarController extends Controller
{
    /**
     * Display the authenticated teacher's uploaded teaching materials.
     */
    public function index(Request $request): View
    {
        Gate::authorize('create', BahanAjar::class);

        $materials = $request->user()
            ->bahanAjar()
            ->latest('id')
            ->get();

        return view('guru.bahan-ajar.index', [
            'materials' => $materials,
        ]);
    }

    /**
     * Store a newly uploaded teaching material for the authenticated teacher.
     */
    public function store(Request $request): RedirectResponse
    {
        Gate::authorize('create', BahanAjar::class);

        $validated = $request->validate(
            [
                'judul' => ['required', 'string', 'max:255'],
                'semester' => ['required', 'in:Ganjil,Genap'],
                'tahun_ajaran' => ['required', 'string', 'max:20'],
                'file' => ['required', 'file', 'mimes:pdf,jpg,jpeg,png,doc,docx,ppt,pptx', 'max:5120'],
            ],
            [
                'judul.required' => 'Judul bahan ajar wajib diisi.',
                'judul.max' => 'Judul bahan ajar maksimal 255 karakter.',
                'semester.required' => 'Semester wajib dipilih.',
                'semester.in' => 'Semester harus Ganjil atau Genap.',
                'tahun_ajaran.required' => 'Tahun ajaran wajib diisi.',
                'file.required' => 'File bahan ajar wajib diunggah.',
                'file.mimes' => 'Format berkas harus PDF, JPG, JPEG, PNG, DOC, DOCX, PPT, atau PPTX.',
                'file.max' => 'Ukuran file maksimal 5 MB.',
            ],
        );

        $path = Storage::disk('local')->putFile('bahan-ajar', $request->file('file'));

        $material = $request->user()->bahanAjar()->create([
            'judul' => $validated['judul'],
            'file_url' => $path,
            'semester' => $validated['semester'],
            'tahun_ajaran' => $validated['tahun_ajaran'],
        ]);

        AuditLog::record(
            action: 'bahan_ajar.uploaded',
            auditable: $material,
            newValues: [
                'judul' => $material->judul,
                'semester' => $material->semester,
                'tahun_ajaran' => $material->tahun_ajaran,
            ],
        );

        return redirect()
            ->route('guru.bahan-ajar.index')
            ->with('status', 'Bahan ajar berhasil diunggah dan terhubung ke Dokumen Guru.');
    }

    /**
     * Delete an unreviewed teaching material owned by the authenticated teacher.
     */
    public function destroy(BahanAjar $bahanAjar): RedirectResponse
    {
        Gate::authorize('delete', $bahanAjar);

        AuditLog::record(
            action: 'bahan_ajar.deleted',
            auditable: $bahanAjar,
            oldValues: [
                'judul' => $bahanAjar->judul,
                'semester' => $bahanAjar->semester,
                'tahun_ajaran' => $bahanAjar->tahun_ajaran,
            ],
        );

        if ($bahanAjar->file_url && Storage::disk('local')->exists($bahanAjar->file_url)) {
            Storage::disk('local')->delete($bahanAjar->file_url);
        }

        $bahanAjar->delete();

        return redirect()
            ->route('guru.bahan-ajar.index')
            ->with('status', 'Bahan ajar berhasil dihapus.');
    }
}
