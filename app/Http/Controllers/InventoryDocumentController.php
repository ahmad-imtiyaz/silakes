<?php

namespace App\Http\Controllers;

use App\Actions\Lab\AddInventoryDocument;
use App\Models\InventoryDocument;
use App\Models\InventoryItem;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Membuka dokumen pengadaan alat: hanya laboran dan Kepala Lab (yang boleh melihat daftar inventaris).
 */
class InventoryDocumentController extends Controller
{
    public function __invoke(InventoryDocument $document): StreamedResponse
    {
        Gate::authorize('viewAny', InventoryItem::class);

        $disk = Storage::disk(AddInventoryDocument::DISK);
        abort_unless($disk->exists($document->path), 404);

        // PDF/gambar dibuka di tab peramban; nama berkas asli dipakai saat disimpan.
        return $disk->response($document->path, $document->original_name, [
            'Content-Type' => $document->mime,
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }
}
