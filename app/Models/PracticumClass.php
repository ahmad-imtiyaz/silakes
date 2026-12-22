<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Kelas praktikum (rombel) per semester.
 */
#[Fillable(['course_id', 'academic_term_id', 'lecturer_id', 'name'])]
class PracticumClass extends Model
{
    use SoftDeletes;

    /**
     * @return BelongsTo<Course, $this>
     */
    public function course(): BelongsTo
    {
        return $this->belongsTo(Course::class, 'course_id');
    }

    /**
     * @return BelongsTo<AcademicTerm, $this>
     */
    public function academicTerm(): BelongsTo
    {
        return $this->belongsTo(AcademicTerm::class, 'academic_term_id');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function lecturer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'lecturer_id');
    }

    /**
     * @return BelongsToMany<User, $this>
     */
    public function students(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'practicum_class_student', 'practicum_class_id', 'user_id');
    }

    /**
     * @return HasMany<PracticumGroup, $this>
     */
    public function groups(): HasMany
    {
        return $this->hasMany(PracticumGroup::class);
    }

    /**
     * @return HasMany<PracticumSession, $this>
     */
    public function sessions(): HasMany
    {
        return $this->hasMany(PracticumSession::class);
    }
}
