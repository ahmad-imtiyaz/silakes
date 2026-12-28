<?php

namespace App\Actions\Simulation\Finance;

use App\Enums\CostSheetStatus;
use App\Enums\SimAbility;
use App\Exceptions\BusinessRuleException;
use App\Models\Simulation\SimCostSheet;
use App\Simulation\Finance\CostSheetCalculator;
use App\Simulation\SimContext;
use Illuminate\Support\Facades\DB;

/**
 * Bagian Keuangan memfinalisasi lembar biaya: baris dan volume dikunci, tarif pembanding
 * (penjamin Umum, berlaku di akhir periode) dibekukan supaya perbandingannya tidak berubah
 * walaupun tarif diganti kemudian.
 */
class FinalizeCostSheet
{
    public function __construct(private SimContext $sim, private CostSheetCalculator $calculator) {}

    public function handle(SimCostSheet $sheet): SimCostSheet
    {
        $this->sim->authorize(SimAbility::ManageCostSheets);
        $this->sim->assertInWorkspace($sheet);

        return DB::transaction(function () use ($sheet): SimCostSheet {
            $sheet = SimCostSheet::query()->with(['lines', 'serviceType', 'costCenter'])->lockForUpdate()->findOrFail($sheet->id);

            if (! $sheet->isDraft()) {
                throw new BusinessRuleException("Lembar biaya {$sheet->sheet_number} sudah final.");
            }

            if ($sheet->lines->isEmpty()) {
                throw new BusinessRuleException('Isi paling sedikit satu baris biaya sebelum finalisasi.');
            }

            if ($sheet->volume === null || $sheet->volume < 1) {
                throw new BusinessRuleException('Isi volume layanan (ambil dari U-01 atau isi manual) sebelum finalisasi.');
            }

            $tariff = $this->calculator->generalTariff($sheet->serviceType, $sheet->period_end);
            if ($tariff === null) {
                throw new BusinessRuleException("Tarif umum {$sheet->serviceType->name} yang berlaku pada akhir periode belum ada.");
            }

            $sheet->update([
                'status' => CostSheetStatus::Final,
                'tariff_amount' => $tariff,
                'finalized_by' => auth()->id(),
                'finalized_at' => now(),
            ]);

            $result = $this->calculator->calculate($sheet->refresh()->load('lines'));
            $this->sim->activity->log('cost_sheet_finalized', "Memfinalisasi lembar biaya {$sheet->sheet_number} {$sheet->serviceType->name}", $sheet, [
                'total' => $result->total(),
                'volume' => $sheet->volume,
                'unit_cost' => $result->unitCost(),
                'tariff' => $tariff,
                'difference' => $result->difference(),
            ]);

            return $sheet;
        });
    }
}
