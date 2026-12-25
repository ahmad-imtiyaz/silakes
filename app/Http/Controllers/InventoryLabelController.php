<?php

namespace App\Http\Controllers;

use App\Models\InventoryItem;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

/**
 * Halaman cetak label QR inventaris (A4, 3 kolom). Saringannya sama dengan daftar inventaris.
 */
class InventoryLabelController extends Controller
{
    public const LIMIT = 300;

    public function __invoke(Request $request): View
    {
        Gate::authorize('viewAny', InventoryItem::class);

        $search = trim((string) $request->query('cari', ''));
        $items = InventoryItem::query()->with(['unit', 'room'])
            ->when($request->filled('alat'), fn ($q) => $q->whereKey((int) $request->query('alat')))
            ->when($search !== '', fn ($q) => $q->where(fn ($w) => $w->where('name', 'like', "%{$search}%")->orWhere('code', 'like', "%{$search}%")->orWhere('brand', 'like', "%{$search}%")))
            ->when($request->filled('unit'), fn ($q) => $q->where('unit_id', (int) $request->query('unit')))
            ->when($request->filled('ruang'), fn ($q) => $q->where('room_id', (int) $request->query('ruang')))
            ->when($request->filled('kondisi'), fn ($q) => $q->where('condition', (string) $request->query('kondisi')))
            ->orderBy('code')->limit(self::LIMIT)->get();

        return view('lab.inventory-labels', ['items' => $items]);
    }
}
