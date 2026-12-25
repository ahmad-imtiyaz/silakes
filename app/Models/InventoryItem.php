<?php

namespace App\Models;

use App\Enums\ItemCondition;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Alat lab (Lampiran 2).
 */
#[Fillable(['code', 'name', 'specification', 'brand', 'unit_id', 'room_id', 'quantity', 'condition', 'is_loanable', 'pic_id', 'acquired_on', 'funding_source', 'qr_label', 'photo_path'])]
class InventoryItem extends Model
{
    use SoftDeletes;

    /**
     * @var array<string, mixed>
     */
    protected $attributes = ['is_loanable' => true];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'quantity' => 'integer',
            'condition' => ItemCondition::class,
            'is_loanable' => 'boolean',
            'acquired_on' => 'date',
        ];
    }

    /**
     * @return BelongsTo<Unit, $this>
     */
    public function unit(): BelongsTo
    {
        return $this->belongsTo(Unit::class, 'unit_id');
    }

    /**
     * @return BelongsTo<Room, $this>
     */
    public function room(): BelongsTo
    {
        return $this->belongsTo(Room::class, 'room_id');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function pic(): BelongsTo
    {
        return $this->belongsTo(User::class, 'pic_id');
    }

    /**
     * @return BelongsToMany<Scenario, $this>
     */
    public function scenarios(): BelongsToMany
    {
        return $this->belongsToMany(Scenario::class)->withPivot('quantity_needed');
    }

    /**
     * @return HasMany<DamageReport, $this>
     */
    public function damageReports(): HasMany
    {
        return $this->hasMany(DamageReport::class);
    }

    /**
     * @return HasMany<MaintenancePlan, $this>
     */
    public function maintenancePlans(): HasMany
    {
        return $this->hasMany(MaintenancePlan::class);
    }

    /**
     * @return HasMany<MaintenanceLog, $this>
     */
    public function maintenanceLogs(): HasMany
    {
        return $this->hasMany(MaintenanceLog::class);
    }

    /**
     * @return HasMany<InventoryDocument, $this>
     */
    public function documents(): HasMany
    {
        return $this->hasMany(InventoryDocument::class);
    }

    /**
     * @return HasMany<Loan, $this>
     */
    public function loans(): HasMany
    {
        return $this->hasMany(Loan::class);
    }

    /**
     * Alat rusak berat atau sedang diperbaiki tidak bisa dipinjam.
     */
    public function canBeLent(): bool
    {
        return $this->is_loanable && ! in_array($this->condition, [ItemCondition::MajorDamage, ItemCondition::InService], true);
    }
}
