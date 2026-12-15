<?php

namespace App\Http\Controllers\Kepsek;

use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Models\BahanAjar;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class DokumenGuruController extends Controller
{
    public function index(Request $request): View
    {
        $selectedGuruId = $request->integer('guru_id') ?: null;
        $records = BahanAjar::query()->with('guru')
            ->when($selectedGuruId, fn ($query, $id) => $query->where('guru_id', $id))
            ->latest()->latest('id')->paginate(15)->withQueryString();
        $teachers = User::where('role', UserRole::Guru)->orderBy('name')->get(['id', 'name']);

        return view('kepsek.dokumen-guru.index', compact('records', 'teachers', 'selectedGuruId'));
    }

    public function download(BahanAjar $bahanAjar): RedirectResponse|StreamedResponse
    {
        $path = $bahanAjar->file_url;
        if (filter_var($path, FILTER_VALIDATE_URL) && in_array(parse_url($path, PHP_URL_SCHEME), ['https', 'http'], true)) {
            return redirect()->away($path);
        }

        $public = str_starts_with(ltrim($path, '/'), 'storage/');
        $path = $public ? substr(ltrim($path, '/'), 8) : $path;
        abort_if(str_contains($path, '..') || str_contains($path, '\\') || str_starts_with($path, '/'), 404);

        foreach ($public ? ['public'] : ['local', 'public'] as $disk) {
            if (Storage::disk($disk)->fileExists($path)) {
                return Storage::disk($disk)->download($path);
            }
        }

        return back()->with('document_error', 'Berkas tidak ditemukan di penyimpanan.');
    }
}
