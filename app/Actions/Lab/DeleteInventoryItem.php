<?php

namespace App\Actions\Lab;

use App\Models\InventoryItem;
use App\Models\User;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

/**
 * Menghapus alat dari daftar inventaris (soft delete, mis. dihapusbukukan). Alasan wajib dan dicatat;
 * kodenya tidak dipakai ulang dan riwayatnya tetap tersimpan.
 */
class DeleteInventoryItem
{
    public function handle(InventoryItem $item, string $reason, User $by): void
    {
        Gate::forUser($by)->authorize('manage', InventoryItem::class);

        $reason = trim($reason);
        if (mb_strlen($reason) < 5) {
            throw ValidationException::withMessages(['reason' => 'Tulis alasan penghapusan (minimal 5 huruf), mis. rusak berat dan dihapusbukukan.']);
        }

        activity('app')->event('inventory_deleted')->causedBy($by)->performedOn($item)
            ->withProperties(['reason' => $reason])
            ->log("Alat dihapus dari inventaris: {$item->code} {$item->name}");

        $item->delete();
    }
}
