<?php

namespace App\Actions\Simulation\Logistics;

use App\Enums\SimAbility;
use App\Enums\SupplierEvaluationStatus;
use App\Exceptions\BusinessRuleException;
use App\Models\Simulation\SimStockLocation;
use App\Models\Simulation\SimSupplier;
use App\Models\Simulation\SimSupplierEvaluation;
use App\Simulation\Logistics\SupplierEvaluationSettings;
use App\Simulation\Logistics\SupplierEvaluator;
use App\Simulation\SimContext;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\DB;

/**
 * Petugas Pengadaan menyusun lembar evaluasi pemasok (`EVP-`) untuk satu periode (Tahap 3, rancangan 18).
 * Kriteria E-1–E-4 langsung dihitung dari transaksi; rekomendasi awal = saran dari kategori.
 * Satu pemasok hanya punya satu evaluasi draf/diajukan pada satu waktu.
 */
class PrepareSupplierEvaluation
{
    public function __construct(private SimContext $sim, private SupplierEvaluator $evaluator) {}

    public function handle(SimSupplier $supplier, CarbonInterface $start, CarbonInterface $end, ?string $notes = null): SimSupplierEvaluation
    {
        $this->sim->authorize(SimAbility::ManageSupplierEvaluations);
        $this->sim->assertInWorkspace($supplier);
        [$start, $end] = self::period($start, $end);

        return DB::transaction(function () use ($supplier, $start, $end, $notes): SimSupplierEvaluation {
            $open = SimSupplierEvaluation::query()
                ->where('sim_supplier_id', $supplier->id)
                ->whereIn('status', [SupplierEvaluationStatus::Draft->value, SupplierEvaluationStatus::Submitted->value])
                ->lockForUpdate()
                ->value('evaluation_number');

            if ($open !== null) {
                throw new BusinessRuleException("{$supplier->name} masih punya evaluasi {$open} yang belum diputuskan. Selesaikan evaluasi itu dulu.");
            }

            $result = $this->evaluator->evaluate($supplier, $start, $end, SupplierEvaluationSettings::for($this->sim->workspace()));
            $evaluation = SimSupplierEvaluation::query()->create([
                'sim_facility_id' => SimStockLocation::query()->orderBy('id')->value('sim_facility_id'),
                'evaluation_number' => $this->sim->numbers->logisticsNumber($this->sim->workspace(), 'EVP'),
                'sim_supplier_id' => $supplier->id,
                'period_start' => $start->toDateString(),
                'period_end' => $end->toDateString(),
                'criteria' => $result->criteria,
                'score' => $result->score,
                'rating' => $result->rating,
                'recommendation' => $result->rating?->suggestedRecommendation(),
                'notes' => LogisticsRules::text($notes),
                'status' => SupplierEvaluationStatus::Draft,
                'calculated_at' => now(),
                'prepared_by' => auth()->id(),
                'preparer_sim_role' => $this->sim->current->role()?->value,
            ]);

            $this->sim->activity->log('supplier_evaluation_prepared', "Menyusun evaluasi pemasok {$evaluation->evaluation_number} untuk {$supplier->name}", $evaluation, [
                'period' => $start->toDateString().' s.d. '.$end->toDateString(),
                'score' => $result->score,
            ]);

            return $evaluation;
        });
    }

    /**
     * Periode evaluasi yang sah: awal ≤ akhir, akhir paling lambat hari ini, paling panjang satu tahun.
     *
     * @return array{CarbonImmutable, CarbonImmutable}
     */
    public static function period(CarbonInterface $start, CarbonInterface $end): array
    {
        $start = CarbonImmutable::instance($start)->startOfDay();
        $end = CarbonImmutable::instance($end)->startOfDay();

        if ($start->gt($end)) {
            throw new BusinessRuleException('Tanggal awal periode harus sebelum atau sama dengan tanggal akhir.');
        }

        if ($end->gt(CarbonImmutable::today())) {
            throw new BusinessRuleException('Periode evaluasi paling lambat berakhir hari ini.');
        }

        if ($start->lt($end->subYear())) {
            throw new BusinessRuleException('Periode evaluasi paling panjang satu tahun.');
        }

        return [$start, $end];
    }
}
