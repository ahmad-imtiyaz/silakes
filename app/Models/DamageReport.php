<?php

namespace App\Models;

use App\Enums\DamageSeverity;
use App\Enums\DamageStatus;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

/**
 * Laporan kerusakan alat dari dosen, mahasiswa, atau laboran (Panduan Bab 7.3).
 */
#[Fillable(['inventory_item_id', 'reporter_id', 'quantity', 'severity', 'description', 'photo_path', 'status', 'handled_by', 'handled_at', 'resolution_note', 'resolved_at'])]
class DamageReport extends Model
{
    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'quantity' => 'integer',
            'severity' => DamageSeverity::class,
            'status' => DamageStatus::class,
            'handled_at' => 'datetime',
            'resolved_at' => 'datetime',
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
    public function reporter(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reporter_id');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function handler(): BelongsTo
    {
        return $this->belongsTo(User::class, 'handled_by');
    }

    /**
     * Catatan perbaikan yang dibuat saat laporan diselesaikan.
     *
     * @return HasOne<MaintenanceLog, $this>
     */
    public function repairLog(): HasOne
    {
        return $this->hasOne(MaintenanceLog::class, 'damage_report_id');
    }

    /**
     * @param  Builder<DamageReport>  $query
     */
    public function scopeOpen(Builder $query): void
    {
        $query->whereIn('status', DamageStatus::open());
    }
}
