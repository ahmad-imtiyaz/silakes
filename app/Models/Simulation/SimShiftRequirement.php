<?php

namespace App\Models\Simulation;

use App\Models\Concerns\BelongsToWorkspace;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Kebutuhan shift per unit dari paket data: jumlah orang per profesi pada satu jenis shift, beserta
 * kompetensi wajib (dicari di nama sertifikat terverifikasi, mis. "BTCLS"). Dasar daftar kekosongan.
 */
#[Fillable(['sim_workspace_id', 'sim_service_unit_id', 'sim_shift_type_id', 'profession', 'required_count', 'competency'])]
class SimShiftRequirement extends Model
{
    use BelongsToWorkspace;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return ['required_count' => 'integer'];
    }

    /**
     * @return BelongsTo<SimServiceUnit, $this>
     */
    public function serviceUnit(): BelongsTo
    {
        return $this->belongsTo(SimServiceUnit::class, 'sim_service_unit_id');
    }

    /**
     * @return BelongsTo<SimShiftType, $this>
     */
    public function shiftType(): BelongsTo
    {
        return $this->belongsTo(SimShiftType::class, 'sim_shift_type_id');
    }
}
