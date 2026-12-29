<?php

namespace App\Models\Simulation;

use App\Enums\OrientationStatus;
use App\Models\Concerns\BelongsToWorkspace;
use App\Models\User;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Program orientasi pegawai baru (ORT-): kegiatan umum dan unit dari templat paket, pendamping dari
 * unit yang sama, evaluasi akhir oleh Kepala Unit (layak bekerja mandiri atau diperpanjang).
 */
#[Fillable(['sim_workspace_id', 'orientation_number', 'sim_employee_id', 'mentor_employee_id', 'starts_on', 'planned_end_on', 'status', 'extension_count', 'evaluation_note', 'completed_by', 'completer_sim_role', 'completed_at'])]
class SimOrientation extends Model
{
    use BelongsToWorkspace;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'starts_on' => 'date',
            'planned_end_on' => 'date',
            'status' => OrientationStatus::class,
            'extension_count' => 'integer',
            'completed_at' => 'datetime',
        ];
    }

    public function isInProgress(): bool
    {
        return $this->status === OrientationStatus::InProgress;
    }

    /**
     * @return BelongsTo<SimEmployee, $this>
     */
    public function employee(): BelongsTo
    {
        return $this->belongsTo(SimEmployee::class, 'sim_employee_id')->withTrashed();
    }

    /**
     * @return BelongsTo<SimEmployee, $this>
     */
    public function mentor(): BelongsTo
    {
        return $this->belongsTo(SimEmployee::class, 'mentor_employee_id')->withTrashed();
    }

    /**
     * @return HasMany<SimOrientationItem, $this>
     */
    public function items(): HasMany
    {
        return $this->hasMany(SimOrientationItem::class, 'sim_orientation_id')->orderBy('position');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function completer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'completed_by');
    }
}
