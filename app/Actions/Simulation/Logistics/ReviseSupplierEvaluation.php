<?php

namespace App\Actions\Simulation\Logistics;

use App\Enums\SimAbility;
use App\Enums\SupplierEvaluationStatus;
use App\Enums\SupplierRecommendation;
use App\Exceptions\BusinessRuleException;
use App\Models\Simulation\SimSupplierEvaluation;
use App\Simulation\Logistics\SupplierEvaluationSettings;
use App\Simulation\Logistics\SupplierEvaluator;
use App\Simulation\SimContext;
use Illuminate\Support\Facades\DB;

/**
 * Selama draf, Petugas Pengadaan mengisi catatan dan rekomendasi (rekomendasi yang berbeda dari saran
 * kategori wajib beralasan) dan bisa menghitung ulang. Saat diajukan, angka dihitung ulang sekali lagi
 * lalu dibekukan.
 */
class ReviseSupplierEvaluation
{
    public function __construct(private SimContext $sim, private SupplierEvaluator $evaluator) {}

    public function update(SimSupplierEvaluation $evaluation, ?string $recommendation, ?string $reason, ?string $notes): SimSupplierEvaluation
    {
        $this->guard($evaluation);

        return DB::transaction(function () use ($evaluation, $recommendation, $reason, $notes): SimSupplierEvaluation {
            $evaluation = $this->lockedDraft($evaluation);
            $choice = $recommendation === null || $recommendation === '' ? null : (SupplierRecommendation::tryFrom($recommendation)
                ?? throw new BusinessRuleException('Rekomendasi tidak dikenal.'));

            $evaluation->fill([
                'recommendation' => $choice,
                'recommendation_reason' => LogisticsRules::text($reason),
                'notes' => LogisticsRules::text($notes),
            ]);
            $this->assertRecommendation($evaluation, requireChoice: false);
            $evaluation->save();

            $this->sim->activity->log('supplier_evaluation_revised', "Mengubah catatan dan rekomendasi evaluasi {$evaluation->evaluation_number}", $evaluation, [
                'recommendation' => $choice?->value,
            ]);

            return $evaluation;
        });
    }

    public function recalculate(SimSupplierEvaluation $evaluation): SimSupplierEvaluation
    {
        $this->guard($evaluation);

        return DB::transaction(function () use ($evaluation): SimSupplierEvaluation {
            $evaluation = $this->lockedDraft($evaluation);
            $this->refresh($evaluation);
            $evaluation->save();

            $this->sim->activity->log('supplier_evaluation_recalculated', "Menghitung ulang evaluasi {$evaluation->evaluation_number}", $evaluation, [
                'score' => $evaluation->score,
            ]);

            return $evaluation;
        });
    }

    public function submit(SimSupplierEvaluation $evaluation): SimSupplierEvaluation
    {
        $this->guard($evaluation);

        return DB::transaction(function () use ($evaluation): SimSupplierEvaluation {
            $evaluation = $this->lockedDraft($evaluation);
            $this->refresh($evaluation);

            if ($evaluation->score === null) {
                throw new BusinessRuleException('Belum ada transaksi pemasok ini pada periode tersebut, jadi tidak ada nilai yang bisa diajukan. Ubah periode evaluasi.');
            }

            $this->assertRecommendation($evaluation, requireChoice: true);
            $evaluation->fill(['status' => SupplierEvaluationStatus::Submitted, 'submitted_at' => now()])->save();

            $this->sim->activity->log('supplier_evaluation_submitted', "Mengajukan evaluasi pemasok {$evaluation->evaluation_number} untuk disetujui", $evaluation, [
                'score' => $evaluation->score,
                'rating' => $evaluation->rating?->value,
                'recommendation' => $evaluation->recommendation?->value,
            ]);

            return $evaluation;
        });
    }

    /** Hitung ulang kriteria; rekomendasi yang belum diubah petugas ikut saran kategori terbaru. */
    private function refresh(SimSupplierEvaluation $evaluation): void
    {
        $previousSuggestion = $evaluation->rating?->suggestedRecommendation();
        $result = $this->evaluator->evaluate($evaluation->supplier, $evaluation->period_start, $evaluation->period_end, SupplierEvaluationSettings::for($this->sim->workspace()));
        $followsSuggestion = $evaluation->recommendation === null || $evaluation->recommendation === $previousSuggestion;

        $evaluation->fill([
            'criteria' => $result->criteria,
            'score' => $result->score,
            'rating' => $result->rating,
            'calculated_at' => now(),
        ]);

        if ($followsSuggestion) {
            $evaluation->recommendation = $result->rating?->suggestedRecommendation();
            $evaluation->recommendation_reason = null;
        }
    }

    private function assertRecommendation(SimSupplierEvaluation $evaluation, bool $requireChoice): void
    {
        if ($evaluation->recommendation === null) {
            if ($requireChoice) {
                throw new BusinessRuleException('Pilih rekomendasi sebelum mengajukan evaluasi.');
            }

            return;
        }

        $suggested = $evaluation->rating?->suggestedRecommendation();

        if ($suggested !== null && $evaluation->recommendation !== $suggested && $evaluation->recommendation_reason === null) {
            throw new BusinessRuleException("Tulis alasan karena rekomendasi \"{$evaluation->recommendation->label()}\" berbeda dari saran kategori {$evaluation->rating->label()} (\"{$suggested->label()}\").");
        }

        if ($evaluation->recommendation === $suggested) {
            $evaluation->recommendation_reason = null;
        }
    }

    private function lockedDraft(SimSupplierEvaluation $evaluation): SimSupplierEvaluation
    {
        $evaluation = SimSupplierEvaluation::query()->with('supplier')->lockForUpdate()->findOrFail($evaluation->id);

        if ($evaluation->status !== SupplierEvaluationStatus::Draft) {
            throw new BusinessRuleException("Evaluasi {$evaluation->evaluation_number} berstatus {$evaluation->status->label()}, jadi tidak bisa diubah lagi.");
        }

        return $evaluation;
    }

    private function guard(SimSupplierEvaluation $evaluation): void
    {
        $this->sim->authorize(SimAbility::ManageSupplierEvaluations);
        $this->sim->assertInWorkspace($evaluation);
    }
}
