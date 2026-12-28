<?php

namespace App\Models\Simulation;

use App\Enums\CostSheetStatus;
use App\Enums\CostVolumeSource;
use App\Models\Concerns\BelongsToWorkspace;
use App\Models\User;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Lembar biaya satu jenis layanan pada satu pusat biaya dan periode (LBY-):
 * biaya per layanan = (biaya langsung + alokasi biaya bersama) ÷ volume, dibandingkan dengan tarif.
 */
#[Fillable(['sim_workspace_id', 'sheet_number', 'sim_cost_center_id', 'sim_service_type_id', 'period_start', 'period_end', 'volume', 'volume_source', 'volume_note', 'tariff_amount', 'status', 'notes', 'prepared_by', 'preparer_sim_role', 'finalized_by', 'finalized_at'])]
class SimCostSheet extends Model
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
            'volume' => 'integer',
            'volume_source' => CostVolumeSource::class,
            'tariff_amount' => 'decimal:2',
            'status' => CostSheetStatus::class,
            'finalized_at' => 'datetime',
        ];
    }

    public function isDraft(): bool
    {
        return $this->status === CostSheetStatus::Draft;
    }

    /**
     * @return BelongsTo<SimCostCenter, $this>
     */
    public function costCenter(): BelongsTo
    {
        return $this->belongsTo(SimCostCenter::class, 'sim_cost_center_id')->withTrashed();
    }

    /**
     * @return BelongsTo<SimServiceType, $this>
     */
    public function serviceType(): BelongsTo
    {
        return $this->belongsTo(SimServiceType::class, 'sim_service_type_id');
    }

    /**
     * @return HasMany<SimCostSheetLine, $this>
     */
    public function lines(): HasMany
    {
        return $this->hasMany(SimCostSheetLine::class)->orderBy('kind')->orderBy('id');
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
    public function finalizer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'finalized_by');
    }
}
