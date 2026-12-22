<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Kriteria rubrik; total bobot per rubrik = 100.
 */
#[Table('rubric_criteria')]
#[Fillable(['rubric_id', 'name', 'weight', 'position'])]
class RubricCriterion extends Model
{
    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'weight' => 'decimal:2',
            'position' => 'integer',
        ];
    }

    /**
     * @return BelongsTo<Rubric, $this>
     */
    public function rubric(): BelongsTo
    {
        return $this->belongsTo(Rubric::class, 'rubric_id');
    }

    /**
     * @return HasMany<RubricLevel, $this>
     */
    public function levels(): HasMany
    {
        return $this->hasMany(RubricLevel::class)->orderBy('score');
    }
}
