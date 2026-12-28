<?php

namespace App\Models\Simulation;

use App\Enums\DenominatorSource;
use App\Models\Concerns\BelongsToWorkspace;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Satu baris kamus indikator program: definisi, pembilang, penyebut (+ sumbernya), target, periode,
 * sumber verifikasi, dan penanggung jawab. Pembilang dihitung dari peserta kegiatan berjenis
 * `counted_kinds` (lihat App\Simulation\Puskesmas\CoverageCalculator).
 *
 * @property list<string> $counted_kinds
 */
#[Fillable(['sim_workspace_id', 'sim_program_id', 'code', 'name', 'definition', 'numerator_definition', 'denominator_definition', 'denominator_source', 'target_group', 'counted_kinds', 'target_percent', 'frequency', 'verification_source', 'pic_employee_id', 'is_active'])]
class SimProgramIndicator extends Model
{
    use BelongsToWorkspace;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'denominator_source' => DenominatorSource::class,
            'counted_kinds' => 'array',
            'target_percent' => 'decimal:2',
            'is_active' => 'boolean',
        ];
    }

    /**
     * @return BelongsTo<SimProgram, $this>
     */
    public function program(): BelongsTo
    {
        return $this->belongsTo(SimProgram::class, 'sim_program_id');
    }

    /**
     * @return BelongsTo<SimEmployee, $this>
     */
    public function pic(): BelongsTo
    {
        return $this->belongsTo(SimEmployee::class, 'pic_employee_id');
    }
}
