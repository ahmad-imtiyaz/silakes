<?php

namespace App\Models\Simulation;

use App\Models\Concerns\BelongsToWorkspace;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Unit pengelola indikator mutu (kolom "Unit pengelola" master Bu Arum, 41 unit/fungsi RS). Bisa
 * ditautkan ke unit layanan ruang simulasi; unit baru ditambahkan otomatis saat impor master.
 * Dipakai juga sebagai unit sumber pengukuran indikator lintas unit.
 */
#[Fillable(['sim_workspace_id', 'name', 'sim_service_unit_id', 'pic_employee_id', 'position'])]
class SimQualityUnit extends Model
{
    use BelongsToWorkspace;

    /**
     * @return BelongsTo<SimServiceUnit, $this>
     */
    public function serviceUnit(): BelongsTo
    {
        return $this->belongsTo(SimServiceUnit::class, 'sim_service_unit_id');
    }

    /**
     * @return BelongsTo<SimEmployee, $this>
     */
    public function pic(): BelongsTo
    {
        return $this->belongsTo(SimEmployee::class, 'pic_employee_id');
    }

    /**
     * @return HasMany<SimQualityIndicator, $this>
     */
    public function indicators(): HasMany
    {
        return $this->hasMany(SimQualityIndicator::class, 'sim_quality_unit_id');
    }
}
