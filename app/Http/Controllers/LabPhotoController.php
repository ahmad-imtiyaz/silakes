<?php

namespace App\Http\Controllers;

use App\Models\DamageReport;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Menampilkan foto alat/kerusakan dari disk privat untuk pengguna yang sudah masuk.
 * Hanya berkas di dalam folder "lab/" yang bisa dibuka. Foto kerusakan hanya untuk pelapornya,
 * laboran, dan Kepala Lab; foto alat untuk semua pengguna (sama dengan kartu alat).
 */
class LabPhotoController extends Controller
{
    public function __invoke(Request $request, string $path): StreamedResponse
    {
        abort_if(str_contains($path, '..'), 404);

        $full = 'lab/'.$path;
        if (str_starts_with($path, 'kerusakan/')) {
            abort_unless(Gate::allows('viewAny', DamageReport::class)
                || DamageReport::query()->where('photo_path', $full)->where('reporter_id', $request->user()?->id)->exists(), 403);
        }
        abort_unless(Storage::disk('local')->exists($full), 404);

        return Storage::disk('local')->response($full, null, [
            'Content-Type' => 'image/jpeg',
            'Cache-Control' => 'private, max-age=86400',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }
}
