<?php

namespace App\Models\Simulation;

use App\Enums\SupplierEvaluationStatus;
use App\Enums\SupplierRating;
use App\Enums\SupplierRecommendation;
use App\Models\Concerns\BelongsToWorkspace;
use App\Models\User;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Lembar evaluasi pemasok U-05C (Tahap 3, rancangan 18): empat kriteria dihitung dari pesanan,
 * penerimaan, dan tagihan pemasok (E-1–E-4), nilai berbobot, kategori, dan rekomendasi.
 * Angka dihitung ulang selama draf dan dibekukan saat diajukan.
 *
 * `criteria` = daftar kriteria: key, label, numerator, denominator, percent (null = tanpa data),
 * weight, included, unit, sources (nomor dokumen asal angka).
 */
#[Fillable(['sim_workspace_id', 'sim_facility_id', 'evaluation_number', 'sim_supplier_id', 'period_start', 'period_end', 'criteria', 'score', 'rating', 'recommendation', 'recommendation_reason', 'notes', 'status', 'calculated_at', 'prepared_by', 'preparer_sim_role', 'submitted_at', 'decided_at', 'decided_by', 'decision_note'])]
class SimSupplierEvaluation extends Model
{
    use BelongsToWorkspace;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'period_start' => 'date',
            'period_end' => 'date',
            'criteria' => 'array',
            'score' => 'decimal:2',
            'rating' => SupplierRating::class,
            'recommendation' => SupplierRecommendation::class,
            'status' => SupplierEvaluationStatus::class,
            'calculated_at' => 'datetime',
            'submitted_at' => 'datetime',
            'decided_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<SimSupplier, $this>
     */
    public function supplier(): BelongsTo
    {
        return $this->belongsTo(SimSupplier::class, 'sim_supplier_id')->withTrashed();
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function preparer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'prepared_by');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function decider(): BelongsTo
    {
        return $this->belongsTo(User::class, 'decided_by');
    }
}
