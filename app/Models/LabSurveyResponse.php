<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Jawaban survei kepuasan. `user_id` hanya untuk mencegah mengisi dua kali; laporan tidak menampilkan nama (anonim).
 */
#[Fillable(['lab_survey_id', 'user_id', 'respondent_role', 'answers', 'submitted_at'])]
class LabSurveyResponse extends Model
{
    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return ['answers' => 'array', 'submitted_at' => 'datetime'];
    }

    /**
     * @return BelongsTo<LabSurvey, $this>
     */
    public function survey(): BelongsTo
    {
        return $this->belongsTo(LabSurvey::class, 'lab_survey_id');
    }
}
