<?php

namespace App\Simulation\Logistics;

use App\Models\Simulation\SimAsset;
use App\Models\Simulation\SimItem;
use App\Models\Simulation\SimStockBatch;

/**
 * Membaca kode batang U-05C di ruang simulasi aktif (Tahap 3, rancangan 18):
 *  - kode barang, mis. `BHP-001`;
 *  - kode bets = kode barang/nomor bets, mis. `BHP-001/KSA-2702B`;
 *  - nomor aset, mis. `AST-0004` (dibaca terpisah lewat `resolveAsset`, karena aset bukan barang persediaan
 *    dan tidak dikenali di penerimaan, pemakaian, maupun opname).
 * Kode dari ruang lain tidak dikenali karena semua kueri dibatasi workspace.
 */
class BarcodeResolver
{
    public const SEPARATOR = '/';

    /** Kode bets untuk label. */
    public static function batchCode(string $itemCode, string $batchNumber): string
    {
        return $itemCode.self::SEPARATOR.$batchNumber;
    }

    /** Isian pemindai yang dirapikan: tanpa spasi/karakter kendali di ujung, huruf besar. */
    public static function normalize(string $code): string
    {
        return mb_strtoupper(trim((string) preg_replace('/[\x00-\x1F\x7F]/u', '', $code)));
    }

    /** Aset dengan nomor itu di ruang aktif (termasuk yang sudah dihapus, agar riwayatnya bisa dilihat). */
    public function resolveAsset(string $code): ?SimAsset
    {
        $code = self::normalize($code);

        return $code === '' || mb_strlen($code) > 30 ? null : SimAsset::query()->where('asset_number', $code)->first();
    }

    public function resolve(string $code): ?BarcodeMatch
    {
        $code = self::normalize($code);

        if ($code === '' || mb_strlen($code) > 80) {
            return null;
        }

        if (str_contains($code, self::SEPARATOR)) {
            [$itemCode, $batchNumber] = explode(self::SEPARATOR, $code, 2);
            $item = SimItem::query()->where('code', $itemCode)->first();

            if ($item === null || $batchNumber === '') {
                return null;
            }

            $batches = SimStockBatch::query()
                ->with('location')
                ->where('sim_item_id', $item->id)
                ->where('batch_number', $batchNumber)
                ->orderBy('sim_stock_location_id')
                ->get();

            return $batches->isEmpty() ? null : new BarcodeMatch(BarcodeMatch::BATCH, $code, $item, $batchNumber, $batches);
        }

        $item = SimItem::query()->where('code', $code)->first();

        return $item === null ? null : new BarcodeMatch(BarcodeMatch::ITEM, $code, $item);
    }
}
