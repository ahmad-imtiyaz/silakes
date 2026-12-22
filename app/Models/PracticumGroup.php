<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\MorphMany;

/**
 * Kelompok di dalam kelas praktikum.
 */
#[Fillable(['practicum_class_id', 'name'])]
class PracticumGroup extends Model
{
    /**
     * @return BelongsTo<PracticumClass, $this>
     */
    public function practicumClass(): BelongsTo
    {
        return $this->belongsTo(PracticumClass::class, 'practicum_class_id');
    }

    /**
     * @return BelongsToMany<User, $this>
     */
    public function members(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'practicum_group_user', 'practicum_group_id', 'user_id');
    }

    /**
     * @return MorphMany<SimWorkspace, $this>
     */
    public function workspaces(): MorphMany
    {
        return $this->morphMany(SimWorkspace::class, 'owner');
    }
}
