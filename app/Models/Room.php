<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Ruang lab. Kapasitas dipakai untuk validasi booking (Bab 3.2).
 */
#[Fillable(['name', 'zone', 'capacity', 'area_m2', 'notes'])]
class Room extends Model
{
    use SoftDeletes;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'capacity' => 'integer',
            'area_m2' => 'decimal:2',
        ];
    }

    /**
     * @return HasMany<Booking, $this>
     */
    public function bookings(): HasMany
    {
        return $this->hasMany(Booking::class);
    }

    /**
     * @return HasMany<PracticumSession, $this>
     */
    public function practicumSessions(): HasMany
    {
        return $this->hasMany(PracticumSession::class);
    }

    /**
     * @return HasMany<InventoryItem, $this>
     */
    public function inventoryItems(): HasMany
    {
        return $this->hasMany(InventoryItem::class);
    }

    /**
     * Pemeriksaan K3 ruang.
     *
     * @return MorphMany<ChecklistRun, $this>
     */
    public function checklistRuns(): MorphMany
    {
        return $this->morphMany(ChecklistRun::class, 'runnable');
    }
}
