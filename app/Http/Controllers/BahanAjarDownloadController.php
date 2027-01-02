<?php

namespace App\Http\Controllers;

use App\Models\BahanAjar;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class BahanAjarDownloadController extends Controller
{
    public function preview(BahanAjar $bahanAjar): StreamedResponse
    {
        Gate::authorize('view', $bahanAjar);

        $path = $bahanAjar->file_url;
        $public = str_starts_with(ltrim($path, '/'), 'storage/');
        $path = $public ? substr(ltrim($path, '/'), 8) : $path;
        abort_if(str_contains($path, '..') || str_contains($path, '\\') || str_starts_with($path, '/') || str_contains($path, ':'), 404);

        foreach ($public ? ['public'] : ['local', 'public'] as $disk) {
            $storage = Storage::disk($disk);
            if (! $storage->fileExists($path)) {
                continue;
            }

            $headers = ['Cache-Control' => 'private, no-store', 'X-Content-Type-Options' => 'nosniff', 'X-Frame-Options' => 'SAMEORIGIN'];
            $mime = match (strtolower(pathinfo($path, PATHINFO_EXTENSION))) {
                'pdf' => 'application/pdf',
                'jpg', 'jpeg' => 'image/jpeg',
                'png' => 'image/png',
                default => abort(404),
            };
            abort_unless($storage->mimeType($path) === $mime, 404);

            return $storage->response($path, null, $headers + ['Content-Type' => $mime]);
        }

        abort(404);
    }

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
