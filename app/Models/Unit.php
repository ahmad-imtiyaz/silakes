<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Unit praktik U-01 s.d. U-06.
 */
#[Fillable(['code', 'name', 'focus', 'description', 'color', 'illustration_path'])]
class Unit extends Model
{
    use SoftDeletes;

    /**
     * Pilihan warna penanda unit (dari token desain, kontras cukup untuk titik/aksen).
     *
     * @var array<string, string>
     */
    public const PALETTE = [
        '#6D3FD8' => 'Ungu',
        '#462494' => 'Ungu tua',
        '#8B5CF0' => 'Ungu muda',
        '#0E8F8A' => 'Teal',
        '#0B7BC4' => 'Biru',
        '#0F9F5F' => 'Hijau',
        '#B45309' => 'Cokelat',
        '#D92D20' => 'Merah',
    ];

    /**
     * @return BelongsToMany<Course, $this>
     */
    public function courses(): BelongsToMany
    {
        return $this->belongsToMany(Course::class);
    }

    /**
     * @return BelongsToMany<Scenario, $this>
     */
    public function scenarios(): BelongsToMany
    {
        return $this->belongsToMany(Scenario::class);
    }

    /**
     * @return HasMany<InventoryItem, $this>
     */
    public function inventoryItems(): HasMany
    {
        return $this->hasMany(InventoryItem::class);
    }
}
