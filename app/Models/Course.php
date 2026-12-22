<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Mata kuliah.
 */
#[Fillable(['code', 'name', 'credits'])]
class Course extends Model
{
    use SoftDeletes;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'credits' => 'integer',
        ];
    }

    /**
     * @return BelongsToMany<Unit, $this>
     */
    public function units(): BelongsToMany
    {
        return $this->belongsToMany(Unit::class);
    }

    /**
     * @return HasMany<Cpmk, $this>
     */
    public function cpmks(): HasMany
    {
        return $this->hasMany(Cpmk::class);
    }

    /**
     * @return HasMany<PracticumClass, $this>
     */
    public function practicumClasses(): HasMany
    {
        return $this->hasMany(PracticumClass::class);
    }
}
