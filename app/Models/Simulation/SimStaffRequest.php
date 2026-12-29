<?php

namespace App\Models\Simulation;

use App\Enums\StaffRequestStatus;
use App\Models\Concerns\BelongsToWorkspace;
use App\Models\User;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Permintaan tenaga (PTK-): kebutuhan pegawai baru per unit + profesi + jabatan, bisa disusun dari lembar
 * ABK final yang kurang. Disetujui Pimpinan → lowongan dibuka dan lamaran fiktif paket masuk; hasil seleksi
 * diajukan Bagian SDM lalu disetujui Pimpinan → pelamar diterima menjadi pegawai baru.
 */
#[Fillable(['sim_workspace_id', 'request_number', 'sim_service_unit_id', 'profession', 'position', 'sim_job_description_id', 'sim_workload_analysis_id', 'quantity', 'reason', 'requirements', 'test_weight', 'interview_weight', 'pass_score', 'status', 'start_work_on', 'prepared_by', 'preparer_sim_role', 'submitted_at', 'decided_by', 'decider_sim_role', 'decided_at', 'decision_note', 'opened_at', 'result_submitted_by', 'result_submitted_at', 'result_decided_by', 'result_decider_sim_role', 'result_decided_at', 'result_note'])]
class SimStaffRequest extends Model
{
    use BelongsToWorkspace;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'quantity' => 'integer',
            'requirements' => 'array',
            'test_weight' => 'float',
            'interview_weight' => 'float',
            'pass_score' => 'float',
            'status' => StaffRequestStatus::class,
            'start_work_on' => 'date',
            'submitted_at' => 'datetime',
            'decided_at' => 'datetime',
            'opened_at' => 'datetime',
            'result_submitted_at' => 'datetime',
            'result_decided_at' => 'datetime',
        ];
    }

    public function isDraft(): bool
    {
        return $this->status === StaffRequestStatus::Draft;
    }

    public function isOpen(): bool
    {
        return $this->status === StaffRequestStatus::Open;
    }

    /**
     * @return BelongsTo<SimServiceUnit, $this>
     */
    public function serviceUnit(): BelongsTo
    {
        return $this->belongsTo(SimServiceUnit::class, 'sim_service_unit_id');
    }

    /**
     * @return BelongsTo<SimJobDescription, $this>
     */
    public function jobDescription(): BelongsTo
    {
        return $this->belongsTo(SimJobDescription::class, 'sim_job_description_id');
    }

    /**
     * @return BelongsTo<SimWorkloadAnalysis, $this>
     */
    public function workloadAnalysis(): BelongsTo
    {
        return $this->belongsTo(SimWorkloadAnalysis::class, 'sim_workload_analysis_id');
    }

    /**
     * @return HasMany<SimApplicant, $this>
     */
    public function applicants(): HasMany
    {
        return $this->hasMany(SimApplicant::class, 'sim_staff_request_id')->orderBy('applicant_code');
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
    public function decider(): BelongsTo
    {
        return $this->belongsTo(User::class, 'decided_by');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function resultDecider(): BelongsTo
    {
        return $this->belongsTo(User::class, 'result_decided_by');
    }
}
