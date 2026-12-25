<?php

namespace App\Actions\Admin;

use App\Models\SiteImage;
use App\Models\User;
use App\Support\SiteImageFile;
use App\Support\SiteImages;
use App\Support\SiteImageSlots;
use Illuminate\Support\Facades\Gate;

/**
 * Mengembalikan slot ke gambar bawaan: data unggahan dan berkasnya dihapus.
 */
class ResetSiteImage
{
    public function handle(string $slot, User $by): void
    {
        Gate::forUser($by)->authorize('manage-site-images');

        $image = SiteImage::query()->where('slot', $slot)->first();
        if ($image === null) {
            return;
        }

        $image->delete();
        SiteImageFile::delete($image->path);
        SiteImages::forget();

        activity('app')->event('site_image_reset')->causedBy($by)
            ->withProperties(['slot' => $slot])
            ->log('Gambar tampilan dikembalikan ke bawaan: '.(SiteImageSlots::ALL[$slot]['label'] ?? $slot));
    }
}
