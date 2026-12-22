<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

/**
 * Capaian pembelajaran mata kuliah.
 */
#[Fillable(['course_id', 'code', 'description'])]
class Cpmk extends Model
{
    /**
     * @return BelongsTo<Course, $this>
     */
    public function course(): BelongsTo
    {
        return $this->belongsTo(Course::class, 'course_id');
    }

    /**
     * @return BelongsToMany<Scenario, $this>
     */
    public function scenarios(): BelongsToMany
    {
        return $this->belongsToMany(Scenario::class);
    }
}
