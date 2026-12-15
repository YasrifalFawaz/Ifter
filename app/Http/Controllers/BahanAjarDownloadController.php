<?php

namespace App\Http\Controllers;

use App\Models\BahanAjar;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class BahanAjarDownloadController extends Controller
{
    /**
     * Download a teaching material file if authorized by BahanAjarPolicy.
     */
    public function __invoke(BahanAjar $bahanAjar): StreamedResponse
    {
        Gate::authorize('view', $bahanAjar);

        if (! Storage::disk('local')->exists($bahanAjar->file_url)) {
            abort(404, 'File bahan ajar tidak ditemukan.');
        }

        $extension = pathinfo($bahanAjar->file_url, PATHINFO_EXTENSION);
        $filename = str($bahanAjar->judul)->slug()->append($extension ? ".{$extension}" : '')->value();

        return Storage::disk('local')->download($bahanAjar->file_url, $filename);
    }
}
