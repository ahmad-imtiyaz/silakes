<?php

namespace App\Http\Controllers;

use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Menyajikan gambar tampilan unggahan Kepala Lab (site_images) untuk siapa saja, termasuk halaman publik.
 * Nama berkas memakai UUID, jadi aman disimpan lama di cache peramban.
 */
class SiteImageController extends Controller
{
    public function __invoke(string $file): StreamedResponse
    {
        $path = 'site-images/'.$file;
        abort_unless(Storage::disk('local')->exists($path), 404);

        return Storage::disk('local')->response($path, $file, [
            'Cache-Control' => 'public, max-age=31536000, immutable',
        ]);
    }
}
