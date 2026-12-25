<?php

namespace App\Models;

use App\Enums\MaintenanceFrequency;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Rencana pemeliharaan berkala (Panduan Bab 7.2). Tanpa alat berarti berlaku untuk seluruh lab,
 * mis. pemeriksaan inventaris tiap semester.
 */
#[Fillable(['inventory_item_id', 'title', 'description', 'frequency', 'next_due_on', 'pic_id', 'is_active'])]
class MaintenancePlan extends Model
{
    use SoftDeletes;

    /** Hari sebelum jatuh tempo yang dianggap "segera". */
    public const DUE_SOON_DAYS = 14;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'frequency' => MaintenanceFrequency::class,
            'next_due_on' => 'date',
            'is_active' => 'boolean',
        ];
    }

    /**
     * @return BelongsTo<InventoryItem, $this>
     */
    public function item(): BelongsTo
    {
        return $this->belongsTo(InventoryItem::class, 'inventory_item_id')->withTrashed();
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function pic(): BelongsTo
    {
        return $this->belongsTo(User::class, 'pic_id');
    }

    /**
     * @return HasMany<MaintenanceLog, $this>
     */
    public function logs(): HasMany
    {
        return $this->hasMany(MaintenanceLog::class);
    }

    /**
     * overdue (lewat jatuh tempo) | soon (≤ 14 hari lagi) | scheduled.
     */
    public function dueState(): string
    {
        $today = today();

        return match (true) {
            $this->next_due_on->lt($today) => 'overdue',
            $this->next_due_on->lte($today->addDays(self::DUE_SOON_DAYS)) => 'soon',
            default => 'scheduled',
        };
    }
}
