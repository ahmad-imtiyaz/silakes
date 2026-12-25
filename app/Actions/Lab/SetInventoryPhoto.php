<?php

namespace App\Actions\Lab;

use App\Models\InventoryItem;
use App\Models\User;
use App\Support\LabPhoto;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Gate;

/**
 * Mengganti atau menghapus foto alat. Foto lama dihapus dari penyimpanan.
 */
class SetInventoryPhoto
{
    public function handle(InventoryItem $item, ?UploadedFile $photo, User $by): InventoryItem
    {
        Gate::forUser($by)->authorize('manage', InventoryItem::class);

        $old = $item->photo_path;
        $item->update(['photo_path' => $photo !== null ? LabPhoto::store($photo, 'inventaris') : null]);
        LabPhoto::delete($old);

        activity('app')->event('inventory_photo')->causedBy($by)->performedOn($item)
            ->log($photo !== null ? "Foto alat {$item->code} diperbarui" : "Foto alat {$item->code} dihapus");

        return $item;
    }
}
