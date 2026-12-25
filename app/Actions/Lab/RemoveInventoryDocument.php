<?php

namespace App\Actions\Lab;

use App\Models\InventoryDocument;
use App\Models\InventoryItem;
use App\Models\User;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

/**
 * Menghapus dokumen pengadaan yang salah unggah. Wajib beralasan; tercatat di riwayat alat.
 */
class RemoveInventoryDocument
{
    public function handle(InventoryDocument $document, string $reason, User $by): void
    {
        Gate::forUser($by)->authorize('manage', InventoryItem::class);

        $reason = trim($reason);
        if (mb_strlen($reason) < 5) {
            throw ValidationException::withMessages(['documentReason' => 'Tulis alasan menghapus dokumen (minimal 5 karakter).']);
        }

        $item = $document->item;
        Storage::disk(AddInventoryDocument::DISK)->delete($document->path);
        $document->delete();

        activity('app')->event('inventory_document_removed')->causedBy($by)->performedOn($item)
            ->withProperties(['type' => $document->type->value, 'file' => $document->original_name, 'reason' => $reason])
            ->log("{$document->type->shortLabel()} \"{$document->title}\" dihapus dari alat {$item->code}: {$reason}");
    }
}
