<?php

namespace App\Actions\Admin;

use App\Models\GalleryItem;
use App\Models\User;
use App\Support\GalleryFiles;
use Illuminate\Support\Facades\Gate;

/**
 * Menghapus satu isi galeri. Berkas unggahan ikut dihapus; berkas bawaan di public/ tetap ada (cukup barisnya).
 */
class DeleteGalleryItem
{
    public function handle(GalleryItem $item, User $by): void
    {
        Gate::forUser($by)->authorize('manage-site-images');

        if ($item->source === GalleryItem::UPLOADED) {
            GalleryFiles::delete($item->path);
            GalleryFiles::delete($item->thumb_path);
        }
        GalleryFiles::delete($item->poster_path);

        activity('app')->event('gallery_item_deleted')->causedBy($by)->log("Galeri: menghapus \"{$item->title}\"");
        $item->delete();
    }
}
