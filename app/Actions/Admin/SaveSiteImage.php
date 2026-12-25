<?php

namespace App\Actions\Admin;

use App\Models\SiteImage;
use App\Models\User;
use App\Support\SiteImageFile;
use App\Support\SiteImages;
use App\Support\SiteImageSlots;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Validator;

/**
 * Kepala Lab mengganti gambar sebuah slot (/admin/tampilan), atau hanya memperbarui teks alt-nya.
 * Berkas lama dihapus setelah berkas baru tersimpan.
 */
class SaveSiteImage
{
    public function handle(string $slot, ?UploadedFile $file, string $altText, User $by): SiteImage
    {
        Gate::forUser($by)->authorize('manage-site-images');

        $existing = SiteImage::query()->where('slot', $slot)->first();

        Validator::make(
            ['slot' => $slot, 'file' => $file, 'altText' => trim($altText)],
            [
                'slot' => ['required', 'string', fn ($attribute, $value, $fail) => SiteImageSlots::exists($value) ? null : $fail('Slot gambar tidak dikenal.')],
                'file' => $existing === null ? SiteImageFile::RULES : ['nullable', ...array_slice(SiteImageFile::RULES, 1)],
                'altText' => ['required', 'string', 'min:5', 'max:150'],
            ],
            [
                'file.required' => 'Pilih berkas gambar terlebih dahulu.',
                'file.mimes' => 'Gambar harus berformat JPG, PNG, atau WebP.',
                'file.max' => 'Ukuran gambar paling besar 5 MB.',
                'altText.required' => 'Tulis keterangan gambar untuk pembaca layar.',
                'altText.min' => 'Keterangan gambar minimal 5 karakter.',
            ],
            ['file' => 'gambar', 'altText' => 'keterangan gambar'],
        )->validate();

        $label = SiteImageSlots::ALL[$slot]['label'];
        $path = $existing?->path;

        if ($file !== null) {
            $path = SiteImageFile::store($file, keepTransparency: ! SiteImageSlots::ALL[$slot]['photo']);
        }

        $image = SiteImage::query()->updateOrCreate(['slot' => $slot], [
            'path' => $path,
            'alt_text' => trim($altText),
            'updated_by' => $by->id,
        ]);

        if ($file !== null && $existing !== null && $existing->path !== $path) {
            SiteImageFile::delete($existing->path);
        }

        SiteImages::forget();

        activity('app')->event('site_image_updated')->causedBy($by)->performedOn($image)
            ->withProperties(['slot' => $slot])
            ->log($file !== null ? "Gambar tampilan diganti: {$label}" : "Keterangan gambar diperbarui: {$label}");

        return $image;
    }
}
