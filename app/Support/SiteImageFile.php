<?php

namespace App\Support;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;

/**
 * Berkas gambar tampilan (AGENT.md §8.4): diperkecil ke lebar maks. 1600px lalu disimpan ulang
 * (sekaligus membuang EXIF) di disk privat "site-images/". Foto menjadi JPEG; ilustrasi
 * berlatar transparan (mis. sambutan, logo) menjadi PNG agar transparansinya tetap.
 * SVG sengaja tidak diterima karena bisa memuat skrip.
 */
final class SiteImageFile
{
    public const MAX_WIDTH = 1600;

    public const FOLDER = 'site-images';

    public const RULES = ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'];

    public static function store(UploadedFile $file, bool $keepTransparency): string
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

        $canvas = imagecreatetruecolor($newWidth, $newHeight);
        if ($keepTransparency) {
            imagealphablending($canvas, false);
            imagesavealpha($canvas, true);
            imagefill($canvas, 0, 0, (int) imagecolorallocatealpha($canvas, 255, 255, 255, 127));
        } else {
            imagefill($canvas, 0, 0, (int) imagecolorallocate($canvas, 255, 255, 255));
        }
        imagecopyresampled($canvas, $source, 0, 0, 0, 0, $newWidth, $newHeight, $width, $height);

        ob_start();
        $keepTransparency ? imagepng($canvas, null, 8) : imagejpeg($canvas, null, 84);
        $bytes = (string) ob_get_clean();

        $path = self::FOLDER.'/'.Str::uuid().($keepTransparency ? '.png' : '.jpg');
        Storage::disk('local')->put($path, $bytes);

        return $path;
    }

    public static function delete(?string $path): void
    {
        if ($path !== null && str_starts_with($path, self::FOLDER.'/')) {
            Storage::disk('local')->delete($path);
        }
    }
}
