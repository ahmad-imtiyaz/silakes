<?php

namespace App\Models;

use App\Enums\MeasurementOutcome;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Capaian indikator mutu lab yang sudah ditetapkan untuk satu semester (dibekukan untuk laporan).
 */
#[Fillable(['lab_indicator_id', 'academic_term_id', 'numerator', 'denominator', 'result', 'target_value', 'outcome', 'details', 'set_by', 'set_at'])]
class LabIndicatorSnapshot extends Model
{
    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'result' => 'decimal:2',
            'target_value' => 'decimal:2',
            'outcome' => MeasurementOutcome::class,
            'details' => 'array',
            'set_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<LabIndicator, $this>
     */
    public function indicator(): BelongsTo
    {
        return $this->belongsTo(LabIndicator::class, 'lab_indicator_id');
    }

    /**
     * @return BelongsTo<AcademicTerm, $this>
     */
    public function term(): BelongsTo
    {
        return $this->belongsTo(AcademicTerm::class, 'academic_term_id');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function setter(): BelongsTo
    {
        return $this->belongsTo(User::class, 'set_by');
    }
}
