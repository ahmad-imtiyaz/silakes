<?php

namespace App\Support;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;

/**
 * Berkas galeri unggahan Kepala Lab (Langkah 25b), di disk privat "gallery/". Foto diperkecil ke sisi terpanjang
 * 1400px + versi kecil 640px (EXIF ikut terbuang); video MP4 disimpan apa adanya, sampulnya opsional.
 */
final class GalleryFiles
{
    public const FOLDER = 'gallery';

    public const PHOTO_RULES = ['image', 'mimes:jpg,jpeg,png,webp', 'max:8192'];

    public const VIDEO_RULES = ['file', 'mimetypes:video/mp4', 'max:20480'];

    /** Batas unggahan sementara Livewire (KB) = berkas terbesar yang boleh diunggah (video galeri). */
    public const MAX_UPLOAD_KB = 20480;

    /**
     * @return array{path: string, thumb_path: string}
     */
    public static function storePhoto(UploadedFile $file): array
    {
        $source = @imagecreatefromstring((string) file_get_contents($file->getRealPath()));
        if ($source === false) {
            throw new RuntimeException('Berkas foto tidak bisa dibaca.');
        }

        $id = (string) Str::uuid();
        $result = [
            'path' => self::saveJpeg($source, 1400, "{$id}.jpg", 82),
            'thumb_path' => self::saveJpeg($source, 640, "{$id}-kecil.jpg", 76),
        ];
        imagedestroy($source);

        return $result;
    }

    public static function storePoster(UploadedFile $file): string
    {
        $source = @imagecreatefromstring((string) file_get_contents($file->getRealPath()));
        if ($source === false) {
            throw new RuntimeException('Berkas sampul tidak bisa dibaca.');
        }

        $path = self::saveJpeg($source, 960, Str::uuid().'-sampul.jpg', 80);
        imagedestroy($source);

        return $path;
    }

    public static function storeVideo(UploadedFile $file): string
    {
        $path = self::FOLDER.'/'.Str::uuid().'.mp4';
        Storage::disk('local')->put($path, (string) file_get_contents($file->getRealPath()));

        return $path;
    }

    public static function delete(?string $path): void
    {
        if ($path !== null && str_starts_with($path, self::FOLDER.'/')) {
            Storage::disk('local')->delete($path);
        }
    }

    private static function saveJpeg(\GdImage $source, int $maxSide, string $name, int $quality): string
    {
        $width = imagesx($source);
        $height = imagesy($source);
        $scale = min(1, $maxSide / max(1, $width, $height));
        $newWidth = max(1, (int) round($width * $scale));
        $newHeight = max(1, (int) round($height * $scale));

        $canvas = imagecreatetruecolor($newWidth, $newHeight);
        imagefill($canvas, 0, 0, (int) imagecolorallocate($canvas, 255, 255, 255));
        imagecopyresampled($canvas, $source, 0, 0, 0, 0, $newWidth, $newHeight, $width, $height);
        imageinterlace($canvas, true);

        ob_start();
        imagejpeg($canvas, null, $quality);
        $bytes = (string) ob_get_clean();
        imagedestroy($canvas);

        $path = self::FOLDER.'/'.$name;
        Storage::disk('local')->put($path, $bytes);

        return $path;
    }
}
