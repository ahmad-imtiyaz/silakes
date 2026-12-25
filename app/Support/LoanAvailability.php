<?php

namespace App\Support;

use App\Enums\DamageSeverity;
use App\Enums\LoanStatus;
use App\Models\DamageReport;
use App\Models\InventoryItem;
use App\Models\Loan;
use Carbon\CarbonInterface;
use Illuminate\Support\Collection;

/**
 * Stok alat yang bisa dipinjam pada rentang waktu tertentu:
 * jumlah alat − yang sudah disetujui/sedang dipinjam di waktu itu − unit dengan laporan rusak berat yang belum selesai.
 * Alat yang terlambat dikembalikan tetap dihitung keluar (untuk waktu kapan pun) sampai diterima kembali.
 */
final class LoanAvailability
{
    public static function for(InventoryItem $item, CarbonInterface $startsAt, CarbonInterface $dueAt, ?int $ignoreLoanId = null): int
    {
        return self::forItems(collect([$item]), $startsAt, $dueAt, $ignoreLoanId)[$item->id] ?? 0;
    }

    public static function now(InventoryItem $item): int
    {
        return self::for($item, now(), now()->addMinute());
    }

    /**
     * @param  Collection<int, InventoryItem>  $items
     * @return array<int, int> id alat => unit tersedia
     */
    public static function forItems(Collection $items, CarbonInterface $startsAt, CarbonInterface $dueAt, ?int $ignoreLoanId = null): array
    {
        $ids = $items->pluck('id')->all();
        if ($ids === []) {
            return [];
        }

        $now = now();

        $held = Loan::query()->whereIn('inventory_item_id', $ids)
            ->whereIn('status', LoanStatus::holding())
            ->when($ignoreLoanId !== null, fn ($q) => $q->whereKeyNot($ignoreLoanId))
            ->where('starts_at', '<', $dueAt)
            ->get(['id', 'inventory_item_id', 'quantity', 'status', 'due_at'])
            // Alat yang terlambat belum jelas kapan kembali, jadi dianggap tetap keluar.
            ->filter(fn (Loan $loan) => ($loan->status === LoanStatus::Borrowed && $loan->due_at->lt($now)) || $loan->due_at->gt($startsAt))
            ->groupBy('inventory_item_id')
            ->map(fn (Collection $loans) => (int) $loans->sum('quantity'));

        $broken = DamageReport::query()->open()->whereIn('inventory_item_id', $ids)
            ->where('severity', DamageSeverity::Major)
            ->groupBy('inventory_item_id')
            ->selectRaw('inventory_item_id, sum(quantity) as total')
            ->pluck('total', 'inventory_item_id');

        return $items->mapWithKeys(fn (InventoryItem $item) => [
            $item->id => $item->canBeLent() ? max(0, $item->quantity - ($held[$item->id] ?? 0) - (int) ($broken[$item->id] ?? 0)) : 0,
        ])->all();
    }
}
