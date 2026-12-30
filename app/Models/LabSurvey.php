<?php

namespace App\Models;

use App\Enums\AppRole;
use App\Enums\LabSurveyAudience;
use App\Enums\LabSurveyStatus;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Survei kepuasan layanan lab (Panduan Bab 9.1 indikator 6, Bab 9.2 butir 2). Pertanyaan disimpan sebagai JSON:
 * list<{key, text, type: scale|text}>.
 */
#[Fillable(['title', 'academic_term_id', 'audience', 'questions', 'opens_on', 'closes_on', 'status', 'closed_at', 'created_by'])]
class LabSurvey extends Model
{
    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'audience' => LabSurveyAudience::class,
            'status' => LabSurveyStatus::class,
            'questions' => 'array',
            'opens_on' => 'date',
            'closes_on' => 'date',
            'closed_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<AcademicTerm, $this>
     */
    public function term(): BelongsTo
    {
        return $this->belongsTo(AcademicTerm::class, 'academic_term_id');
    }

    /**
     * @return HasMany<LabSurveyResponse, $this>
     */
    public function responses(): HasMany
    {
        return $this->hasMany(LabSurveyResponse::class);
    }

    /** Peran aplikasi yang menjadi sasaran survei. */
    public function targets(AppRole $role): bool
    {
        return match ($this->audience) {
            LabSurveyAudience::Students => $role === AppRole::Mahasiswa,
            LabSurveyAudience::Lecturers => $role === AppRole::Dosen,
            LabSurveyAudience::Both => in_array($role, [AppRole::Mahasiswa, AppRole::Dosen], true),
        };
    }

    /** Survei bisa diisi: berstatus dibuka dan hari ini di dalam rentang tanggal (bila diisi). */
    public function isAcceptingResponses(): bool
    {
        return $this->status === LabSurveyStatus::Open
            && ($this->opens_on === null || $this->opens_on->lte(today()))
            && ($this->closes_on === null || $this->closes_on->gte(today()));
    }

    /**
     * @return list<array{key: string, text: string, type: string}>
     */
    public function scaleQuestions(): array
    {
        return array_values(array_filter($this->questions, fn (array $q) => ($q['type'] ?? 'scale') === 'scale'));
    }
}
