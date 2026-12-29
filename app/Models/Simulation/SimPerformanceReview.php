<?php

namespace App\Models\Simulation;

use App\Enums\EmployeeResponse;
use App\Enums\PerformanceRating;
use App\Enums\PerformanceReviewStatus;
use App\Models\Concerns\BelongsToWorkspace;
use App\Models\User;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Lembar penilaian kinerja (PKP-) seorang pegawai untuk satu periode: sasaran kerja dari hasil kerja uraian
 * jabatan (target vs realisasi) + indikator otomatis dari data aplikasi (kehadiran, jam pelatihan, dokumen
 * izin). Angka komponen dibekukan saat diajukan ke pegawai; Bagian SDM menetapkan.
 */
#[Fillable(['sim_workspace_id', 'review_number', 'sim_employee_id', 'sim_job_description_id', 'period_start', 'period_end', 'components', 'score', 'rating', 'status', 'development_plan', 'employee_response', 'response_note', 'responded_by', 'responder_sim_role', 'responded_at', 'prepared_by', 'preparer_sim_role', 'submitted_at', 'finalized_by', 'finalizer_sim_role', 'finalized_at', 'decision_note'])]
class SimPerformanceReview extends Model
{
    use BelongsToWorkspace;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'period_start' => 'date',
            'period_end' => 'date',
            'components' => 'array',
            'score' => 'float',
            'rating' => PerformanceRating::class,
            'status' => PerformanceReviewStatus::class,
            'development_plan' => 'array',
            'employee_response' => EmployeeResponse::class,
            'responded_at' => 'datetime',
            'submitted_at' => 'datetime',
            'finalized_at' => 'datetime',
        ];
    }

    /** Masih bisa diubah Kepala Unit (draf atau dikembalikan). */
    public function isEditable(): bool
    {
        return in_array($this->status, [PerformanceReviewStatus::Draft, PerformanceReviewStatus::Returned], true);
    }

    public function isFinalized(): bool
    {
        return $this->status === PerformanceReviewStatus::Finalized;
    }

    /**
     * Judul pelatihan rencana pengembangan (kebutuhan pelatihan P-2 setelah ditetapkan).
     *
     * @return list<string>
     */
    public function developmentTopics(): array
    {
        return array_values(array_filter(array_map(fn ($topic) => trim((string) $topic), (array) $this->development_plan)));
    }

    /**
     * @return BelongsTo<SimEmployee, $this>
     */
    public function employee(): BelongsTo
    {
        return $this->belongsTo(SimEmployee::class, 'sim_employee_id')->withTrashed();
    }

    /**
     * @return BelongsTo<SimJobDescription, $this>
     */
    public function jobDescription(): BelongsTo
    {
        return $this->belongsTo(SimJobDescription::class, 'sim_job_description_id');
    }

    /**
     * @return HasMany<SimPerformanceGoal, $this>
     */
    public function goals(): HasMany
    {
        return $this->hasMany(SimPerformanceGoal::class, 'sim_performance_review_id')->orderBy('position');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function preparer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'prepared_by');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function responder(): BelongsTo
    {
        return $this->belongsTo(User::class, 'responded_by');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function finalizer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'finalized_by');
    }
}
