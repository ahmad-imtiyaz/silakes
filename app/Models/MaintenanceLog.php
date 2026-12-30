<?php

namespace App\Models;

use App\Enums\ItemCondition;
use App\Enums\MaintenanceKind;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Log pemeliharaan (bukti Panduan Bab 7.2): pelaksanaan rencana berkala atau perbaikan dari laporan kerusakan.
 */
#[Fillable(['maintenance_plan_id', 'inventory_item_id', 'damage_report_id', 'kind', 'performed_on', 'due_on', 'title', 'description', 'performer', 'condition_after', 'cost', 'recorded_by'])]
class MaintenanceLog extends Model
{
    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'kind' => MaintenanceKind::class,
            'performed_on' => 'date',
            'due_on' => 'date',
            'condition_after' => ItemCondition::class,
            'cost' => 'integer',
        ];
    }

    /**
     * @return BelongsTo<MaintenancePlan, $this>
     */
    public function plan(): BelongsTo
    {
        return $this->belongsTo(MaintenancePlan::class, 'maintenance_plan_id')->withTrashed();
    }

    /**
     * @return BelongsTo<InventoryItem, $this>
     */
    public function item(): BelongsTo
    {
        return $this->belongsTo(InventoryItem::class, 'inventory_item_id')->withTrashed();
    }

    /**
     * @return BelongsTo<DamageReport, $this>
     */
    public function damageReport(): BelongsTo
    {
        return $this->belongsTo(DamageReport::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function recorder(): BelongsTo
    {
        return $this->belongsTo(User::class, 'recorded_by');
    }
}
