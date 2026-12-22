<?php

namespace App\Models\Simulation;

use App\Enums\ServiceUnitType;
use App\Models\Concerns\BelongsToWorkspace;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Unit layanan: poli, IGD, penunjang, rekam medis, kasir, admisi.
 *
 * @property-read int|null $active_count Jumlah kunjungan aktif, hanya terisi bila dimuat dengan withCount (layar antrean).
 */
#[Fillable(['sim_workspace_id', 'sim_facility_id', 'code', 'name', 'type', 'is_active'])]
class SimServiceUnit extends Model
{
    use BelongsToWorkspace, SoftDeletes;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'type' => ServiceUnitType::class,
            'is_active' => 'boolean',
        ];
    }

    /**
     * @return BelongsTo<SimFacility, $this>
     */
    public function facility(): BelongsTo
    {
        return $this->belongsTo(SimFacility::class, 'sim_facility_id');
    }

    /**
     * @return HasMany<SimEmployee, $this>
     */
    public function employees(): HasMany
    {
        return $this->hasMany(SimEmployee::class);
    }

    /**
     * @return HasMany<SimVisit, $this>
     */
    public function visits(): HasMany
    {
        return $this->hasMany(SimVisit::class);
    }

    /**
     * @return HasMany<SimQueueTicket, $this>
     */
    public function queueTickets(): HasMany
    {
        return $this->hasMany(SimQueueTicket::class);
    }
}
