<?php

namespace App\Simulation\Logistics;

use App\Models\Simulation\SimAsset;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;

/**
 * Penyusutan garis lurus aset U-05C (rancangan 18 bagian E):
 * per bulan = (harga perolehan − nilai sisa) ÷ umur manfaat (bulan), mulai bulan berikutnya setelah bulan
 * perolehan, dihitung penuh per bulan. Berhenti saat nilai buku = nilai sisa (bulan terakhir umur manfaat
 * menyerap selisih pembulatan) atau sesudah bulan penghapusan (bulan penghapusan masih disusutkan).
 */
final class DepreciationSchedule
{
    public static function depreciable(SimAsset $asset): float
    {
        return max(0.0, round((float) $asset->acquisition_cost - (float) $asset->residual_value, 2));
    }

    public static function monthly(SimAsset $asset): float
    {
        return round(self::depreciable($asset) / max(1, (int) $asset->useful_life_months), 2);
    }

    /** Bulan ke-berapa sejak perolehan (1 = bulan setelah bulan perolehan; 0 atau kurang = belum disusutkan). */
    public static function monthNumber(SimAsset $asset, CarbonInterface $month): int
    {
        return ($month->year * 12 + $month->month) - ($asset->acquired_on->year * 12 + $asset->acquired_on->month);
    }

    /** Bulan ke-berapa penyusutan terakhir: akhir umur manfaat, atau bulan penghapusan bila lebih dulu. */
    public static function lastMonthNumber(SimAsset $asset): int
    {
        $life = max(1, (int) $asset->useful_life_months);

        return $asset->disposed_on === null ? $life : min($life, self::monthNumber($asset, $asset->disposed_on));
    }

    /** Akumulasi penyusutan sampai akhir bulan itu. */
    public static function accumulatedThrough(SimAsset $asset, CarbonInterface $month): float
    {
        $number = min(self::monthNumber($asset, $month), self::lastMonthNumber($asset));

        if ($number <= 0) {
            return 0.0;
        }

        return $number >= (int) $asset->useful_life_months
            ? self::depreciable($asset)
            : min(self::depreciable($asset), round(self::monthly($asset) * $number, 2));
    }

    /** Penyusutan satu bulan (0 bila belum mulai, sudah habis, atau sesudah bulan penghapusan). */
    public static function amountFor(SimAsset $asset, CarbonInterface $month): float
    {
        $month = CarbonImmutable::instance($month)->startOfMonth();

        return round(self::accumulatedThrough($asset, $month) - self::accumulatedThrough($asset, $month->subMonth()), 2);
    }

    /** Nilai buku sesudah penyusutan bulan-bulan yang sudah lewat per tanggal itu (bawaan hari ini). */
    public static function bookValue(SimAsset $asset, ?CarbonInterface $asOf = null): float
    {
        $lastMonth = CarbonImmutable::instance($asOf ?? now())->startOfMonth()->subMonth();

        return round((float) $asset->acquisition_cost - self::accumulatedThrough($asset, $lastMonth), 2);
    }

    /** Nilai buku sampai akhir bulan itu (dipakai saat penghapusan disetujui: bulan penghapusan ikut disusutkan). */
    public static function bookValueAfter(SimAsset $asset, CarbonInterface $month): float
    {
        return round((float) $asset->acquisition_cost - self::accumulatedThrough($asset, $month), 2);
    }
}
