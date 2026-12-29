<?php

namespace App\Actions\Simulation\Logistics;

use App\Enums\ProcurementPlanStatus;
use App\Enums\SimAbility;
use App\Exceptions\BusinessRuleException;
use App\Models\Simulation\SimItem;
use App\Models\Simulation\SimProcurementPlan;
use App\Simulation\Logistics\ProcurementPlanner;
use App\Simulation\Logistics\ReorderPlanner;
use App\Simulation\SimContext;
use Illuminate\Support\Facades\DB;

/**
 * Selama masih draf, Petugas Pengadaan boleh mengubah jumlah usulan dan perkiraan harga.
 * Jumlah yang berbeda dari hasil rumus wajib diberi alasan. Hitung ulang mengambil angka terbaru
 * sesuai jenis rencana (rencana bulanan: saldo, konsumsi, usulan unit; pemesanan ulang: titik pesan
 * ulang); baris yang sudah diubah dengan alasan tetap dipertahankan.
 */
class ReviseProcurementPlan
{
    public function __construct(private SimContext $sim, private ProcurementPlanner $planner, private ReorderPlanner $reorder) {}

    /**
     * @param  array<int, array{proposed_quantity: int, adjust_reason?: ?string, unit_price?: float|int|string|null}>  $lines  id baris => isian
     */
    public function update(SimProcurementPlan $plan, array $lines, ?string $notes = null): SimProcurementPlan
    {
        $this->guard($plan);

        return DB::transaction(function () use ($plan, $lines, $notes): SimProcurementPlan {
            $plan = SimProcurementPlan::query()->with('lines.item')->lockForUpdate()->findOrFail($plan->id);
            $this->assertDraft($plan);
            $changed = 0;

            foreach ($plan->lines as $line) {
                if (! array_key_exists($line->id, $lines)) {
                    continue;
                }

                $input = $lines[$line->id];
                $quantity = (int) $input['proposed_quantity'];
                $reason = LogisticsRules::text($input['adjust_reason'] ?? null);
                $price = array_key_exists('unit_price', $input) && $input['unit_price'] !== null && $input['unit_price'] !== ''
                    ? round((float) $input['unit_price'], 2)
                    : (float) $line->unit_price;

                if ($quantity < 0 || $quantity > 1_000_000) {
                    throw new BusinessRuleException("{$line->item->name}: jumlah usulan harus antara 0 dan 1.000.000.");
                }

                if ($price < 0) {
                    throw new BusinessRuleException("{$line->item->name}: perkiraan harga tidak boleh negatif.");
                }

                if ($quantity !== $line->calculated_quantity && $reason === null) {
                    throw new BusinessRuleException("{$line->item->name}: tulis alasan karena jumlah usulan ({$quantity}) berbeda dari hasil rumus ({$line->calculated_quantity}).");
                }

                $line->fill([
                    'proposed_quantity' => $quantity,
                    'adjust_reason' => $quantity === $line->calculated_quantity ? null : $reason,
                    'unit_price' => $price,
                ]);

                if ($line->isDirty()) {
                    $changed++;
                    $line->save();
                }
            }

            $plan->update(['notes' => LogisticsRules::text($notes) ?? $plan->notes]);

            $this->sim->activity->log('procurement_plan_revised', "Mengubah rencana kebutuhan {$plan->plan_number}", $plan, [
                'changed_lines' => $changed,
            ]);

            return $plan;
        });
    }

    public function recalculate(SimProcurementPlan $plan): SimProcurementPlan
    {
        $this->guard($plan);

        return DB::transaction(function () use ($plan): SimProcurementPlan {
            $plan = SimProcurementPlan::query()->with('lines.item')->lockForUpdate()->findOrFail($plan->id);
            $this->assertDraft($plan);
            $consumptionMonth = ProcurementPlanner::consumptionMonth();

            foreach ($plan->lines as $line) {
                $figures = $plan->isReorder()
                    ? $this->reorderFigures($line->item, $plan, $line->max_stock)
                    : $this->planner->figures($line->item, $plan->period, $consumptionMonth);
                $keep = $line->adjust_reason !== null && $line->proposed_quantity !== $figures['calculated_quantity'];

                $line->update([
                    ...$figures,
                    'proposed_quantity' => $keep ? $line->proposed_quantity : $figures['calculated_quantity'],
                    'adjust_reason' => $keep ? $line->adjust_reason : null,
                ]);
            }

            $plan->update(['consumption_month' => $consumptionMonth->toDateString(), 'calculated_at' => now()]);

            $this->sim->activity->log('procurement_plan_recalculated', "Menghitung ulang rencana kebutuhan {$plan->plan_number}", $plan);

            return $plan;
        });
    }

    public function submit(SimProcurementPlan $plan): SimProcurementPlan
    {
        $this->guard($plan);

        return DB::transaction(function () use ($plan): SimProcurementPlan {
            $plan = SimProcurementPlan::query()->with('lines')->lockForUpdate()->findOrFail($plan->id);
            $this->assertDraft($plan);

            if ($plan->lines->sum('proposed_quantity') === 0) {
                throw new BusinessRuleException('Semua jumlah usulan masih 0. Isi minimal satu barang sebelum mengajukan rencana.');
            }

            $plan->update(['status' => ProcurementPlanStatus::Submitted, 'submitted_at' => now()]);

            $this->sim->activity->log('procurement_plan_submitted', "Mengajukan rencana kebutuhan {$plan->plan_number} untuk disetujui", $plan, [
                'total' => $plan->total(),
            ]);

            return $plan;
        });
    }

    /**
     * Angka pemesanan ulang terbaru. Bila stok maksimum barang dikosongkan setelah usulan disusun,
     * stok maksimum lama di baris tetap dipakai.
     *
     * @return array<string, int>
     */
    private function reorderFigures(SimItem $item, SimProcurementPlan $plan, ?int $previousMax): array
    {
        if ($item->max_stock === null && $previousMax !== null) {
            $item->max_stock = $previousMax;
        }

        return $this->reorder->figures($item, $plan)?->lineValues()
            ?? throw new BusinessRuleException("{$item->name}: stok maksimum belum diisi, jadi titik pesan ulang tidak bisa dihitung.");
    }

    private function guard(SimProcurementPlan $plan): void
    {
        $this->sim->authorize(SimAbility::ManageProcurement);
        $this->sim->assertInWorkspace($plan);
    }

    private function assertDraft(SimProcurementPlan $plan): void
    {
        if ($plan->status !== ProcurementPlanStatus::Draft) {
            throw new BusinessRuleException("Rencana {$plan->plan_number} berstatus {$plan->status->label()}, jadi tidak bisa diubah lagi.");
        }
    }
}
