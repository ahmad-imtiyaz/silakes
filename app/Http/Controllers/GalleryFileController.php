<?php

namespace App\Http\Controllers;

use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

/**
 * Menyajikan berkas galeri unggahan Kepala Lab untuk siapa saja (halaman publik). BinaryFileResponse mendukung
 * permintaan sebagian (Range) yang dibutuhkan pemutar video; nama berkas UUID, aman disimpan lama di cache.
 */
class GalleryFileController extends Controller
{
    public function __invoke(string $file): BinaryFileResponse
    {
        $path = 'gallery/'.$file;
        abort_unless(Storage::disk('local')->exists($path), 404);

        return response()->file(Storage::disk('local')->path($path), [
            'Cache-Control' => 'public, max-age=31536000, immutable',
        ]);
    }
}
