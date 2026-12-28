<?php

namespace App\Actions\Simulation\Logistics;

use App\Enums\StockOpnameStatus;
use App\Exceptions\BusinessRuleException;
use App\Models\Simulation\SimStockOpname;
use App\Simulation\SimContext;
use Illuminate\Support\Facades\DB;

/**
 * Petugas lokasi mengisi hitungan fisik per bets, mengajukan opname untuk disetujui, atau
 * membatalkannya. Setiap selisih wajib diberi alasan (dokumen Bu Arum: "Simpan alasan selisih").
 */
class CountStockOpname
{
    public function __construct(private SimContext $sim) {}

    /**
     * @param  array<int, array{physical_quantity: int|string|null, difference_reason?: ?string}>  $counts  id baris => isian
     */
    public function record(SimStockOpname $opname, array $counts): SimStockOpname
    {
        $this->guard($opname);

        return DB::transaction(function () use ($opname, $counts): SimStockOpname {
            $opname = $this->lockCounting($opname);

            foreach ($opname->lines as $line) {
                if (! array_key_exists($line->id, $counts)) {
                    continue;
                }

                $raw = $counts[$line->id]['physical_quantity'];
                $physical = $raw === null || $raw === '' ? null : (int) $raw;

                if ($physical !== null && ($physical < 0 || $physical > 1_000_000)) {
                    throw new BusinessRuleException("{$line->item->name} bets {$line->batch->batch_number}: hitungan fisik harus antara 0 dan 1.000.000.");
                }

                $line->update([
                    'physical_quantity' => $physical,
                    'difference_reason' => $physical === null || $physical === $line->system_quantity ? null : LogisticsRules::text($counts[$line->id]['difference_reason'] ?? null),
                ]);
            }

            return $opname;
        });
    }

    public function submit(SimStockOpname $opname): SimStockOpname
    {
        $this->guard($opname);

        return DB::transaction(function () use ($opname): SimStockOpname {
            $opname = $this->lockCounting($opname);
            $differences = 0;

            foreach ($opname->lines as $line) {
                $label = "{$line->item->name} bets {$line->batch->batch_number}";

                if ($line->physical_quantity === null) {
                    throw new BusinessRuleException("{$label}: hitungan fisik belum diisi. Isi 0 bila barangnya tidak ada.");
                }

                if ($line->difference() !== 0) {
                    $differences++;

                    if ($line->difference_reason === null) {
                        throw new BusinessRuleException("{$label}: tulis alasan selisih (sistem {$line->system_quantity}, fisik {$line->physical_quantity}).");
                    }
                }
            }

            $opname->update(['status' => StockOpnameStatus::Submitted, 'submitted_at' => now()]);

            $this->sim->activity->log('stock_opname_submitted', "Mengajukan hasil stok opname {$opname->opname_number} di {$opname->location->name}", $opname, [
                'differences' => $differences,
            ]);

            return $opname;
        });
    }

    public function cancel(SimStockOpname $opname, string $reason): SimStockOpname
    {
        $this->guard($opname);
        $reason = LogisticsRules::text($reason);

        if ($reason === null || mb_strlen($reason) < 5) {
            throw new BusinessRuleException('Tulis alasan membatalkan opname (minimal 5 karakter).');
        }

        return DB::transaction(function () use ($opname, $reason): SimStockOpname {
            $opname = SimStockOpname::query()->with('location')->lockForUpdate()->findOrFail($opname->id);

            if (! $opname->status->isOpen()) {
                throw new BusinessRuleException("Opname {$opname->opname_number} berstatus {$opname->status->label()}, jadi tidak bisa dibatalkan.");
            }

            $opname->update(['status' => StockOpnameStatus::Cancelled, 'cancelled_at' => now(), 'cancel_reason' => $reason]);

            $this->sim->activity->log('stock_opname_cancelled', "Membatalkan stok opname {$opname->opname_number} di {$opname->location->name}", $opname, [], $reason);

            return $opname;
        });
    }

    private function guard(SimStockOpname $opname): void
    {
        $this->sim->assertInWorkspace($opname);
        LogisticsRules::authorizeAt($this->sim, $opname->location);
    }

    private function lockCounting(SimStockOpname $opname): SimStockOpname
    {
        $opname = SimStockOpname::query()->with(['lines.item', 'lines.batch', 'location'])->lockForUpdate()->findOrFail($opname->id);

        if ($opname->status !== StockOpnameStatus::Counting) {
            throw new BusinessRuleException("Opname {$opname->opname_number} berstatus {$opname->status->label()}; hitungan hanya bisa diubah saat sedang dihitung.");
        }

        return $opname;
    }
}
