<?php

namespace App\Models;

use App\Enums\SubmissionStatus;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Pengumpulan hasil kerja satu workspace.
 *
 * `auto_feedback` = cuplikan umpan balik otomatis saat dikumpulkan: {taken_at, rows: [{key, unit, title, expected, actual, status}]}
 * (lihat App\Grading\AutoFeedback).
 */
#[Fillable(['sim_workspace_id', 'status', 'submitted_at', 'reflection', 'final_score', 'feedback', 'auto_feedback', 'graded_by', 'graded_at'])]
class Submission extends Model
{
    /**
     * Nilai awal sama dengan default kolom di database.
     *
     * @var array<string, mixed>
     */
    protected $attributes = [
        'status' => 'in_progress',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'status' => SubmissionStatus::class,
            'submitted_at' => 'datetime',
            'final_score' => 'decimal:2',
            'graded_at' => 'datetime',
            'auto_feedback' => 'array',
        ];
    }

    /**
     * @return BelongsTo<SimWorkspace, $this>
     */
    public function workspace(): BelongsTo
    {
        return $this->belongsTo(SimWorkspace::class, 'sim_workspace_id');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function gradedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'graded_by');
    }

    /**
     * @return HasMany<AssessmentScore, $this>
     */
    public function scores(): HasMany
    {
        return $this->hasMany(AssessmentScore::class);
    }

    /**
     * @return HasMany<MemberScoreAdjustment, $this>
     */
    public function memberAdjustments(): HasMany
    {
        return $this->hasMany(MemberScoreAdjustment::class);
    }

    /** Penyesuaian nilai untuk satu anggota (bila ada). */
    public function adjustmentFor(User $user): ?MemberScoreAdjustment
    {
        return $this->memberAdjustments->firstWhere('user_id', $user->id);
    }

    /**
     * Nilai akhir seorang anggota: nilai penyesuaian bila ada, selain itu nilai rubrik kelompok.
     * Null bila belum dinilai.
     */
    public function scoreFor(User $user): ?float
    {
        if ($this->status !== SubmissionStatus::Graded || $this->final_score === null) {
            return null;
        }

        $adjustment = $this->adjustmentFor($user);

        return (float) ($adjustment !== null ? $adjustment->adjusted_score : $this->final_score);
    }
}
