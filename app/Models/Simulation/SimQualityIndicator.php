<?php

namespace App\Models\Simulation;

use App\Enums\QualityCategory;
use App\Enums\QualityPeriodType;
use App\Enums\TargetOperator;
use App\Models\Concerns\BelongsToWorkspace;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Satu baris master/kamus indikator mutu (14 kolom master Bu Arum) + penanggung jawab, status aktif,
 * dan kunci sumber data aplikasi (indikator otomatis). Capaian per unit dan periode disimpan terpisah
 * di SimQualityMeasurement.
 */
#[Fillable(['sim_workspace_id', 'sim_quality_unit_id', 'code', 'name', 'category', 'target_operator', 'target_value', 'unit_label', 'factor', 'period_type', 'numerator_definition', 'denominator_definition', 'formula_text', 'data_source', 'definition', 'target_reference', 'auto_source', 'pic_employee_id', 'is_active', 'position'])]
class SimQualityIndicator extends Model
{
    use BelongsToWorkspace;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'category' => QualityCategory::class,
            'target_operator' => TargetOperator::class,
            'target_value' => 'decimal:2',
            'factor' => 'integer',
            'period_type' => QualityPeriodType::class,
            'is_active' => 'boolean',
        ];
    }

    /**
     * @return BelongsTo<SimQualityUnit, $this>
     */
    public function unit(): BelongsTo
    {
        return $this->belongsTo(SimQualityUnit::class, 'sim_quality_unit_id');
    }

    /**
     * @return BelongsTo<SimEmployee, $this>
     */
    public function pic(): BelongsTo
    {
        return $this->belongsTo(SimEmployee::class, 'pic_employee_id');
    }

    /**
     * @return HasMany<SimQualityMeasurement, $this>
     */
    public function measurements(): HasMany
    {
        return $this->hasMany(SimQualityMeasurement::class, 'sim_quality_indicator_id');
    }

    /**
     * @return HasMany<SimQualityTrendNote, $this>
     */
    public function trendNotes(): HasMany
    {
        return $this->hasMany(SimQualityTrendNote::class, 'sim_quality_indicator_id');
    }

    public function isAuto(): bool
    {
        return $this->auto_source !== null;
    }

    /** Target dalam bentuk tulisan, mis. "≥ 85%" atau "≥ 76,61 indeks (0–100)". */
    public function targetText(): string
    {
        $value = rtrim(rtrim(number_format((float) $this->target_value, 2, ',', '.'), '0'), ',');

        return $this->target_operator->symbol().' '.$value.($this->unit_label === '%' ? '%' : ' '.$this->unit_label);
    }
}
