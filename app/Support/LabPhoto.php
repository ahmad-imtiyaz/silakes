<?php

namespace App\Support;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;

/**
 * Foto alat dan foto kerusakan (AGENT.md §8.4): diperkecil ke lebar maks. 1600px, disimpan ulang
 * sebagai JPEG (sekaligus membuang data EXIF seperti lokasi), di disk privat folder "lab/".
 */
final class LabPhoto
{
    public const MAX_WIDTH = 1600;

    public const RULES = ['image', 'mimes:jpg,jpeg,png,webp', 'max:5120'];

    public static function store(UploadedFile $file, string $folder): string
    {
        $source = @imagecreatefromstring((string) file_get_contents($file->getRealPath()));
        if ($source === false) {
            throw new RuntimeException('Berkas gambar tidak bisa dibaca.');
        }

        $width = imagesx($source);
        $height = imagesy($source);
        $scale = min(1, self::MAX_WIDTH / max(1, $width));
        $newWidth = max(1, (int) round($width * $scale));
        $newHeight = max(1, (int) round($height * $scale));

        // Latar putih agar PNG transparan tidak menjadi hitam saat diubah ke JPEG.
        $canvas = imagecreatetruecolor($newWidth, $newHeight);
        imagefill($canvas, 0, 0, (int) imagecolorallocate($canvas, 255, 255, 255));
        imagecopyresampled($canvas, $source, 0, 0, 0, 0, $newWidth, $newHeight, $width, $height);

        ob_start();
        imagejpeg($canvas, null, 82);
        $jpeg = (string) ob_get_clean();

        $path = 'lab/'.trim($folder, '/').'/'.Str::uuid().'.jpg';
        Storage::disk('local')->put($path, $jpeg);

        return $path;
    }

    public static function delete(?string $path): void
    {
        if ($path !== null && str_starts_with($path, 'lab/')) {
            Storage::disk('local')->delete($path);
        }
    }

    public static function url(?string $path): ?string
    {
        return $path !== null && str_starts_with($path, 'lab/') ? route('lab-photo', ['path' => substr($path, 4)]) : null;
    }
}
