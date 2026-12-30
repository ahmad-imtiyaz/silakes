<?php

namespace App\Models\Simulation;

use App\Enums\MeasurementOutcome;
use App\Enums\MeasurementSource;
use App\Enums\MeasurementStatus;
use App\Enums\TargetOperator;
use App\Models\Concerns\BelongsToWorkspace;
use App\Models\User;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Pengukuran satu indikator mutu untuk satu unit sumber dan satu periode: pembilang (A), penyebut (B),
 * tanda data lengkap, capaian, dan status capaian. Target & faktor disalin dari master saat diisi dan
 * dibekukan saat divalidasi Tim Mutu. Unik per (indikator, unit sumber, periode) = pencegahan duplikasi
 * rekap RS indikator lintas unit.
 *
 * `source_refs` = {numerator: list<string>, denominator: list<string>, label: string} untuk panel Telusuri.
 *
 * @property array{numerator?: list<string>, denominator?: list<string>, label?: string}|null $source_refs
 */
#[Fillable(['sim_workspace_id', 'sim_quality_indicator_id', 'sim_quality_unit_id', 'period_start', 'period_end', 'numerator', 'denominator', 'data_complete', 'source', 'source_refs', 'target_operator', 'target_value', 'factor', 'result', 'outcome', 'status', 'note', 'is_history', 'entered_by', 'entered_sim_role', 'entered_at', 'validated_by', 'validator_sim_role', 'validated_at', 'validation_note', 'unvalidated_reason'])]
class SimQualityMeasurement extends Model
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
            'numerator' => 'decimal:2',
            'denominator' => 'decimal:2',
            'data_complete' => 'boolean',
            'source' => MeasurementSource::class,
            'source_refs' => 'array',
            'target_operator' => TargetOperator::class,
            'target_value' => 'decimal:2',
            'factor' => 'integer',
            'result' => 'decimal:4',
            'outcome' => MeasurementOutcome::class,
            'status' => MeasurementStatus::class,
            'is_history' => 'boolean',
            'entered_at' => 'datetime',
            'validated_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<SimQualityIndicator, $this>
     */
    public function indicator(): BelongsTo
    {
        return $this->belongsTo(SimQualityIndicator::class, 'sim_quality_indicator_id');
    }

    /**
     * @return BelongsTo<SimQualityUnit, $this>
     */
    public function unit(): BelongsTo
    {
        return $this->belongsTo(SimQualityUnit::class, 'sim_quality_unit_id');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function enterer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'entered_by');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function validator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'validated_by');
    }

    public function isValidated(): bool
    {
        return $this->status === MeasurementStatus::Validated;
    }
}
